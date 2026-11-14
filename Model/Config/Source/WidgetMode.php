<?php
/**
 * SMCstylus Gallery – Display modes of the CMS widget.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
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
