<?php
/**
 * SMCstylus Gallery – Gallery URL rewrites: prefixes, album paths and their redirect history.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\ScopeInterface;

class UrlManager
{
    public const ALBUM_TYPE = 'smc_gallery_album';
    public const INDEX_TYPE = 'smc_gallery_index';

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly CacheInvalidator $cacheInvalidator
    ) {
    }

    public function syncAlbum(int $albumId, int $storeId, string $urlKey, ?string $prefix = null): string
    {
        $prefix ??= trim((string)$this->scopeConfig->getValue(
            'smc_gallery/general/url_prefix',
            ScopeInterface::SCOPE_STORE,
            $storeId
        ), '/');
        $requestPath = $prefix . '/' . $urlKey;
        $this->assertPath($requestPath);
        $this->write(self::ALBUM_TYPE, $albumId, $storeId, $requestPath, "smcgallery/album/view/id/{$albumId}");
        return $requestPath;
    }

    public function isEnabled(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag('smc_gallery/general/enabled', ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function syncStorePrefix(int $storeId, string $prefix): void
    {
        $this->assertPath($prefix);
        $db = $this->resource->getConnection();
        $db->beginTransaction();
        try {
            $this->write(self::INDEX_TYPE, 0, $storeId, $prefix, 'smcgallery/index/index');
            $rows = $db->fetchAll($db->select()
                ->from($this->resource->getTableName('smcstylus_gallery_album_store'), ['album_id', 'url_key'])
                ->where('store_id = ?', $storeId));
            foreach ($rows as $row) {
                $this->syncAlbum((int)$row['album_id'], $storeId, (string)$row['url_key'], $prefix);
            }
            $db->commit();
            $this->cleanStore($storeId);
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function requestPath(int $albumId, int $storeId): ?string
    {
        $db = $this->resource->getConnection();
        $value = $db->fetchOne($db->select()->from(
            $this->resource->getTableName('url_rewrite'),
            'request_path'
        )->where('entity_type = ?', self::ALBUM_TYPE)
            ->where('entity_id = ?', $albumId)
            ->where('store_id = ?', $storeId)
            ->where('redirect_type = 0'));
        return is_string($value) && $value !== '' ? $value : null;
    }

    public function deleteAlbum(int $albumId): void
    {
        $this->resource->getConnection()->delete(
            $this->resource->getTableName('url_rewrite'),
            ['entity_type = ?' => self::ALBUM_TYPE, 'entity_id = ?' => $albumId]
        );
    }

    /** Drop the album's current and historic paths in one Store View, used when its translation is removed. */
    public function deleteAlbumStore(int $albumId, int $storeId): void
    {
        $this->resource->getConnection()->delete(
            $this->resource->getTableName('url_rewrite'),
            ['entity_type = ?' => self::ALBUM_TYPE, 'entity_id = ?' => $albumId, 'store_id = ?' => $storeId]
        );
    }

    public function removeStore(int $storeId): void
    {
        $this->resource->getConnection()->delete(
            $this->resource->getTableName('url_rewrite'),
            ['entity_type IN (?)' => [self::ALBUM_TYPE, self::INDEX_TYPE], 'store_id = ?' => $storeId]
        );
        $this->cleanStore($storeId);
    }

    private function write(string $type, int $entityId, int $storeId, string $requestPath, string $targetPath): void
    {
        $db = $this->resource->getConnection();
        $table = $this->resource->getTableName('url_rewrite');
        $occupied = $db->fetchRow($db->select()->from($table)
            ->where('store_id = ?', $storeId)->where('request_path = ?', $requestPath));
        if ($occupied && ((string)$occupied['entity_type'] !== $type || (int)$occupied['entity_id'] !== $entityId)) {
            throw new LocalizedException(__('The public path "%1" is already used in this Store View.', $requestPath));
        }
        $db->update($table, [
            'target_path' => $requestPath,
            'redirect_type' => 301,
        ], [
            'entity_type = ?' => $type,
            'entity_id = ?' => $entityId,
            'store_id = ?' => $storeId,
            'redirect_type = ?' => 0,
            'request_path != ?' => $requestPath,
        ]);
        $db->update($table, ['target_path' => $requestPath], [
            'entity_type = ?' => $type,
            'entity_id = ?' => $entityId,
            'store_id = ?' => $storeId,
            'redirect_type != ?' => 0,
        ]);
        $data = [
            'entity_type' => $type,
            'entity_id' => $entityId,
            'request_path' => $requestPath,
            'target_path' => $targetPath,
            'redirect_type' => 0,
            'store_id' => $storeId,
            'description' => 'SMCstylus Gallery',
            'is_autogenerated' => 1,
            'metadata' => null,
        ];
        if ($occupied) {
            $db->update($table, $data, ['url_rewrite_id = ?' => (int)$occupied['url_rewrite_id']]);
        } else {
            $db->insert($table, $data);
        }
    }

    private function assertPath(string $path): void
    {
        if ($path === '' || strlen($path) > 255 || str_starts_with($path, '/') || str_ends_with($path, '/')
            || preg_match('#^[a-z0-9]+(?:-[a-z0-9]+)*(?:/[a-z0-9]+(?:-[a-z0-9]+)*)?$#D', $path) !== 1
        ) {
            throw new LocalizedException(__('The localized Gallery URL path is invalid or longer than 255 characters.'));
        }
    }

    private function cleanStore(int $storeId): void
    {
        $albumIds = array_map('intval', $this->resource->getConnection()->fetchCol(
            $this->resource->getConnection()->select()
                ->from($this->resource->getTableName('smcstylus_gallery_album_store'), 'album_id')
                ->where('store_id = ?', $storeId)
        ));
        $this->cacheInvalidator->clean([
            'SMC_GALLERY_INDEX_' . $storeId,
            ...array_map(static fn(int $id): string => 'SMC_GALLERY_ALBUM_' . $id, $albumIds),
        ]);
    }
}
