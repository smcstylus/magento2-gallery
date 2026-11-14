<?php
/**
 * SMCstylus Gallery – Storefront: album page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Album;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Gallery\Model\PublicGallery;

class View implements HttpGetActionInterface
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
        $id = max(0, (int)$this->request->getParam('id'));
        try {
            $album = $this->gallery->album($id, (int)$store->getId(), max(1, (int)$this->request->getParam('p', 1)));
        } catch (NoSuchEntityException) {
            return $this->forwardFactory->create()->forward('noroute');
        }
        $url = $store->getBaseUrl() . $album['request_path'];
        if (str_starts_with(trim((string)$this->request->getOriginalPathInfo(), '/'), 'smcgallery/')) {
            return $this->redirectFactory->create()->setHttpResponseCode(301)->setUrl($url);
        }
        $page = $this->pageFactory->create();
        $page->getConfig()->getTitle()->set((string)($album['meta_title'] ?: $album['title']));
        $crumbs = $page->getLayout()->getBlock('breadcrumbs');
        if ($crumbs) {
            $prefix = trim((string)$store->getConfig('smc_gallery/general/url_prefix'), '/');
            $crumbs->addCrumb('home', ['label' => __('Home'), 'title' => __('Go to Home Page'), 'link' => $store->getBaseUrl()]);
            $crumbs->addCrumb('gallery', ['label' => __('Gallery'), 'title' => __('Gallery'), 'link' => $store->getBaseUrl() . $prefix]);
            $crumbs->addCrumb('album', ['label' => $album['title'], 'title' => $album['title']]);
        }
        if ($album['meta_description']) {
            $page->getConfig()->setDescription((string)$album['meta_description']);
        }
        $canonical = $url . ($album['page'] > 1 ? '?p=' . $album['page'] : '');
        $page->getConfig()->addRemotePageAsset($canonical, 'canonical', ['attributes' => ['rel' => 'canonical']]);
        return $page;
    }
}
