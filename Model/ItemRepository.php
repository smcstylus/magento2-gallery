<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

class ItemRepository
{
    private const ITEM = 'smcstylus_gallery_item';
    private const STORE = 'smcstylus_gallery_item_store';
    private const LINK = 'smcstylus_gallery_album_item';
    private const ALBUM = 'smcstylus_gallery_album';

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly StoreManagerInterface $storeManager,
        private readonly CacheInvalidator $cacheInvalidator,
        private readonly VideoUrlValidator $videoUrls
    ) {
    }

    /** @return array<string, mixed> */
    public function get(int $itemId, int $storeId, bool $lock = false): array
    {
        $this->assertStore($storeId);
        $db = $this->resource->getConnection();
        $values = $this->table(self::STORE);
        $select = $db->select()->from(['i' => $this->table(self::ITEM)])
            ->joinLeft(
                ['d' => $values],
                'd.item_id = i.item_id AND d.store_id = 0',
                []
            )->joinLeft(
                ['s' => $values],
                $db->quoteInto('s.item_id = i.item_id AND s.store_id = ?', $storeId),
                [
                    'has_store_value' => new \Zend_Db_Expr('s.item_id IS NOT NULL'),
                    'title' => new \Zend_Db_Expr('COALESCE(s.title, d.title)'),
                    'description' => new \Zend_Db_Expr('COALESCE(s.description, d.description)'),
                    'alt_text' => new \Zend_Db_Expr('COALESCE(s.alt_text, d.alt_text)'),
                ]
            )->where('i.item_id = ?', $itemId);
        $row = $db->fetchRow($lock ? $select->forUpdate(true) : $select);
        if (!$row) {
            throw new NoSuchEntityException(__('Image %1 does not exist.', $itemId));
        }
        return $row;
    }

    /** @param array<string, mixed> $file */
    public function create(array $file, array $data, int $storeId): int
    {
        $this->assertStore($storeId);
        $db = $this->resource->getConnection();
        $db->beginTransaction();
        try {
            $videoUrl = $this->videoUrls->validate($data['video_url'] ?? null);
            $db->insert($this->table(self::ITEM), [
                'type' => $videoUrl === null ? 'image' : 'video',
                'image_path' => (string)$file['path'],
                'video_url' => $videoUrl,
                'width' => (int)$file['width'],
                'height' => (int)$file['height'],
                'file_size' => (int)$file['bytes'],
                'variants' => json_encode($file['variants'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'is_active' => $this->flag($data['is_active'] ?? 1),
            ]);
            $itemId = (int)$db->lastInsertId($this->table(self::ITEM));
            $this->writeStore($db, $itemId, $storeId, $data, false);
            $db->commit();
            return $itemId;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** @param array<string, mixed> $data */
    public function save(int $itemId, array $data, int $storeId, string $expectedVersion): void
    {
        $this->assertStore($storeId);
        $db = $this->resource->getConnection();
        $db->beginTransaction();
        try {
            $current = $this->get($itemId, $storeId, true);
            if (!hash_equals($this->version($current), $expectedVersion)) {
                throw new LocalizedException(__('This image changed after you opened it. Reload it before saving.'));
            }
            $videoUrl = $this->videoUrls->validate($data['video_url'] ?? null);
            $db->update($this->table(self::ITEM), [
                'type' => $videoUrl === null ? 'image' : 'video',
                'video_url' => $videoUrl,
                'is_active' => $this->flag($data['is_active'] ?? 0),
                'updated_at' => new \Zend_Db_Expr('CURRENT_TIMESTAMP'),
            ], ['item_id = ?' => $itemId]);
            $this->writeStore($db, $itemId, $storeId, $data, (bool)$current['has_store_value']);
            $db->commit();
            $this->cleanItem($itemId);
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** @return array{path:string,variants:array<string,mixed>} */
    public function delete(int $itemId): array
    {
        $db = $this->resource->getConnection();
        $db->beginTransaction();
        try {
            $row = $db->fetchRow($db->select()->from($this->table(self::ITEM))
                ->where('item_id = ?', $itemId)->forUpdate(true));
            if (!$row) {
                throw new NoSuchEntityException(__('Image %1 does not exist.', $itemId));
            }
            $linked = (int)$db->fetchOne($db->select()->from($this->table(self::LINK), 'COUNT(*)')
                ->where('item_id = ?', $itemId));
            $cover = (int)$db->fetchOne($db->select()->from($this->table(self::ALBUM), 'COUNT(*)')
                ->where('cover_item_id = ?', $itemId));
            if ($linked || $cover) {
                throw new LocalizedException(__('Remove this image from every album and cover before deleting it.'));
            }
            $db->delete($this->table(self::ITEM), ['item_id = ?' => $itemId]);
            $db->commit();
            $this->cacheInvalidator->clean(['SMC_GALLERY_ITEM_' . $itemId]);
            $variants = json_decode((string)($row['variants'] ?? ''), true);
            return ['path' => (string)$row['image_path'], 'variants' => is_array($variants) ? $variants : []];
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** @param array<string,mixed> $row */
    public function version(array $row): string
    {
        return sha1((string)json_encode([
            $row['updated_at'] ?? null,
            $row['is_active'] ?? null,
            $row['title'] ?? null,
            $row['description'] ?? null,
            $row['alt_text'] ?? null,
            $row['video_url'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** @param \Magento\Framework\DB\Adapter\AdapterInterface $db @param array<string,mixed> $data */
    private function writeStore($db, int $itemId, int $storeId, array $data, bool $exists): void
    {
        $values = [
            'item_id' => $itemId,
            'store_id' => $storeId,
            'title' => $this->text($data['title'] ?? null, 255),
            'description' => $this->text($data['description'] ?? null),
            'alt_text' => $this->text($data['alt_text'] ?? null, 255),
        ];
        if ($exists) {
            $db->update($this->table(self::STORE), $values, ['item_id = ?' => $itemId, 'store_id = ?' => $storeId]);
        } else {
            $db->insert($this->table(self::STORE), $values);
        }
    }

    private function text(mixed $value, ?int $max = null): ?string
    {
        if (!is_string($value) && !is_numeric($value) && $value !== null) {
            throw new LocalizedException(__('An image text field is invalid.'));
        }
        $value = trim((string)$value);
        if ($max !== null && mb_strlen($value) > $max) {
            throw new LocalizedException(__('An image text field exceeds %1 characters.', $max));
        }
        return $value === '' ? null : $value;
    }

    private function flag(mixed $value): int
    {
        if (!in_array($value, [0, 1, '0', '1', false, true], true)) {
            throw new LocalizedException(__('The image active value must be Yes or No.'));
        }
        return (int)(bool)$value;
    }

    private function assertStore(int $storeId): void
    {
        if ($storeId <= 0 || !isset($this->storeManager->getStores(false)[$storeId])) {
            throw new LocalizedException(__('Choose an existing Store View.'));
        }
    }

    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }

    private function cleanItem(int $itemId): void
    {
        $db = $this->resource->getConnection();
        $linked = $db->select()->from($this->table(self::LINK), 'album_id')->where('item_id = ?', $itemId);
        $covered = $db->select()->from($this->table(self::ALBUM), 'album_id')->where('cover_item_id = ?', $itemId);
        $albumIds = array_map('intval', $db->fetchCol($db->select()->union([$linked, $covered])));
        $this->cacheInvalidator->clean([
            'SMC_GALLERY_ITEM_' . $itemId,
            ...array_map(static fn(int $id): string => 'SMC_GALLERY_ALBUM_' . $id, $albumIds),
        ]);
    }
}
