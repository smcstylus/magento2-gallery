<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Helper\UrlKeyGenerator;

class AlbumRepository
{
    private const ALBUM = 'smcstylus_gallery_album';
    private const STORE = 'smcstylus_gallery_album_store';
    private const LINK = 'smcstylus_gallery_album_item';
    private const ITEM = 'smcstylus_gallery_item';

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlKeyGenerator $urlKeyGenerator,
        private readonly UrlManager $urlManager,
        private readonly CacheInvalidator $cacheInvalidator
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listForStore(int $storeId): array
    {
        $this->assertStore($storeId);
        $db = $this->resource->getConnection();
        $album = $this->table(self::ALBUM);
        $store = $this->table(self::STORE);
        $links = $this->table(self::LINK);
        $counts = $db->select()->from($links, ['album_id', 'item_count' => 'COUNT(*)'])->group('album_id');
        $select = $db->select()->from(['a' => $album])
            ->joinLeft(
                ['s' => $store],
                $db->quoteInto('s.album_id = a.album_id AND s.store_id = ?', $storeId),
                ['store_is_active' => 'is_active', 'title', 'url_key']
            )
            ->joinLeft(
                ['c' => $counts],
                'c.album_id = a.album_id',
                ['item_count' => new \Zend_Db_Expr('COALESCE(c.item_count, 0)')]
            )->order(['a.position ASC', 'a.album_id ASC']);

        return $db->fetchAll($select);
    }

    /** @return array<string, mixed> */
    public function get(int $albumId, int $storeId, bool $lock = false): array
    {
        $this->assertStore($storeId);
        $db = $this->resource->getConnection();
        $select = $db->select()->from(['a' => $this->table(self::ALBUM)])
            ->joinLeft(
                ['s' => $this->table(self::STORE)],
                $db->quoteInto('s.album_id = a.album_id AND s.store_id = ?', $storeId),
                [
                    'store_is_active' => 'is_active', 'title', 'url_key', 'description',
                    'meta_title', 'meta_description'
                ]
            )->where('a.album_id = ?', $albumId);
        $row = $db->fetchRow($lock ? $select->forUpdate(true) : $select);
        if (!$row) {
            throw new NoSuchEntityException(__('Album %1 does not exist.', $albumId));
        }
        $row['item_ids'] = array_map('intval', $db->fetchCol(
            $db->select()->from($this->table(self::LINK), 'item_id')
                ->where('album_id = ?', $albumId)->order(['position ASC', 'item_id ASC'])
        ));

        return $row;
    }

    /**
     * Save the album row, one explicit Store View translation and item links atomically.
     *
     * @param array<string, mixed> $data
     */
    public function save(array $data, int $storeId, ?string $expectedVersion = null): int
    {
        $this->assertStore($storeId);
        $albumId = $this->wholeNumber($data['album_id'] ?? 0, __('album ID'));
        $title = $this->text($data['title'] ?? '', __('title'));
        if ($title === '' || mb_strlen($title) > 255) {
            throw new LocalizedException(__('The title is required and must be at most 255 characters.'));
        }
        $urlKey = $this->text($data['url_key'] ?? '', __('URL key'));
        $itemIds = $this->validateItemIds($data['item_ids'] ?? []);
        $cover = $this->wholeNumber($data['cover_item_id'] ?? 0, __('cover'));
        if ($cover) {
            $this->validateItemIds([$cover]);
        }
        $db = $this->resource->getConnection();
        $db->beginTransaction();
        try {
            $current = $albumId ? $this->get($albumId, $storeId, true) : null;
            if ($current && $expectedVersion !== null && !hash_equals($this->version($current), $expectedVersion)) {
                throw new LocalizedException(__('This album changed after you opened it. Reload it before saving.'));
            }
            if ($urlKey === '') {
                $urlKey = $current && (string)($current['url_key'] ?? '') !== ''
                    ? (string)$current['url_key']
                    : $this->urlKeyGenerator->generate($title);
            }
            $this->validateUrlKey($urlKey);
            $albumData = [
                'is_active' => $this->flag($data['is_active'] ?? 0, __('global active')),
                'position' => $this->wholeNumber($data['position'] ?? 0, __('position')),
                'cover_item_id' => $cover ?: null,
            ];
            if ($albumId) {
                $albumData['updated_at'] = new \Zend_Db_Expr('CURRENT_TIMESTAMP');
                $db->update($this->table(self::ALBUM), $albumData, ['album_id = ?' => $albumId]);
            } else {
                $db->insert($this->table(self::ALBUM), $albumData);
                $albumId = (int)$db->lastInsertId($this->table(self::ALBUM));
            }
            $storeData = [
                'album_id' => $albumId,
                'store_id' => $storeId,
                'is_active' => $this->flag($data['store_is_active'] ?? 0, __('Store View active')),
                'title' => $title,
                'url_key' => $urlKey,
                'description' => $this->nullableText($data['description'] ?? null),
                'meta_title' => $this->nullableText($data['meta_title'] ?? null, 255),
                'meta_description' => $this->nullableText($data['meta_description'] ?? null),
            ];
            if ($current && $current['title'] !== null) {
                $db->update($this->table(self::STORE), $storeData, [
                    'album_id = ?' => $albumId,
                    'store_id = ?' => $storeId,
                ]);
            } else {
                $db->insert($this->table(self::STORE), $storeData);
            }
            if ($this->urlManager->isEnabled($storeId)) {
                $this->urlManager->syncAlbum($albumId, $storeId, $urlKey);
            }
            $db->delete($this->table(self::LINK), ['album_id = ?' => $albumId]);
            foreach ($itemIds as $position => $itemId) {
                $db->insert($this->table(self::LINK), [
                    'album_id' => $albumId,
                    'item_id' => $itemId,
                    'position' => $position,
                ]);
            }
            $db->commit();
            $this->cacheInvalidator->clean([
                'SMC_GALLERY_INDEX_' . $storeId,
                'SMC_GALLERY_ALBUM_' . $albumId,
                ...array_map(static fn(int $id): string => 'SMC_GALLERY_ITEM_' . $id, $itemIds),
            ]);
            return $albumId;
        } catch (\Throwable $e) {
            $db->rollBack();
            if ($e instanceof \Magento\Framework\DB\Adapter\DuplicateException) {
                throw new LocalizedException(__('This URL key is already used in the selected Store View.'));
            }
            throw $e;
        }
    }

