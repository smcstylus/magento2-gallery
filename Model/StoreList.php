<?php
/**
 * SMCstylus Gallery – Store Views in the order the admin shows them: by website, then by sort order.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Model;

use Magento\Store\Model\StoreManagerInterface;

class StoreList
{
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    /** @return list<\Magento\Store\Api\Data\StoreInterface> */
    public function ordered(): array
    {
        $stores = array_values($this->storeManager->getStores(false));
        usort($stores, static fn($a, $b): int => [
            (int)$a->getWebsite()->getSortOrder(), (int)$a->getWebsiteId(), (int)$a->getSortOrder(), (int)$a->getId(),
        ] <=> [
            (int)$b->getWebsite()->getSortOrder(), (int)$b->getWebsiteId(), (int)$b->getSortOrder(), (int)$b->getId(),
        ]);

        return $stores;
    }

    /** @return array<int, string> store ID => "Website / Store View" */
    public function labels(): array
    {
        $labels = [];
        foreach ($this->ordered() as $store) {
            $labels[(int)$store->getId()] = $store->getWebsite()->getName() . ' / ' . $store->getName();
        }

        return $labels;
    }
}
