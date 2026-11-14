<?php
/**
 * SMCstylus Gallery – Albums grid collection: display title, image count, cover and the grid filters.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Model\ResourceModel\Album\Grid;

use SMCstylus\Gallery\Model\ResourceModel\Album\Collection as AlbumCollection;

class Collection extends AlbumCollection
{
    protected function _initSelect()
    {
        parent::_initSelect();
        $store = $this->getTable('smcstylus_gallery_album_store');
        // the title shown for an album: a published translation first, then any translation
        $title = new \Zend_Db_Expr("(SELECT s.title FROM {$store} s WHERE s.album_id = main_table.album_id"
            . ' ORDER BY s.is_active DESC, s.store_id ASC LIMIT 1)');
        $count = new \Zend_Db_Expr('(SELECT COUNT(*) FROM ' . $this->getTable('smcstylus_gallery_album_item')
            . ' l WHERE l.album_id = main_table.album_id)');
        $this->getSelect()
            ->columns(['title' => $title, 'item_count' => $count])
            ->joinLeft(
                ['cover' => $this->getTable('smcstylus_gallery_item')],
                'cover.item_id = main_table.cover_item_id',
                ['cover_path' => 'image_path', 'cover_variants' => 'variants']
            );
        foreach (['album_id', 'is_active', 'position', 'created_at', 'updated_at'] as $field) {
            $this->addFilterToMap($field, 'main_table.' . $field);
        }
        $this->addFilterToMap('title', $title)->addFilterToMap('item_count', $count);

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
                'store_id' => $this->publishedIn((int)$value),
                default => null,
            };
        }

        return $this;
    }

    /** Albums published in this Store View. */
    public function publishedIn(int $storeId): self
    {
        $this->getSelect()->where(
            'EXISTS (SELECT 1 FROM ' . $this->getTable('smcstylus_gallery_album_store')
            . ' p WHERE p.album_id = main_table.album_id AND p.is_active = 1 AND p.store_id = ?)',
            $storeId
        );

        return $this;
    }

    /** Keyword search: the album ID or a title / URL key in any Store View. */
    public function searchText(string $text): self
    {
        $like = '%' . addcslashes(trim($text), '%_\\') . '%';
        $db = $this->getConnection();
        $this->getSelect()->where(
            $db->quoteInto('main_table.album_id = ?', ctype_digit(trim($text)) ? (int)$text : -1)
            . ' OR EXISTS (SELECT 1 FROM ' . $this->getTable('smcstylus_gallery_album_store')
            . ' t WHERE t.album_id = main_table.album_id AND '
            . $db->quoteInto('(t.title LIKE ? OR t.url_key LIKE ?)', $like) . ')'
        );

        return $this;
    }
}
