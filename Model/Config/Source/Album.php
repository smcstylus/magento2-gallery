<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Model\Config\Source;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Data\OptionSourceInterface;

class Album implements OptionSourceInterface
{
    public function __construct(private readonly ResourceConnection $resource) {}

    public function toOptionArray(): array
    {
        $db = $this->resource->getConnection();
        $rows = $db->fetchAll($db->select()->from(
            $this->resource->getTableName('smcstylus_gallery_album_store'),
            ['album_id', 'title' => new \Zend_Db_Expr('MIN(title)')]
        )->group('album_id')->order('title ASC'));
        return array_map(static fn(array $row): array => [
            'value' => (int)$row['album_id'],
            'label' => '#' . $row['album_id'] . ' ' . $row['title'],
        ], $rows);
    }
}
