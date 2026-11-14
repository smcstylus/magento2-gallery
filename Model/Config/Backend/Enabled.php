<?php
/**
 * SMCstylus Gallery – Settings: storefront switch, per Store View, with its URL rewrites.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Gallery\Model\UrlManager;

class Enabled extends Value
{
    private readonly \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig;

    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\App\Config\ScopeConfigInterface $config,
        \Magento\Framework\App\Cache\TypeListInterface $cacheTypeList,
        private readonly UrlManager $urlManager,
        ?\Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        ?\Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->scopeConfig = $config;
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    public function beforeSave(): self
    {
        if ((string)$this->getScope() !== 'stores' || (int)$this->getScopeId() <= 0) {
            throw new LocalizedException(__('Enable Gallery separately for each Store View.'));
        }
        $this->setValue((int)(bool)$this->getValue());
        return parent::beforeSave();
    }

    public function afterSave(): self
    {
        $storeId = (int)$this->getScopeId();
        if ((int)$this->getValue() === 1) {
            $prefix = (string)$this->scopeConfig->getValue('smc_gallery/general/url_prefix', 'stores', $storeId);
            $this->urlManager->syncStorePrefix($storeId, $prefix);
        } else {
            $this->urlManager->removeStore($storeId);
        }
        return parent::afterSave();
    }
}
