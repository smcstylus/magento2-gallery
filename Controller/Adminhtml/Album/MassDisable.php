<?php
/**
 * SMCstylus Gallery – Admin: disable the selected albums.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Album;

use Magento\Backend\App\Action\Context;
use SMCstylus\Gallery\Controller\Adminhtml\AbstractMass;
use SMCstylus\Gallery\Model\AlbumRepository;
use SMCstylus\Gallery\Model\ResourceModel\Album\Grid\CollectionFactory;

class MassDisable extends AbstractMass
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::albums';

    public function __construct(
        Context $context,
        private readonly AlbumRepository $albums,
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
        $count = $this->albums->setActive($this->ids(), false);
        $this->messageManager->addSuccessMessage(__('%1 record(s) have been disabled.', $count));
        return $this->back();
    }
}
