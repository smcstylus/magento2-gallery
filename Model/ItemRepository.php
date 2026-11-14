<?php
/**
 * SMCstylus Gallery – Library images: file data, default texts and Store View overrides.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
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
    /** Text fields with their maximum length; null = no limit. */
    public const TEXT_FIELDS = ['title' => 255, 'alt_text' => 255, 'description' => null];

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly StoreManagerInterface $storeManager,
        private readonly CacheInvalidator $cacheInvalidator,
        private readonly VideoUrlValidator $videoUrls
    ) {
    }

    /**
     * The image row with `stores` (store 0 = default texts, others = overrides, null field = use default)
     * and `album_ids` (albums that show it or use it as cover).
     *
     * @return array<string, mixed>
     */
    public function load(int $itemId, bool $lock = false): array
    {
        $db = $this->resource->getConnection();
        $select = $db->select()->from($this->table(self::ITEM))->where('item_id = ?', $itemId);
        $row = $db->fetchRow($lock ? $select->forUpdate(true) : $select);
        if (!$row) {
            throw new NoSuchEntityException(__('Image %1 does not exist.', $itemId));
        }
        $row['stores'] = [];
        foreach ($db->fetchAll($db->select()->from($this->table(self::STORE))
            ->where('item_id = ?', $itemId)->order('store_id ASC')) as $store) {
            $row['stores'][(int)$store['store_id']] = $store;
        }
        $row['album_ids'] = $this->albumIds($itemId);

        return $row;
    }

    /**
     * Images for the album picker, newest first, with the title shown in the admin.
     *
     * @return list<array<string, mixed>>
     */
    public function library(): array
    {
        $db = $this->resource->getConnection();
        return $db->fetchAll($db->select()->from(['i' => $this->table(self::ITEM)])
            ->columns(['title' => $this->displayTitle('i.item_id')])
            ->order('i.item_id DESC'));
    }

    /**
     * @param array<string, mixed> $file stored file from ImageStorage
     * @param array<string, mixed> $data is_active, video_url and the texts for $storeId (0 = default texts)
     */
    public function create(array $file, array $data, int $storeId = 0): int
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
            $texts = $this->texts($data);
            if (array_filter($texts, static fn($value): bool => $value !== null)) {
                $db->insert($this->table(self::STORE), ['item_id' => $itemId, 'store_id' => $storeId] + $texts);
            }
            $db->commit();
            return $itemId;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Save the global fields and the texts in `stores`.
     *
     * `stores[0]` holds the default texts. For another Store View a field left out (or null) uses the
     * default; a Store View whose fields all use the default keeps no row. Store Views missing from
     * `stores` are left as they are.
     *
     * @param array<string, mixed> $data
     */
    public function save(int $itemId, array $data, string $expectedVersion): void
    {
        $stores = is_array($data['stores'] ?? null) ? $data['stores'] : [];
        foreach (array_keys($stores) as $storeId) {
            $this->assertStore((int)$storeId);
        }
        $db = $this->resource->getConnection();
        $db->beginTransaction();
        try {
            $current = $this->load($itemId, true);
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
            foreach ($stores as $storeId => $values) {
                $storeId = (int)$storeId;
                $texts = $this->texts(is_array($values) ? $values : []);
                $where = ['item_id = ?' => $itemId, 'store_id = ?' => $storeId];
                if ($storeId > 0 && !array_filter($texts, static fn($value): bool => $value !== null)) {
                    $db->delete($this->table(self::STORE), $where);
                } elseif (isset($current['stores'][$storeId])) {
                    $db->update($this->table(self::STORE), $texts, $where);
                } else {
                    $db->insert($this->table(self::STORE), ['item_id' => $itemId, 'store_id' => $storeId] + $texts);
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        $this->cleanItem($itemId);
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
            if ($this->albumIds($itemId)) {
                throw new LocalizedException(__('Image %1 is used in an album. Remove it from every album and cover before deleting it.', $itemId));
            }
            $db->delete($this->table(self::ITEM), ['item_id = ?' => $itemId]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        $this->cacheInvalidator->clean(['SMC_GALLERY_ITEM_' . $itemId]);
        $variants = json_decode((string)($row['variants'] ?? ''), true);

        return ['path' => (string)$row['image_path'], 'variants' => is_array($variants) ? $variants : []];
    }

    /** @param list<int> $itemIds */
    public function setActive(array $itemIds, bool $active): int
    {
        if (!$itemIds) {
            return 0;
        }
        $changed = $this->resource->getConnection()->update($this->table(self::ITEM), [
            'is_active' => (int)$active,
            'updated_at' => new \Zend_Db_Expr('CURRENT_TIMESTAMP'),
        ], ['item_id IN (?)' => $itemIds]);
        foreach ($itemIds as $itemId) {
            $this->cleanItem($itemId);
        }

        return $changed;
    }

    /** @param array<string, mixed> $item as returned by load() */
    public function version(array $item): string
    {
        $stores = [];
        foreach ($item['stores'] ?? [] as $storeId => $values) {
            $stores[$storeId] = array_intersect_key($values, self::TEXT_FIELDS);
        }
        ksort($stores);

        return sha1((string)json_encode([
            $item['updated_at'] ?? null,
            $item['is_active'] ?? null,
            $item['video_url'] ?? null,
            $stores,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, string|null>
     */
    private function texts(array $values): array
    {
        $texts = [];
        foreach (self::TEXT_FIELDS as $field => $max) {
            $value = $values[$field] ?? null;
            if (!is_string($value) && !is_numeric($value) && $value !== null) {
                throw new LocalizedException(__('An image text field is invalid.'));
            }
            $value = trim((string)$value);
            if ($max !== null && mb_strlen($value) > $max) {
                throw new LocalizedException(__('An image text field exceeds %1 characters.', $max));
            }
            $texts[$field] = $value === '' ? null : $value;
        }

        return $texts;
    }

    /** SQL for the title shown in the admin: the default title, else the first Store View title. */
    public function displayTitle(string $itemIdColumn): \Zend_Db_Expr
    {
        return new \Zend_Db_Expr('(SELECT t.title FROM ' . $this->table(self::STORE) . ' t WHERE t.item_id = '
            . $itemIdColumn . ' AND t.title IS NOT NULL ORDER BY t.store_id ASC LIMIT 1)');
    }

    /** @return list<int> */
    private function albumIds(int $itemId): array
    {
        $db = $this->resource->getConnection();
        $linked = $db->select()->from($this->table(self::LINK), 'album_id')->where('item_id = ?', $itemId);
        $covered = $db->select()->from($this->table(self::ALBUM), 'album_id')->where('cover_item_id = ?', $itemId);

        return array_values(array_unique(array_map('intval', $db->fetchCol($db->select()->union([$linked, $covered])))));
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
        if ($storeId < 0 || ($storeId > 0 && !isset($this->storeManager->getStores(false)[$storeId]))) {
            throw new LocalizedException(__('Choose an existing Store View.'));
        }
    }

    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }

    private function cleanItem(int $itemId): void
    {
        $this->cacheInvalidator->clean([
            'SMC_GALLERY_ITEM_' . $itemId,
            ...array_map(static fn(int $id): string => 'SMC_GALLERY_ALBUM_' . $id, $this->albumIds($itemId)),
        ]);
    }
}
