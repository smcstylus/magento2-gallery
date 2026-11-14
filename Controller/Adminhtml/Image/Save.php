<?php
/**
 * SMCstylus Gallery – Admin: save an image's settings and its texts in every Store View.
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
        $request = $this->getRequest();
        $itemId = max(0, (int)$request->getParam('item_id'));
        // a disabled "Use default" field is not posted, so it arrives as missing = use default
        $stores = $request->getParam('stores', []);
        try {
            $this->items->save($itemId, [
                'is_active' => $request->getParam('is_active', '0'),
                'video_url' => $request->getParam('video_url'),
                'stores' => is_array($stores) ? $stores : [],
            ], (string)$request->getParam('version'));
            $this->messageManager->addSuccessMessage(__('The image has been saved.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage(__('The image was not saved. %1', $e->getMessage()));
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_Gallery')->error(
                '[Image save] The image could not be saved',
                ['item' => $itemId, 'error' => $e->getMessage()]
            );
            $this->messageManager->addErrorMessage(__('An unexpected error stopped the save; nothing was changed.'));
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/edit', ['item_id' => $itemId]);
    }
}
