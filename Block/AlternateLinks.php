<?php
/**
 * SMCstylus Gallery – Storefront: hreflang links of the gallery pages.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Block;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Gallery\Model\UrlManager;

class AlternateLinks extends AbstractBlock
{
    public function __construct(
        Context $context,
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ResourceConnection $resource,
        private readonly UrlManager $urls,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    protected function _toHtml(): string
    {
        $current = $this->storeManager->getStore();
        $stores = array_filter(
            $this->storeManager->getWebsite((int)$current->getWebsiteId())->getStores(),
            fn($store): bool => (bool)$store->getIsActive() && $this->urls->isEnabled((int)$store->getId())
        );
        if (count($stores) < 2) {
            return '';
        }
        $albumId = $this->getRequest()->getFullActionName() === 'smcgallery_album_view'
            ? max(0, (int)$this->getRequest()->getParam('id'))
            : null;
        $urls = [];
        foreach ($stores as $store) {
            $storeId = (int)$store->getId();
            if ($albumId === null) {
                $path = trim((string)$this->scopeConfig->getValue(
                    'smc_gallery/general/url_prefix', ScopeInterface::SCOPE_STORE, $storeId
                ), '/');
            } else {
                if (!$this->albumIsPublished($albumId, $storeId)) {
                    continue;
                }
                $path = $this->urls->requestPath($albumId, $storeId);
            }
            if (is_string($path) && $path !== '') {
                $urls[$storeId] = rtrim((string)$store->getBaseUrl(), '/') . '/' . ltrim($path, '/');
            }
        }
        if (count($urls) < 2) {
            return '';
        }
        $html = '';
        foreach ($stores as $store) {
            $storeId = (int)$store->getId();
            if (!isset($urls[$storeId])) {
                continue;
            }
            $locale = (string)$this->scopeConfig->getValue(
                'general/locale/code', ScopeInterface::SCOPE_STORE, $storeId
            );
            $lang = strtolower(strtok($locale, '_') ?: (string)$store->getCode());
            $html .= '<link rel="alternate" hreflang="' . $this->escapeHtmlAttr($lang)
                . '" href="' . $this->escapeUrl($urls[$storeId]) . '" />' . "\n";
        }
        $defaultStoreId = (int)$this->storeManager->getWebsite((int)$current->getWebsiteId())->getDefaultStore()->getId();
        if (isset($urls[$defaultStoreId])) {
            $html .= '<link rel="alternate" hreflang="x-default" href="'
                . $this->escapeUrl($urls[$defaultStoreId]) . '" />' . "\n";
        }
        return $html;
    }

    private function albumIsPublished(int $albumId, int $storeId): bool
    {
        return (bool)$this->resource->getConnection()->fetchOne(
            $this->resource->getConnection()->select()
                ->from(['a' => $this->resource->getTableName('smcstylus_gallery_album')], 'album_id')
                ->join(['s' => $this->resource->getTableName('smcstylus_gallery_album_store')],
                    's.album_id = a.album_id', [])
                ->where('a.album_id = ?', $albumId)
                ->where('a.is_active = 1')
                ->where('s.store_id = ?', $storeId)
                ->where('s.is_active = 1')
                ->limit(1)
        );
    }
}
