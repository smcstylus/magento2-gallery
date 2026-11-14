<?php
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
                'id' => 'stores',
                'title' => (string)__('1. Store Views and URLs'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Choose the Store View before editing an album. Title, URL key, description and SEO fields belong only to that Store View.')],
                    ['type' => 'note', 'text' => (string)__('Set `Gallery URL Prefix` separately for every Store View in Settings. Examples: `galerie`, `galleria`, `gallery`.')],
                    ['type' => 'p', 'text' => (string)__('An album is public only when it is globally active and published in the current Store View. Changing a title does not change its existing URL key.')],
                ],
            ],
            [
                'id' => 'albums',
                'title' => (string)__('2. Albums'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Use Albums to create the global album and its explicit Store View translation. Images come from the shared library; the cover may be a separate shared image.')],
                    ['type' => 'warn', 'text' => (string)__('New installations keep the storefront disabled until media and localized URLs have been verified.')],
                ],
            ],
            [
                'id' => 'images',
                'title' => (string)__('3. Images'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The Images page uploads JPG, PNG or WebP files, removes embedded payloads by re-encoding and pregenerates responsive variants. Titles, alt text and descriptions are localized per Store View.')],
                    ['type' => 'note', 'text' => (string)__('Optional video links accept HTTPS YouTube and Vimeo URLs only. The uploaded image remains the poster and no video iframe is created before interaction.')],
                ],
            ],
            [
                'id' => 'frontend',
                'title' => (string)__('4. Storefront and CMS'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The public prefix opens the album index; each active album has its own localized URL. Old owned paths redirect once after a slug or prefix change.')],
                    ['type' => 'p', 'text' => (string)__('Insert an album with the SMCstylus Gallery Album CMS widget. Grid mode needs no JavaScript; carousel mode uses the shared Gallery Album Pages setting from SMCstylus Slider.')],
                ],
            ],
        ];
    }
}
