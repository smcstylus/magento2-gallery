<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Album;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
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
        $storeId = (int)$this->getRequest()->getParam('store');
        try {
            $this->albums->delete((int)$this->getRequest()->getParam('album_id'));
            $this->messageManager->addSuccessMessage(__('The album has been deleted. Images remain in the library.'));
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/index', ['store' => $storeId]);
    }
}
