<?php
/**
 * SMCstylus Gallery – Admin: delete the selected albums.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Album;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Gallery\Controller\Adminhtml\AbstractMass;
use SMCstylus\Gallery\Model\AlbumRepository;
use SMCstylus\Gallery\Model\ResourceModel\Album\Grid\CollectionFactory;

class MassDelete extends AbstractMass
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
        $done = 0;
        foreach ($this->ids() as $id) {
            try {
                $this->albums->delete($id);
                $done++;
            } catch (LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            }
        }
        $this->messageManager->addSuccessMessage(__('%1 album(s) have been deleted. Their images stay in the library.', $done));
        return $this->back();
    }
}
