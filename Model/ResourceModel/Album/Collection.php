<?php
/**
 * SMCstylus Gallery – Album collection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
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
