<?php
/**
 * SMCstylus Gallery – Admin: delete the selected images that no album uses.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Image;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Gallery\Controller\Adminhtml\AbstractMass;
use SMCstylus\Gallery\Model\ImageStorage;
use SMCstylus\Gallery\Model\ItemRepository;
use SMCstylus\Gallery\Model\ResourceModel\Item\Grid\CollectionFactory;

class MassDelete extends AbstractMass
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::image_delete';

    public function __construct(
        Context $context,
        private readonly ItemRepository $items,
        private readonly ImageStorage $storage,
        private readonly CollectionFactory $collections
    ) {
        parent::__construct($context);
    }

    protected function gridCollection()
    {
        return $this->collections->create();
    }

    public function execute()
    {
        $done = 0;
        $skipped = 0;
        foreach ($this->ids() as $id) {
            try {
                $file = $this->items->delete($id);
                $this->storage->delete($file['path'], $file['variants']);
                $done++;
            } catch (LocalizedException) {
                $skipped++;
            }
        }
        $this->messageManager->addSuccessMessage(__('%1 image(s) have been deleted.', $done));
        if ($skipped) {
            $this->messageManager->addNoticeMessage(__('%1 image(s) are used in an album and were kept.', $skipped));
        }
        return $this->back();
    }
}
