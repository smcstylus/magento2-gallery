<?php
/**
 * SMCstylus Gallery – Images grid collection: default texts, album count and the grid filters.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Model\ResourceModel\Item\Grid;

use SMCstylus\Gallery\Model\ResourceModel\Item\Collection as ItemCollection;

class Collection extends ItemCollection
{
    protected function _initSelect()
    {
        parent::_initSelect();
        // albums that show the image or use it as their cover
        $albums = new \Zend_Db_Expr('(SELECT COUNT(DISTINCT u.album_id) FROM ('
            . 'SELECT album_id, item_id FROM ' . $this->getTable('smcstylus_gallery_album_item')
            . ' UNION ALL SELECT album_id, cover_item_id FROM ' . $this->getTable('smcstylus_gallery_album')
            . ') u WHERE u.item_id = main_table.item_id)');
        // the default title, else the first Store View title (migrated images often have no default texts)
        $title = new \Zend_Db_Expr('(SELECT t.title FROM ' . $this->getTable('smcstylus_gallery_item_store')
            . ' t WHERE t.item_id = main_table.item_id AND t.title IS NOT NULL ORDER BY t.store_id ASC LIMIT 1)');
        $this->getSelect()->columns(['title' => $title, 'album_count' => $albums]);
        foreach (['item_id', 'type', 'is_active', 'width', 'height', 'file_size', 'created_at', 'updated_at'] as $field) {
            $this->addFilterToMap($field, 'main_table.' . $field);
        }
        $this->addFilterToMap('title', $title)->addFilterToMap('album_count', $albums);

        return $this;
    }

    /** Grid filters as the listing sends them: field => value; text values may already carry % wildcards. */
    public function applyFilters(array $filters): self
    {
        foreach ($filters as $field => $value) {
            if ($value === '' || $value === null || is_array($value)) {
                continue;
            }
            $value = (string)$value;
            match ($field) {
                'title' => $this->addFieldToFilter('title', ['like' => str_contains($value, '%') ? $value : '%' . $value . '%']),
                'is_active' => $this->addFieldToFilter('is_active', (int)$value),
                'type' => $this->addFieldToFilter('type', $value),
                'used' => $this->getSelect()->where($value === '1'
                    ? (string)$this->_getMappedField('album_count') . ' > 0'
                    : (string)$this->_getMappedField('album_count') . ' = 0'),
                default => null,
            };
        }

        return $this;
    }

    /** Keyword search: the image ID or a title / alt text in any Store View. */
    public function searchText(string $text): self
    {
        $like = '%' . addcslashes(trim($text), '%_\\') . '%';
        $db = $this->getConnection();
        $this->getSelect()->where(
            $db->quoteInto('main_table.item_id = ?', ctype_digit(trim($text)) ? (int)$text : -1)
            . ' OR EXISTS (SELECT 1 FROM ' . $this->getTable('smcstylus_gallery_item_store')
            . ' t WHERE t.item_id = main_table.item_id AND '
            . $db->quoteInto('(t.title LIKE ? OR t.alt_text LIKE ?)', $like) . ')'
        );

        return $this;
    }
}
