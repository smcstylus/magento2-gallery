<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Model\ResourceModel\Album;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use SMCstylus\Gallery\Model\Album;
use SMCstylus\Gallery\Model\ResourceModel\Album as AlbumResource;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(Album::class, AlbumResource::class);
    }
}
