<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class WidgetMode implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'grid', 'label' => __('Grid')],
            ['value' => 'carousel', 'label' => __('Slider Gallery')],
        ];
    }
}
