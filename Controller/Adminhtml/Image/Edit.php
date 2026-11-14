<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Image;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Result\PageFactory;

class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::images';

    public function __construct(Context $context, private readonly PageFactory $pageFactory)
    {
        parent::__construct($context);
    }

    public function execute()
    {
        if ((int)$this->getRequest()->getParam('item_id') <= 0) {
            $this->messageManager->addErrorMessage(__('Choose an existing image.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/index');
        }
        $page = $this->pageFactory->create();
        $page->setActiveMenu('SMCstylus_Gallery::images');
        $page->getConfig()->getTitle()->prepend(__('Edit Gallery Image'));
        return $page;
    }
}
