<?php
/**
 * SMCstylus Gallery – Images grid data: thumbnail, size and dimensions.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Ui\DataProvider;

use Magento\Framework\Api\Filter;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;
use SMCstylus\Gallery\Model\ResourceModel\Item\Grid\CollectionFactory;

class ImageDataProvider extends AbstractDataProvider
{
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly UrlInterface $url,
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
        $media = $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
        foreach ($data['items'] as &$row) {
            $variants = json_decode((string)($row['variants'] ?? ''), true);
            $thumb = $variants['320']['path'] ?? $row['image_path'];
            $row['title'] = (string)($row['title'] ?? '') !== '' ? $row['title'] : (string)__('No title');
            $row['preview_src'] = $media . ltrim((string)$thumb, '/');
            $row['preview_orig_src'] = $media . ltrim((string)$row['image_path'], '/');
            $row['preview_alt'] = $row['title'];
            $row['preview_link'] = $this->url->getUrl('smcgallery/image/edit', ['item_id' => (int)$row['item_id']]);
            $row['dimensions'] = (int)$row['width'] . ' × ' . (int)$row['height'];
            $row['size'] = round((int)$row['file_size'] / 1024) . ' KB';
            unset($row['variants']);
        }

        return $data;
    }
}
