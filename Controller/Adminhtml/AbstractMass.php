<?php
/**
 * SMCstylus Gallery – Admin: mass actions of the Albums and Images grids.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpPostActionInterface;

/** Selected rows, or "select all" resolved through the grid's own filters and search minus the excluded rows. */
abstract class AbstractMass extends Action implements HttpPostActionInterface
{
    /** @return \SMCstylus\Gallery\Model\ResourceModel\Album\Grid\Collection|\SMCstylus\Gallery\Model\ResourceModel\Item\Grid\Collection */
    abstract protected function gridCollection();

    /** @return list<int> */
    protected function ids(): array
    {
        $request = $this->getRequest();
        $selected = $request->getParam('selected');
        if (is_array($selected)) {
            return array_values(array_unique(array_map('intval', $selected)));
        }
        $excluded = $request->getParam('excluded');
        if ($excluded !== 'false' && !is_array($excluded)) {
            return [];
        }
        $filters = $request->getParam('filters', []);
        $collection = $this->gridCollection()->applyFilters(is_array($filters) ? $filters : []);
        $search = trim((string)$request->getParam('search', ''));
        if ($search !== '') {
            $collection->searchText($search);
        }

        return array_values(array_diff(
            array_map('intval', $collection->getAllIds()),
            array_map('intval', is_array($excluded) ? $excluded : [])
        ));
    }

    protected function back()
    {
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