    public function delete(int $albumId): void
    {
        $db = $this->resource->getConnection();
        $db->beginTransaction();
        try {
            if (!$db->delete($this->table(self::ALBUM), ['album_id = ?' => $albumId])) {
                throw new NoSuchEntityException(__('Album %1 does not exist.', $albumId));
            }
            $this->urlManager->deleteAlbum($albumId);
            $db->commit();
            $this->cacheInvalidator->clean(['SMC_GALLERY_ALBUM_' . $albumId]);
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** @return list<array<string, mixed>> */
    public function listItems(int $storeId): array
    {
        $this->assertStore($storeId);
        $db = $this->resource->getConnection();
        $values = $this->table('smcstylus_gallery_item_store');
        return $db->fetchAll($db->select()->from(['i' => $this->table(self::ITEM)])
            ->joinLeft(['d' => $values], 'd.item_id = i.item_id AND d.store_id = 0', [])
            ->joinLeft(
                ['s' => $values],
                $db->quoteInto('s.item_id = i.item_id AND s.store_id = ?', $storeId),
                ['title' => new \Zend_Db_Expr('COALESCE(s.title, d.title)'), 'alt_text' => new \Zend_Db_Expr('COALESCE(s.alt_text, d.alt_text)')]
            )->order('i.item_id DESC'));
    }

    /** @param array<string, mixed> $row */
    public function version(array $row): string
    {
        $values = [];
        foreach ([
            'updated_at', 'is_active', 'position', 'cover_item_id', 'store_is_active',
            'title', 'url_key', 'description', 'meta_title', 'meta_description',
        ] as $key) {
            $values[$key] = $row[$key] ?? null;
        }
        $values['item_ids'] = $row['item_ids'] ?? [];
        return sha1((string)json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function assertStore(int $storeId): void
    {
        if ($storeId <= 0 || !isset($this->storeManager->getStores(false)[$storeId])) {
            throw new LocalizedException(__('Choose an existing Store View.'));
        }
    }

    /** @return list<int> */
    private function validateItemIds(mixed $values): array
    {
        if (!is_array($values)) {
            throw new LocalizedException(__('The album image selection is invalid.'));
        }
        $ids = [];
        foreach ($values as $value) {
            if (!(is_int($value) || (is_string($value) && ctype_digit($value))) || (int)$value <= 0) {
                throw new LocalizedException(__('The album image selection is invalid.'));
            }
            $ids[] = (int)$value;
        }
        $ids = array_values(array_unique($ids));
        if ($ids) {
            $db = $this->resource->getConnection();
            $found = array_map('intval', $db->fetchCol(
                $db->select()->from($this->table(self::ITEM), 'item_id')->where('item_id IN (?)', $ids)
            ));
            sort($found);
            $expected = $ids;
            sort($expected);
            if ($found !== $expected) {
                throw new LocalizedException(__('One or more selected images no longer exist.'));
            }
        }
        return $ids;
    }

    private function validateUrlKey(string $urlKey): void
    {
        if (strlen($urlKey) > 190 || $this->urlKeyGenerator->generate($urlKey) !== $urlKey) {
            throw new LocalizedException(
                __('The URL key must contain at most 190 lowercase letters, numbers and single hyphens.')
            );
        }
    }

    private function nullableText(mixed $value, ?int $max = null): ?string
    {
        $value = $this->text($value, __('text'));
        if ($max !== null && mb_strlen($value) > $max) {
            throw new LocalizedException(__('A text field exceeds its maximum length of %1 characters.', $max));
        }
        return $value === '' ? null : $value;
    }

    private function text(mixed $value, \Magento\Framework\Phrase $field): string
    {
        if (!is_string($value) && !is_numeric($value) && $value !== null) {
            throw new LocalizedException(__('The %1 value is invalid.', $field));
        }
        return trim((string)$value);
    }

    private function wholeNumber(mixed $value, \Magento\Framework\Phrase $field): int
    {
        if (!(is_int($value) || (is_string($value) && ctype_digit($value))) || (int)$value < 0) {
            throw new LocalizedException(__('The %1 must be a whole number.', $field));
        }
        return (int)$value;
    }

    private function flag(mixed $value, \Magento\Framework\Phrase $field): int
    {
        if (!in_array($value, [0, 1, '0', '1', false, true], true)) {
            throw new LocalizedException(__('The %1 value must be Yes or No.', $field));
        }
        return (int)(bool)$value;
    }

    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
