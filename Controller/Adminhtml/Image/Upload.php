<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Image;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Gallery\Model\ImageStorage;
use SMCstylus\Gallery\Model\ItemRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

class Upload extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::image_upload';

    public function __construct(
        Context $context,
        private readonly ImageStorage $storage,
        private readonly ItemRepository $items,
        private readonly LoggerManager $loggerManager
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $storeId = max(0, (int)$this->getRequest()->getParam('store'));
        $file = null;
        try {
            $file = $this->storage->storeUploaded('image');
            $itemId = $this->items->create($file, [
                'title' => $this->getRequest()->getParam('title'),
                'description' => $this->getRequest()->getParam('description'),
                'alt_text' => $this->getRequest()->getParam('alt_text'),
                'video_url' => $this->getRequest()->getParam('video_url'),
                'is_active' => $this->getRequest()->getParam('is_active', 0),
            ], $storeId);
            $this->messageManager->addSuccessMessage(__('Image %1 was uploaded safely.', $itemId));
        } catch (LocalizedException $e) {
            if ($file !== null) {
                $this->storage->delete($file['path'], $file['variants']);
            }
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            if ($file !== null) {
                $this->storage->delete($file['path'], $file['variants']);
            }
            $this->loggerManager->getForModule('SMCstylus_Gallery')->error(
                '[Image upload] The image could not be stored',
                ['error' => $e->getMessage()]
            );
            $this->messageManager->addErrorMessage(__('An unexpected error stopped the upload; no image was added.'));
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/index', ['store' => $storeId]);
    }
}
