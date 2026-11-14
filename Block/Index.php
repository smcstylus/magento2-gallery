<?php
/**
 * SMCstylus Gallery – Storefront: the album list.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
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

    public function getPageTitle(): string
    {
        $title = trim((string)$this->storeManager->getStore()->getConfig('smc_gallery/page/title'));
        return $title !== '' ? $title : (string)__('Gallery');
    }

    /** A banner above the list usually carries the page's h1, so the list title steps down to h2. */
    public function hasTopBlock(): bool
    {
        return trim((string)$this->storeManager->getStore()->getConfig('smc_gallery/page/block_top')) !== '';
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
