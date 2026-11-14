<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Index;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Gallery\Model\PublicGallery;

class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly PageFactory $pageFactory,
        private readonly ForwardFactory $forwardFactory,
        private readonly RedirectFactory $redirectFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly PublicGallery $gallery
    ) {
    }

    public function execute()
    {
        $store = $this->storeManager->getStore();
        try {
            $data = $this->gallery->albums((int)$store->getId(), max(1, (int)$this->request->getParam('p', 1)));
        } catch (NoSuchEntityException) {
            return $this->forwardFactory->create()->forward('noroute');
        }
        $path = trim((string)$store->getConfig('smc_gallery/general/url_prefix'), '/');
        if (str_starts_with(trim((string)$this->request->getOriginalPathInfo(), '/'), 'smcgallery/')) {
            return $this->redirectFactory->create()->setHttpResponseCode(301)->setUrl($store->getBaseUrl() . $path);
        }
        $page = $this->pageFactory->create();
        $page->getConfig()->getTitle()->set(__('Gallery'));
        $canonical = $store->getBaseUrl() . $path . ($data['page'] > 1 ? '?p=' . $data['page'] : '');
        $page->getConfig()->addRemotePageAsset($canonical, 'canonical', ['attributes' => ['rel' => 'canonical']]);
        return $page;
    }
}
