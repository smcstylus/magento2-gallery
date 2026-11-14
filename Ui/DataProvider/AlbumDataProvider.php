<?php
/**
 * SMCstylus Gallery – Albums grid data: cover thumbnail and the publication state in every Store View.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Ui\DataProvider;

use Magento\Framework\Api\Filter;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;
use SMCstylus\Gallery\Model\ResourceModel\Album\Grid\CollectionFactory;
use SMCstylus\Gallery\Model\StoreList;

class AlbumDataProvider extends AbstractDataProvider
{
    private const BLANK = 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==';

    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $url,
        private readonly Escaper $escaper,
        private readonly StoreList $storeList,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
        $this->collection = $collectionFactory->create();
    }

    public function addFilter(Filter $filter)
    {
        $filter->getField() === 'fulltext'
            ? $this->collection->searchText((string)$filter->getValue())
            : $this->collection->applyFilters([$filter->getField() => $filter->getValue()]);
    }

    public function getData()
    {
        $data = $this->collection->toArray();
        $states = $this->storeStates(array_map(static fn(array $row): int => (int)$row['album_id'], $data['items']));
        $media = $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
        foreach ($data['items'] as &$row) {
            $id = (int)$row['album_id'];
            $row['title'] = (string)($row['title'] ?? '') !== '' ? $row['title'] : (string)__('Not translated');
            $row['stores'] = $this->storesHtml($states[$id] ?? []);
            $variants = json_decode((string)($row['cover_variants'] ?? ''), true);
            $thumb = $variants['320']['path'] ?? $row['cover_path'] ?? null;
            // no cover: a transparent pixel instead of a broken image
            $row['cover_src'] = $thumb ? $media . ltrim((string)$thumb, '/') : self::BLANK;
            $row['cover_orig_src'] = $row['cover_path'] ? $media . ltrim((string)$row['cover_path'], '/') : self::BLANK;
            $row['cover_alt'] = $thumb ? $row['title'] : '';
            $row['cover_link'] = $this->url->getUrl('smcgallery/album/edit', ['album_id' => $id]);
        }

        return $data;
    }

    /** @return array<int, array<int, array{title:string, active:bool}>> album ID => store ID => state */
    private function storeStates(array $albumIds): array
    {
        if (!$albumIds) {
            return [];
        }
        $db = $this->collection->getConnection();
        $states = [];
        foreach ($db->fetchAll($db->select()
            ->from($this->collection->getTable('smcstylus_gallery_album_store'), ['album_id', 'store_id', 'title', 'is_active'])
            ->where('album_id IN (?)', $albumIds)) as $row) {
            $states[(int)$row['album_id']][(int)$row['store_id']] = [
                'title' => (string)$row['title'],
                'active' => (bool)$row['is_active'],
            ];
        }

        return $states;
    }

    /** One chip per Store View: published, translated but hidden, or not translated. */
    private function storesHtml(array $states): string
    {
        $html = '';
        foreach ($this->storeList->ordered() as $store) {
            $storeId = (int)$store->getId();
            $state = $states[$storeId] ?? null;
            [$class, $label] = match (true) {
                $state === null => ['none', __('Not translated')],
                $state['active'] => ['on', __('Published')],
                default => ['off', __('Not published')],
            };
            $tip = $store->getWebsite()->getName() . ' / ' . $store->getName() . ': ' . $label
                . ($state ? ' – ' . $state['title'] : '');
            $html .= '<span class="smcgallery-chip smcgallery-chip--' . $class . '" title="'
                . $this->escaper->escapeHtmlAttr($tip) . '">' . $this->escaper->escapeHtml($store->getName()) . '</span>';
        }

        return '<span class="smcgallery-chips">' . $html . '</span>';
    }
}
