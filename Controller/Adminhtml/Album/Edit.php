<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Album;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Gallery\Model\AlbumRepository;

class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::albums';

    public function __construct(
        Context $context,
        private readonly PageFactory $pageFactory,
        private readonly AlbumRepository $albums,
        private readonly StoreManagerInterface $storeManager
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $id = max(0, (int)$this->getRequest()->getParam('album_id'));
        $storeId = (int)$this->getRequest()->getParam('store', (int)$this->storeManager->getDefaultStoreView()?->getId());
        try {
            $title = $id ? (string)($this->albums->get($id, $storeId)['title'] ?? '') : '';
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $this->resultRedirectFactory->create()->setPath('*/*/index', ['store' => $storeId]);
        }
        $page = $this->pageFactory->create();
        $page->setActiveMenu('SMCstylus_Gallery::albums');
        $page->getConfig()->getTitle()->prepend($id ? __('Edit Album "%1"', $title ?: '#' . $id) : __('New Album'));
        return $page;
    }
}
