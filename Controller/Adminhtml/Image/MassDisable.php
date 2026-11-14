<?php
/**
 * SMCstylus Gallery – Admin: disable the selected images.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Image;

use Magento\Backend\App\Action\Context;
use SMCstylus\Gallery\Controller\Adminhtml\AbstractMass;
use SMCstylus\Gallery\Model\ItemRepository;
use SMCstylus\Gallery\Model\ResourceModel\Item\Grid\CollectionFactory;

class MassDisable extends AbstractMass
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::image_save';

    public function __construct(
        Context $context,
        private readonly ItemRepository $items,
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
        $count = $this->items->setActive($this->ids(), false);
        $this->messageManager->addSuccessMessage(__('%1 record(s) have been disabled.', $count));
        return $this->back();
    }
}
