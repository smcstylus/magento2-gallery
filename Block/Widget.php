<?php
/**
 * SMCstylus Gallery – CMS widget: one album as a grid or Slider gallery.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Block;

use Magento\Widget\Block\BlockInterface;
use Magento\Framework\Exception\NoSuchEntityException;

class Widget extends Album implements BlockInterface
{
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('SMCstylus_Gallery::album.phtml');
        $this->setData('is_widget', true);
    }

    protected function _prepareLayout(): self
    {
        $this->pageConfig->addPageAsset('SMCstylus_Gallery::css/gallery.css');
        return parent::_prepareLayout();
    }

    public function getCacheKeyInfo(): array
    {
        return array_merge(parent::getCacheKeyInfo(), [
            'WIDGET', (string)$this->getData('mode'), max(1, (int)($this->getData('limit') ?: 12)),
        ]);
    }

    public function domId(): string
    {
        return 'smcgallery-album-title-' . (int)$this->getAlbum()['album_id'] . '-'
            . substr(sha1($this->getNameInLayout()), 0, 8);
    }

    protected function _toHtml(): string
    {
        try {
            return parent::_toHtml();
        } catch (NoSuchEntityException) {
            return '';
        }
    }
}
