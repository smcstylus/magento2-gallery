<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Image;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Gallery\Model\ItemRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::image_save';

    public function __construct(
        Context $context,
        private readonly ItemRepository $items,
        private readonly LoggerManager $loggerManager
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $itemId = max(0, (int)$this->getRequest()->getParam('item_id'));
        $storeId = max(0, (int)$this->getRequest()->getParam('store'));
        try {
            $this->items->save($itemId, [
                'title' => $this->getRequest()->getParam('title'),
                'description' => $this->getRequest()->getParam('description'),
                'alt_text' => $this->getRequest()->getParam('alt_text'),
                'video_url' => $this->getRequest()->getParam('video_url'),
                'is_active' => $this->getRequest()->getParam('is_active', 0),
            ], $storeId, (string)$this->getRequest()->getParam('version'));
            $this->messageManager->addSuccessMessage(__('The image text has been saved for the selected Store View.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_Gallery')->error(
                '[Image save] The image could not be saved',
                ['item' => $itemId, 'error' => $e->getMessage()]
            );
            $this->messageManager->addErrorMessage(__('An unexpected error stopped the save; nothing was changed.'));
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/edit', ['item_id' => $itemId, 'store' => $storeId]);
    }
}
