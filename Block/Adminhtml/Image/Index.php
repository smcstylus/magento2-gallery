<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Block\Adminhtml\Image;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\UrlInterface;
use SMCstylus\Gallery\Model\AlbumRepository;

class Index extends Template
{
    public function __construct(
        Context $context,
        private readonly AlbumRepository $albums,
        private readonly StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getStoreId(): int
    {
        $default = $this->storeManager->getDefaultStoreView();
        return (int)$this->getRequest()->getParam('store', $default ? $default->getId() : 0);
    }

    /** @return list<array<string, mixed>> */
    public function getRows(): array
    {
        return $this->albums->listItems($this->getStoreId());
    }

    public function getImageUrl(string $path): string
    {
        return $this->storeManager->getStore($this->getStoreId())->getBaseUrl(UrlInterface::URL_TYPE_MEDIA)
            . ltrim($path, '/');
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
