<?php
/**
 * SMCstylus Gallery – Storefront data: published albums and their images per Store View.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;

class PublicGallery
{
    public const PAGE_SIZE = 24;
    public const MAX_PAGE_SIZE = 60;

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly UrlManager $urls
    ) {
    }

    /** @return array{rows:list<array<string,mixed>>,total:int,page:int,pages:int} */
    public function albums(int $storeId, int $page = 1): array
    {
        $this->assertEnabled($storeId);
        $db = $this->resource->getConnection();
        $album = $this->table('smcstylus_gallery_album');
        $values = $this->table('smcstylus_gallery_album_store');
        $links = $this->table('smcstylus_gallery_album_item');
        $items = $this->table('smcstylus_gallery_item');
        $counts = $db->select()->from(['l' => $links], ['album_id', 'item_count' => 'COUNT(*)'])
            ->join(['ci' => $items], 'ci.item_id = l.item_id AND ci.is_active = 1', [])
            ->group('l.album_id');
        $base = $db->select()->from(['a' => $album], ['album_id', 'position'])
            ->join(['s' => $values], $db->quoteInto('s.album_id = a.album_id AND s.store_id = ?', $storeId), [
                'title', 'url_key', 'description', 'meta_title', 'meta_description',
            ])->joinLeft(['c' => $counts], 'c.album_id = a.album_id', [
                'item_count' => new \Zend_Db_Expr('COALESCE(c.item_count, 0)'),
            ])->joinLeft(['i' => $items], 'i.item_id = a.cover_item_id AND i.is_active = 1', [
                'cover_path' => 'image_path', 'cover_width' => 'width', 'cover_height' => 'height', 'cover_variants' => 'variants',
            ])->where('a.is_active = 1')->where('s.is_active = 1');
        $total = (int)$db->fetchOne($db->select()->from(['x' => $base], 'COUNT(*)'));
        $pages = max(1, (int)ceil($total / self::PAGE_SIZE));
        $page = max(1, min($page, $pages));
        $rows = $db->fetchAll($base->order(['a.position ASC', 'a.album_id ASC'])
            ->limit(self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE));
        foreach ($rows as &$row) {
            $row['request_path'] = $this->urls->requestPath((int)$row['album_id'], $storeId);
        }
        unset($row);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /** @return array<string,mixed> */
    public function album(int $albumId, int $storeId, int $page = 1, int $pageSize = self::MAX_PAGE_SIZE): array
    {
        $this->assertEnabled($storeId);
        $db = $this->resource->getConnection();
        $row = $db->fetchRow($db->select()->from(['a' => $this->table('smcstylus_gallery_album')])
            ->join(['s' => $this->table('smcstylus_gallery_album_store')],
                $db->quoteInto('s.album_id = a.album_id AND s.store_id = ?', $storeId),
                ['store_is_active' => 'is_active', 'title', 'url_key', 'description', 'meta_title', 'meta_description'])
            ->where('a.album_id = ?', $albumId)->where('a.is_active = 1')->where('s.is_active = 1'));
        if (!$row) {
            throw new NoSuchEntityException(__('This gallery album is not available.'));
        }
        $count = (int)$db->fetchOne($db->select()->from(['l' => $this->table('smcstylus_gallery_album_item')], 'COUNT(*)')
            ->join(['i' => $this->table('smcstylus_gallery_item')], 'i.item_id = l.item_id AND i.is_active = 1', [])
            ->where('l.album_id = ?', $albumId));
        $pageSize = max(1, min($pageSize, self::MAX_PAGE_SIZE));
        $pages = max(1, (int)ceil($count / $pageSize));
        $page = max(1, min($page, $pages));
        $row['items'] = $db->fetchAll($db->select()
            ->from(['l' => $this->table('smcstylus_gallery_album_item')], ['position'])
            ->join(['i' => $this->table('smcstylus_gallery_item')], 'i.item_id = l.item_id AND i.is_active = 1', [
                'item_id', 'type', 'image_path', 'video_url', 'width', 'height', 'variants',
            ])->joinLeft(['d' => $this->table('smcstylus_gallery_item_store')], 'd.item_id = i.item_id AND d.store_id = 0', [])
            ->joinLeft(['v' => $this->table('smcstylus_gallery_item_store')],
                $db->quoteInto('v.item_id = i.item_id AND v.store_id = ?', $storeId), [
                    'item_title' => new \Zend_Db_Expr('COALESCE(v.title, d.title)'),
                    'item_description' => new \Zend_Db_Expr('COALESCE(v.description, d.description)'),
                    'alt_text' => new \Zend_Db_Expr('COALESCE(v.alt_text, d.alt_text)'),
                ])->where('l.album_id = ?', $albumId)->order(['l.position ASC', 'i.item_id ASC'])
            ->limit($pageSize, ($page - 1) * $pageSize));
        $row['request_path'] = $this->urls->requestPath($albumId, $storeId);
        $row['page'] = $page;
        $row['pages'] = $pages;
        $row['total'] = $count;
        return $row;
    }

    private function assertEnabled(int $storeId): void
    {
        if (!$this->urls->isEnabled($storeId)) {
            throw new NoSuchEntityException(__('The gallery storefront is disabled.'));
        }
    }

    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
