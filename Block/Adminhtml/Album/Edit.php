<?php
/**
 * SMCstylus Gallery – Album form: global settings, every Store View's texts and the album images.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Block\Adminhtml\Album;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Gallery\Model\AlbumRepository;
use SMCstylus\Gallery\Model\ItemRepository;
use SMCstylus\Gallery\Model\StoreList;
use SMCstylus\Gallery\Model\UrlManager;

/** After a failed save the posted values (kept by the data persistor) win over the stored ones. */
class Edit extends Template
{
    private ?array $album = null;
    private ?array $library = null;

    public function __construct(
        Context $context,
        private readonly AlbumRepository $albums,
        private readonly ItemRepository $items,
        private readonly UrlManager $urls,
        private readonly StoreManagerInterface $storeManager,
        private readonly StoreList $storeList,
        private readonly DataPersistorInterface $dataPersistor,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getAlbumId(): int
    {
        return max(0, (int)$this->getRequest()->getParam('album_id'));
    }

    /** @return array<string, mixed> */
    public function getAlbum(): array
    {
        if ($this->album !== null) {
            return $this->album;
        }
        $id = $this->getAlbumId();
        $album = $id ? $this->albums->load($id) : [
            'album_id' => 0, 'is_active' => 1, 'position' => 0, 'cover_item_id' => null,
            'stores' => [], 'item_ids' => [],
        ];
        $album['version'] = $id ? $this->albums->version($album) : '';
        $draft = $this->dataPersistor->get('smc_gallery_album');
        $this->dataPersistor->clear('smc_gallery_album');
        if (is_array($draft) && (int)($draft['album_id'] ?? 0) === $id) {
            $album = array_replace($album, $draft);
        }

        return $this->album = $album;
    }

    /** @return array<int, string> store ID => "Website / Store View" */
    public function getStores(): array
    {
        return $this->storeList->labels();
    }

    /** @return array<string, mixed> the texts of one Store View, empty when it has no translation */
    public function getStoreValues(int $storeId): array
    {
        return ($this->getAlbum()['stores'][$storeId] ?? []) + [
            'is_active' => 0, 'title' => '', 'url_key' => '', 'description' => '', 'meta_title' => '', 'meta_description' => '',
        ];
    }

    /** Public address of the album in a Store View, when the storefront is on there. */
    public function getPublicUrl(int $storeId): ?string
    {
        $id = $this->getAlbumId();
        $path = $id && $this->urls->isEnabled($storeId) ? $this->urls->requestPath($id, $storeId) : null;

        return $path ? $this->storeManager->getStore($storeId)->getBaseUrl() . $path : null;
    }

    public function isStorefrontOn(int $storeId): bool
    {
        return $this->urls->isEnabled($storeId);
    }

    /** @return array<int, array<string, mixed>> every library image keyed by ID, newest first */
    public function getLibrary(): array
    {
        if ($this->library === null) {
            $this->library = [];
            foreach ($this->items->library() as $row) {
                $this->library[(int)$row['item_id']] = $row;
            }
        }

        return $this->library;
    }

    /** @return list<int> the album's images in display order */
    public function getSelectedIds(): array
    {
        return array_values(array_filter(
            array_map('intval', (array)$this->getAlbum()['item_ids']),
            fn(int $id): bool => isset($this->getLibrary()[$id])
        ));
    }

    /** @param array<string, mixed> $item */
    public function thumbUrl(array $item): string
    {
        $variants = json_decode((string)($item['variants'] ?? ''), true);
        $path = $variants['320']['path'] ?? $item['image_path'];

        return $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . ltrim((string)$path, '/');
    }

    public function canDelete(): bool
    {
        return $this->getAlbumId() > 0 && $this->_authorization->isAllowed('SMCstylus_Gallery::albums');
    }
}
