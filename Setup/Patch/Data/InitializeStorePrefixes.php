<?php
/**
 * SMCstylus Gallery – Initial URL prefix of each Store View, from its locale.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Setup\Patch\Data;

use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

class InitializeStorePrefixes implements DataPatchInterface
{
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly StoreManagerInterface $storeManager,
        private readonly WriterInterface $configWriter
    ) {
    }

    public function apply(): self
    {
        $this->moduleDataSetup->getConnection()->startSetup();
        try {
            foreach ($this->storeManager->getStores(false) as $store) {
                $locale = strtolower((string)$store->getConfig('general/locale/code'));
                $prefix = match (substr($locale, 0, 2)) {
                    'ro', 'fr', 'de' => 'galerie',
                    'it' => 'galleria',
                    default => 'gallery',
                };
                $this->configWriter->save('smc_gallery/general/url_prefix', $prefix, ScopeInterface::SCOPE_STORES, (int)$store->getId());
            }
        } finally {
            $this->moduleDataSetup->getConnection()->endSetup();
        }
        return $this;
    }

    public static function getDependencies(): array { return []; }
    public function getAliases(): array { return []; }
}
