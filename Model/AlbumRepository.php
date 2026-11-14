<?php
/**
 * SMCstylus Gallery – Albums: global row, Store View texts and ordered images, saved atomically.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\DuplicateException;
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
    private const STORE_FIELDS = ['is_active', 'title', 'url_key', 'description', 'meta_title', 'meta_description'];

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlKeyGenerator $urlKeyGenerator,
        private readonly UrlManager $urlManager,
        private readonly CacheInvalidator $cacheInvalidator
    ) {
    }

    /**
     * The album row with `stores` (Store View texts keyed by store ID) and `item_ids` in display order.
     *
     * @return array<string, mixed>
     */
    public function load(int $albumId, bool $lock = false): array
    {
        $db = $this->resource->getConnection();
        $select = $db->select()->from($this->table(self::ALBUM))->where('album_id = ?', $albumId);
        $row = $db->fetchRow($lock ? $select->forUpdate(true) : $select);
        if (!$row) {
            throw new NoSuchEntityException(__('Album %1 does not exist.', $albumId));
        }
        $row['stores'] = [];
        foreach ($db->fetchAll($db->select()->from($this->table(self::STORE))
            ->where('album_id = ?', $albumId)->order('store_id ASC')) as $store) {
            $row['stores'][(int)$store['store_id']] = $store;
        }
        $row['item_ids'] = array_map('intval', $db->fetchCol(
            $db->select()->from($this->table(self::LINK), 'item_id')
                ->where('album_id = ?', $albumId)->order(['position ASC', 'item_id ASC'])
        ));

        return $row;
    }

    /**
     * Save the album, the Store View texts present in `stores` and the ordered `item_ids` in one transaction.
     *
     * Store Views missing from `stores` keep their texts. A Store View sent with an empty title loses its
     * translation and its URL; publishing needs a title.
     *
     * @param array<string, mixed> $data
     */
    public function save(array $data, ?string $expectedVersion = null): int
    {
        $albumId = $this->wholeNumber($data['album_id'] ?? 0, __('album ID'));
        $itemIds = $this->validateItemIds($data['item_ids'] ?? []);
        $cover = $this->wholeNumber($data['cover_item_id'] ?? 0, __('cover'));
        if ($cover) {
            // the cover is usually an album image, but any library image may be used
            $this->validateItemIds([$cover]);
        }
        $stores = $this->normalizeStores($data['stores'] ?? []);
        $db = $this->resource->getConnection();
        $db->beginTransaction();
        try {
            $current = $albumId ? $this->load($albumId, true) : null;
            if ($current && $expectedVersion !== null && !hash_equals($this->version($current), $expectedVersion)) {
                throw new LocalizedException(__('This album changed after you opened it. Reload it before saving.'));
            }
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
            foreach ($stores as $storeId => $values) {
                $this->saveStore($albumId, $storeId, $values, $current['stores'][$storeId] ?? null);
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
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        $this->cacheInvalidator->clean([
            'SMC_GALLERY_ALBUM_' . $albumId,
            ...array_map(static fn(int $id): string => 'SMC_GALLERY_INDEX_' . $id, array_keys($stores)),
            ...array_map(static fn(int $id): string => 'SMC_GALLERY_ITEM_' . $id, $itemIds),
        ]);

        return $albumId;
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
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        $this->cacheInvalidator->clean(['SMC_GALLERY_ALBUM_' . $albumId, ...$this->indexTags()]);
    }

    /** @param list<int> $albumIds */
    public function setActive(array $albumIds, bool $active): int
    {
        if (!$albumIds) {
            return 0;
        }
        $changed = $this->resource->getConnection()->update($this->table(self::ALBUM), [
            'is_active' => (int)$active,
            'updated_at' => new \Zend_Db_Expr('CURRENT_TIMESTAMP'),
        ], ['album_id IN (?)' => $albumIds]);
        $this->cacheInvalidator->clean([
            ...$this->indexTags(),
            ...array_map(static fn(int $id): string => 'SMC_GALLERY_ALBUM_' . $id, $albumIds),
        ]);

        return $changed;
    }

    /** @param array<string, mixed> $album as returned by load() */
    public function version(array $album): string
    {
        $stores = [];
        foreach ($album['stores'] ?? [] as $storeId => $values) {
            $stores[$storeId] = array_intersect_key($values, array_flip(self::STORE_FIELDS));
        }
        ksort($stores);

        return sha1((string)json_encode([
            $album['updated_at'] ?? null,
            $album['is_active'] ?? null,
            $album['position'] ?? null,
            $album['cover_item_id'] ?? null,
            $album['item_ids'] ?? [],
            $stores,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, mixed>|null $existing
     */
    private function saveStore(int $albumId, int $storeId, array $values, ?array $existing): void
    {
        $db = $this->resource->getConnection();
        $where = ['album_id = ?' => $albumId, 'store_id = ?' => $storeId];
        if ($values['title'] === '') {
            if ($values['is_active']) {
                throw new LocalizedException(__('Add a title before publishing the album in %1.', $this->storeLabel($storeId)));
            }
            if ($existing) {
                $db->delete($this->table(self::STORE), $where);
                $this->urlManager->deleteAlbumStore($albumId, $storeId);
            }
            return;
        }
        $urlKey = $values['url_key'] !== ''
            ? $values['url_key']
            : ((string)($existing['url_key'] ?? '') ?: $this->urlKeyGenerator->generate($values['title']));
        $this->validateUrlKey($urlKey, $storeId);
        $row = ['url_key' => $urlKey] + $values;
        try {
            if ($existing) {
                $db->update($this->table(self::STORE), $row, $where);
            } else {
                $db->insert($this->table(self::STORE), ['album_id' => $albumId, 'store_id' => $storeId] + $row);
            }
            if ($this->urlManager->isEnabled($storeId)) {
                $this->urlManager->syncAlbum($albumId, $storeId, $urlKey);
            }
        } catch (DuplicateException) {
            throw new LocalizedException(
                __('The URL key "%1" is already used in %2.', $urlKey, $this->storeLabel($storeId))
            );
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function normalizeStores(mixed $stores): array
    {
        if (!is_array($stores)) {
            throw new LocalizedException(__('The Store View texts are invalid.'));
        }
        $known = $this->storeManager->getStores(false);
        $result = [];
        foreach ($stores as $storeId => $values) {
            $storeId = (int)$storeId;
            if (!isset($known[$storeId]) || !is_array($values)) {
                throw new LocalizedException(__('Choose an existing Store View.'));
            }
            $title = $this->text($values['title'] ?? '', __('title'));
            if (mb_strlen($title) > 255) {
                throw new LocalizedException(__('The title must be at most 255 characters.'));
            }
            $result[$storeId] = [
                'is_active' => $this->flag($values['is_active'] ?? 0, __('Store View active')),
                'title' => $title,
                'url_key' => $this->text($values['url_key'] ?? '', __('URL key')),
                'description' => $this->nullableText($values['description'] ?? null),
                'meta_title' => $this->nullableText($values['meta_title'] ?? null, 255),
                'meta_description' => $this->nullableText($values['meta_description'] ?? null),
            ];
        }

        return $result;
    }

    /** @return list<string> the album list cache tag of every Store View */
    private function indexTags(): array
    {
        return array_map(
            static fn($store): string => 'SMC_GALLERY_INDEX_' . (int)$store->getId(),
            array_values($this->storeManager->getStores(false))
        );
    }

    private function storeLabel(int $storeId): string
    {
        $store = $this->storeManager->getStore($storeId);

        return $store->getWebsite()->getName() . ' / ' . $store->getName();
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

    private function validateUrlKey(string $urlKey, int $storeId): void
    {
        if (strlen($urlKey) > 190 || $this->urlKeyGenerator->generate($urlKey) !== $urlKey) {
            throw new LocalizedException(__(
                'The URL key in %1 must contain at most 190 lowercase letters, numbers and single hyphens.',
                $this->storeLabel($storeId)
            ));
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
