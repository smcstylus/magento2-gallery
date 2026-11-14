<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Block;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Gallery\Model\PublicGallery;

class Index extends Template implements IdentityInterface
{
    use GalleryBase;
    private ?array $dataSet = null;

    public function __construct(
        Context $context,
        private readonly PublicGallery $gallery,
        private readonly StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /** @return array{rows:list<array<string,mixed>>,total:int,page:int,pages:int} */
    public function getGalleryData(): array
    {
        return $this->dataSet ??= $this->gallery->albums(
            (int)$this->storeManager->getStore()->getId(),
            max(1, (int)$this->getRequest()->getParam('p', 1))
        );
    }

    public function pageUrl(int $page): string
    {
        $url = $this->publicUrl((string)$this->storeManager->getStore()->getConfig('smc_gallery/general/url_prefix'));
        return $url . ($page > 1 ? '?p=' . $page : '');
    }

    public function getIdentities(): array
    {
        return array_merge(['SMC_GALLERY_INDEX_' . $this->storeManager->getStore()->getId()], array_map(
            static fn(array $row): string => 'SMC_GALLERY_ALBUM_' . $row['album_id'],
            $this->getGalleryData()['rows']
        ));
    }

    public function getCacheKeyInfo(): array
    {
        return ['SMC_GALLERY_INDEX', $this->storeManager->getStore()->getId(), $this->getGalleryData()['page']];
    }
}
