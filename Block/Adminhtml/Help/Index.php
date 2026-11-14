<?php
/**
 * SMCstylus Gallery – Admin: Help page content.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_Gallery';
    }

    public function getIconClass(): string
    {
        return 'ri-gallery-line';
    }

    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_gallery']);
    }

    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smcgallery/about/index');
    }

    public function getDocSections(): array
    {
        return [
            [
                'id' => 'albums',
                'title' => (string)__('1. Albums'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Albums lists every album with its cover, its images and its state in each Store View: green = published, yellow = translated but hidden, dashed = not translated. Filter by "Published in" to see what one store shows.')],
                    ['type' => 'p', 'text' => (string)__('An album is edited on one page: the global status and position, a block per Store View (published, title, URL key, description, meta title, meta description) and the images.')],
                    ['type' => 'note', 'text' => (string)__('An album shows in a Store View only when it is active, has a title there and "Published" is Yes. Leave a title empty to remove that translation and its address.')],
                    ['type' => 'p', 'text' => (string)__('Add images from the library with "Add to album", order them by their numbers and pick the cover. The cover may also be an image outside the album.')],
                ],
            ],
            [
                'id' => 'images',
                'title' => (string)__('2. Images'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Upload Images accepts up to 20 JPG, PNG or WebP files at once, dropped or chosen, and can put them straight into an album. Every file is checked, re-encoded and resized for phones, tablets and screens before it is published.')],
                    ['type' => 'p', 'text' => (string)__('Each image has default texts (title, alternative text, description) and can override any of them per Store View; "Use default" keeps the default.')],
                    ['type' => 'note', 'text' => (string)__('Optional video links accept HTTPS YouTube and Vimeo URLs only. The uploaded image remains the poster and no video iframe is created before interaction.')],
                    ['type' => 'warn', 'text' => (string)__('An image used in an album, also as a cover, cannot be deleted until it is removed from that album.')],
                ],
            ],
            [
                'id' => 'settings',
                'title' => (string)__('3. Settings'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Choose a Store View in the Scope switcher to turn the storefront on and set its address prefix, such as gallery, galerie or galleria. Changing a prefix redirects the old addresses.')],
                    ['type' => 'p', 'text' => (string)__('Gallery Page sets the title of the album list and the CMS blocks shown above and below it, for example a banner and a call to action.')],
                    ['type' => 'warn', 'text' => (string)__('New installations keep the storefront disabled until media and localized URLs have been verified.')],
                ],
            ],
            [
                'id' => 'frontend',
                'title' => (string)__('4. Storefront and CMS'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The prefix opens the album list; each album has its own address in every Store View, with breadcrumbs, canonical and hreflang links. Album pages use the SMCstylus Slider gallery when its Album Pages switch is on, and a plain grid otherwise.')],
                    ['type' => 'p', 'text' => (string)__('Insert an album with the SMCstylus Gallery Album CMS widget. Grid mode needs no JavaScript; carousel mode uses the shared Gallery Album Pages setting from SMCstylus Slider.')],
                ],
            ],
        ];
    }
}
