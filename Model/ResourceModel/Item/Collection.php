<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Model\ResourceModel\Item;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use SMCstylus\Gallery\Model\Item;
use SMCstylus\Gallery\Model\ResourceModel\Item as ItemResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(Item::class, ItemResource::class);
    }
}
