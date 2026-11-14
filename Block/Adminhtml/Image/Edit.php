<?php
/**
 * SMCstylus Gallery – Image form: preview, file facts, albums using it and the texts per Store View.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Block\Adminhtml\Image;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Gallery\Model\ItemRepository;
use SMCstylus\Gallery\Model\StoreList;

class Edit extends Template
{
    private ?array $item = null;

    public function __construct(
        Context $context,
        private readonly ItemRepository $items,
        private readonly StoreManagerInterface $storeManager,
        private readonly StoreList $storeList,
        private readonly ResourceConnection $resource,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /** @return array<string, mixed> */
    public function getItem(): array
    {
        return $this->item ??= $this->items->load((int)$this->getRequest()->getParam('item_id'));
    }

    public function getVersion(): string
    {
        return $this->items->version($this->getItem());
    }

    public function getImageUrl(int $side = 0): string
    {
        $item = $this->getItem();
        $variants = json_decode((string)($item['variants'] ?? ''), true);
        $path = $side ? ($variants[(string)$side]['path'] ?? $item['image_path']) : $item['image_path'];

        return $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . ltrim((string)$path, '/');
    }

    /** @return array<int, string> store ID => "Website / Store View" */
    public function getStores(): array
    {
        return $this->storeList->labels();
    }

    /** @return array<string, string|null> the stored texts of a Store View (0 = default); null = use default */
    public function getTexts(int $storeId): array
    {
        $row = $this->getItem()['stores'][$storeId] ?? [];
        $texts = [];
        foreach (array_keys(ItemRepository::TEXT_FIELDS) as $field) {
            $texts[$field] = isset($row[$field]) ? (string)$row[$field] : null;
        }

        return $texts;
    }

    /** @return list<array{id:int,title:string,cover:bool}> albums that show the image or use it as cover */
    public function getAlbums(): array
    {
        $ids = $this->getItem()['album_ids'];
        if (!$ids) {
            return [];
        }
        $db = $this->resource->getConnection();
        $store = $this->resource->getTableName('smcstylus_gallery_album_store');
        $rows = $db->fetchAll($db->select()
            ->from(['a' => $this->resource->getTableName('smcstylus_gallery_album')], ['album_id', 'cover_item_id'])
            ->columns(['title' => new \Zend_Db_Expr("(SELECT s.title FROM {$store} s WHERE s.album_id = a.album_id"
                . ' ORDER BY s.is_active DESC, s.store_id LIMIT 1)')])
            ->where('a.album_id IN (?)', $ids)
            ->order('a.album_id'));

        return array_map(fn(array $row): array => [
            'id' => (int)$row['album_id'],
            'title' => (string)($row['title'] ?: '#' . $row['album_id']),
            'cover' => (int)$row['cover_item_id'] === (int)$this->getItem()['item_id'],
        ], $rows);
    }

    public function canSave(): bool
    {
        return $this->_authorization->isAllowed('SMCstylus_Gallery::image_save');
    }

    public function canDelete(): bool
    {
        return !$this->getItem()['album_ids'] && $this->_authorization->isAllowed('SMCstylus_Gallery::image_delete');
    }
}
