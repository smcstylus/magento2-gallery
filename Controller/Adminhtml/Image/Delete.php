<?php
/**
 * SMCstylus Gallery – Admin: delete one image and its files.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Image;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Gallery\Model\ImageStorage;
use SMCstylus\Gallery\Model\ItemRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::image_delete';

    public function __construct(
        Context $context,
        private readonly ItemRepository $items,
        private readonly ImageStorage $storage,
        private readonly LoggerManager $loggerManager
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $itemId = max(0, (int)$this->getRequest()->getParam('item_id'));
        try {
            $file = $this->items->delete($itemId);
            $this->storage->delete($file['path'], $file['variants']);
            $this->messageManager->addSuccessMessage(__('The image has been deleted.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/index');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_Gallery')->error(
                '[Image delete] The image could not be deleted',
                ['item' => $itemId, 'error' => $e->getMessage()]
            );
            $this->messageManager->addErrorMessage(__('An unexpected error stopped the delete.'));
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/edit', ['item_id' => $itemId]);
    }
}
