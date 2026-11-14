<?php
/**
 * SMCstylus Gallery – Image upload form: the albums the new images can go straight into.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Block\Adminhtml\Image;

use Magento\Backend\Block\Template;
use SMCstylus\Gallery\Model\ResourceModel\Album\Grid\CollectionFactory;

class Upload extends Template
{
    public function __construct(
        Template\Context $context,
        private readonly CollectionFactory $albums,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /** @return array<int, string> album ID => title */
    public function getAlbumOptions(): array
    {
        $options = [];
        foreach ($this->albums->create()->setOrder('title', 'ASC') as $album) {
            $options[(int)$album->getId()] = (string)($album->getData('title') ?: '#' . $album->getId());
        }

        return $options;
    }

    public function getSelectedAlbum(): int
    {
        return max(0, (int)$this->getRequest()->getParam('album_id'));
    }

    public function canEditAlbums(): bool
    {
        return $this->_authorization->isAllowed('SMCstylus_Gallery::albums');
    }
}
