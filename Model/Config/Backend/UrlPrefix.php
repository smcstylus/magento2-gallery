<?php
/**
 * SMCstylus Gallery – Settings: URL prefix, per Store View, with its URL rewrites.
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
use SMCstylus\MainCore\Helper\UrlKeyGenerator;
use SMCstylus\Gallery\Model\UrlManager;

class UrlPrefix extends Value
{
    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\App\Config\ScopeConfigInterface $config,
        \Magento\Framework\App\Cache\TypeListInterface $cacheTypeList,
        private readonly UrlKeyGenerator $urlKeyGenerator,
        private readonly UrlManager $urlManager,
        ?\Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        ?\Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    public function beforeSave(): self
    {
        $value = trim((string)$this->getValue(), '/ ');
        if ($value === '' || $this->urlKeyGenerator->generate($value) !== $value || strlen($value) > 64) {
            throw new LocalizedException(
                __('The Gallery URL prefix must contain at most 64 lowercase letters, numbers and hyphens.')
            );
        }
        $this->setValue($value);

        return parent::beforeSave();
    }

    public function afterSave(): self
    {
        if ((string)$this->getScope() === 'stores' && (int)$this->getScopeId() > 0
            && $this->urlManager->isEnabled((int)$this->getScopeId())
        ) {
            $this->urlManager->syncStorePrefix((int)$this->getScopeId(), (string)$this->getValue());
        }
        return parent::afterSave();
    }
}
