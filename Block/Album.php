<?php
/**
 * SMCstylus Gallery – Storefront: one album page or album widget.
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
use SMCstylus\Slider\ViewModel\Slider;

class Album extends Template implements IdentityInterface
{
    use GalleryBase;
    private ?array $album = null;

    public function __construct(
        Context $context,
        private readonly PublicGallery $gallery,
        private readonly StoreManagerInterface $storeManager,
        private readonly Slider $slider,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /** @return array<string,mixed> */
    public function getAlbum(): array
    {
        return $this->album ??= $this->gallery->album(
            (int)($this->getData('album_id') ?: $this->getRequest()->getParam('id')),
            (int)$this->storeManager->getStore()->getId(),
            $this->getData('is_widget') ? 1 : max(1, (int)$this->getRequest()->getParam('p', 1)),
            $this->getData('is_widget') ? max(1, (int)($this->getData('limit') ?: 12)) : PublicGallery::MAX_PAGE_SIZE
        );
    }

    public function getSlider(): Slider { return $this->slider; }

    public function isWidget(): bool { return (bool)$this->getData('is_widget'); }

    public function pageUrl(int $page): string
    {
        return $this->publicUrl((string)$this->getAlbum()['request_path']) . ($page > 1 ? '?p=' . $page : '');
    }

    public function getIdentities(): array
    {
        $album = $this->getAlbum();
        return array_merge(['SMC_GALLERY_ALBUM_' . $album['album_id']], array_map(
            static fn(array $row): string => 'SMC_GALLERY_ITEM_' . $row['item_id'],
            $album['items']
        ));
    }

    public function getCacheKeyInfo(): array
    {
        $album = $this->getAlbum();
        return ['SMC_GALLERY_ALBUM', $this->storeManager->getStore()->getId(), $album['album_id'], $album['page']];
    }
}
