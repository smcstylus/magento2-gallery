<?php
/**
 * SMCstylus Gallery – Edit and Delete links of the Albums and Images grids.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Ui\Component\Listing\Column;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/** Configured per grid in the listing XML: `route` (smcgallery/album), `id_field`, `delete_resource`, `delete_message`. */
class Actions extends Column
{
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly UrlInterface $urlBuilder,
        private readonly AuthorizationInterface $authorization,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource)
    {
        $route = (string)$this->getData('route');
        $idField = (string)$this->getData('id_field');
        $canDelete = $this->authorization->isAllowed((string)$this->getData('delete_resource'));
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }
        foreach ($dataSource['data']['items'] as &$item) {
            $id = (int)$item[$idField];
            $actions = ['edit' => [
                'href' => $this->urlBuilder->getUrl($route . '/edit', [$idField => $id]),
                'label' => __('Edit'),
            ]];
            if ($canDelete) {
                $actions['delete'] = [
                    'href' => $this->urlBuilder->getUrl($route . '/delete', [$idField => $id]),
                    'label' => __('Delete'),
                    'post' => true,
                    'confirm' => [
                        'title' => __('Delete "%1"', $item['title'] ?? '#' . $id),
                        'message' => (string)$this->getData('delete_message'),
                    ],
                ];
            }
            $item[$this->getData('name')] = $actions;
        }

        return $dataSource;
    }
}
