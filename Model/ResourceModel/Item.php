<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Item extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('smcstylus_gallery_item', 'item_id');
    }
}
