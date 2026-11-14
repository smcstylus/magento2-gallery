<?php
/**
 * SMCstylus Gallery – Admin: image form page.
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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Gallery\Model\ItemRepository;

class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::images';

    public function __construct(
        Context $context,
        private readonly PageFactory $pageFactory,
        private readonly ItemRepository $items
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $id = max(0, (int)$this->getRequest()->getParam('item_id'));
        try {
            $item = $this->items->load($id);
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('Choose an existing image.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/index');
        }
        $page = $this->pageFactory->create();
        $page->setActiveMenu('SMCstylus_Gallery::images');
        $titles = array_filter(array_column($item['stores'], 'title'));
        $page->getConfig()->getTitle()->prepend(__('Edit Image "%1"', reset($titles) ?: '#' . $id));
        return $page;
    }
}
