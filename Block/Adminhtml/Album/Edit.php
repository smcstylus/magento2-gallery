<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Block\Adminhtml\Album;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Gallery\Model\AlbumRepository;

class Edit extends Template
{
    private ?array $album = null;
    private ?array $items = null;

    public function __construct(
        Context $context,
        private readonly AlbumRepository $albums,
        private readonly StoreManagerInterface $storeManager,
        private readonly DataPersistorInterface $dataPersistor,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getStoreId(): int
    {
        $default = $this->storeManager->getDefaultStoreView();
        return (int)$this->getRequest()->getParam('store', $default ? $default->getId() : 0);
    }

    /** @return array<string, mixed> */
    public function getAlbum(): array
    {
        if ($this->album !== null) {
            return $this->album;
        }
        $id = max(0, (int)$this->getRequest()->getParam('album_id'));
        $row = $id ? $this->albums->get($id, $this->getStoreId()) : [
            'album_id' => 0,
            'is_active' => 1,
            'position' => 0,
            'cover_item_id' => null,
            'store_is_active' => 0,
            'title' => '',
            'url_key' => '',
            'description' => '',
            'meta_title' => '',
            'meta_description' => '',
            'item_ids' => [],
        ];
        $draft = $this->dataPersistor->get('smc_gallery_album');
        $this->dataPersistor->clear('smc_gallery_album');
        $this->album = is_array($draft) ? array_replace($row, $draft) : $row;
        return $this->album;
    }

    public function getVersion(): string
    {
        $album = $this->getAlbum();
        if (array_key_exists('version', $album)) {
            return (string)$album['version'];
        }
        return !empty($album['album_id']) ? $this->albums->version($album) : '';
    }

    /** @return list<array<string, mixed>> */
    public function getItems(): array
    {
        return $this->items ??= $this->albums->listItems($this->getStoreId());
    }

    /** @return list<array{value:int,label:string}> */
    public function getStoreOptions(): array
    {
        $options = [];
        foreach ($this->storeManager->getStores(false) as $store) {
            $options[] = [
                'value' => (int)$store->getId(),
                'label' => $store->getWebsite()->getName() . ' / ' . $store->getName() . ' (' . $store->getCode() . ')',
            ];
        }
        return $options;
    }
}
