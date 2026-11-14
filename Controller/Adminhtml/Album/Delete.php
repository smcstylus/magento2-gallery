<?php
/**
 * SMCstylus Gallery – Admin: delete one album.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Album;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Gallery\Model\AlbumRepository;

class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::albums';

    public function __construct(Context $context, private readonly AlbumRepository $albums)
    {
        parent::__construct($context);
    }

    public function execute()
    {
        try {
            $this->albums->delete((int)$this->getRequest()->getParam('album_id'));
            $this->messageManager->addSuccessMessage(__('The album has been deleted. Its images stay in the library.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
