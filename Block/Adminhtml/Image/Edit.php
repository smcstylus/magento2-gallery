<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Block\Adminhtml\Image;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Gallery\Model\ItemRepository;

class Edit extends Template
{
    private ?array $item = null;

    public function __construct(
        Context $context,
        private readonly ItemRepository $items,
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

    /** @return array<string,mixed> */
    public function getItem(): array
    {
        return $this->item ??= $this->items->get(
            (int)$this->getRequest()->getParam('item_id'),
            $this->getStoreId()
        );
    }

    public function getVersion(): string
    {
        return $this->items->version($this->getItem());
    }

    public function getImageUrl(): string
    {
        return $this->storeManager->getStore($this->getStoreId())->getBaseUrl(UrlInterface::URL_TYPE_MEDIA)
            . ltrim((string)$this->getItem()['image_path'], '/');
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
