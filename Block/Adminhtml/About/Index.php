<?php
/**
 * SMCstylus Gallery – Admin: About page content.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Block\Adminhtml\About;

use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;

class Index extends AbstractAbout
{
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_Gallery';
    }

    public function getIconClass(): string
    {
        return 'ri-gallery-line';
    }

    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smcgallery/help/index');
    }

    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_gallery']);
    }

    public function getCapabilityGroups(): array
    {
        return [[
            'label' => (string)__('What it does'),
            'items' => [
                ['icon' => 'ri-global-line', 'title' => (string)__('Localized gallery URLs'), 'text' => (string)__('Each Store View has its own prefix, album title and URL key.')],
                ['icon' => 'ri-image-line', 'title' => (string)__('Shared media library'), 'text' => (string)__('Images can belong to more than one album while texts remain localizable.')],
                ['icon' => 'ri-shield-check-line', 'title' => (string)__('Safe administration'), 'text' => (string)__('Magento ACL, form keys and atomic saves protect album changes.')],
            ],
        ]];
    }
}
