<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Model;

use Magento\Framework\Model\AbstractModel;

class Item extends AbstractModel
{
    protected function _construct(): void
    {
        $this->_init(ResourceModel\Item::class);
    }
}
