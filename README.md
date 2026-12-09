<div align="center">

# Gallery

**Image and video albums for the Magento 2 storefront, with a title, address and texts in every Store View, a shared image library and an admin that shows where each album is published.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.6--p15%20tested-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.4-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)

[What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Features](#features) · [Configuration](#configuration)

<a href="media/readme/album-page.png"><img src="media/readme/album-page.png" alt="An album page: title, description, large image with a fullscreen button and thumbnails" width="900"></a>

<sub>An album page: title and description, the SMCstylus Slider gallery with its caption, and the thumbnail strip.</sub>

</div>

---

## What it does

| | |
| --- | --- |
| **Albums per Store View** | One album, its own title, address, description and SEO texts in each Store View. Publish it where you want, hide it elsewhere. |
| **Shared image library** | An image can be in several albums. Default texts, with a per-field override in each Store View. Optional YouTube or Vimeo video with the image as poster. |
| **Safe uploads** | Up to 20 JPG, PNG or WebP files at once. Every file is checked, re-encoded (embedded payloads are dropped) and resized for phones, tablets and screens, with WebP copies. |
| **Clear admin** | Magento grids with search, filters and mass actions. The Albums grid shows each album's state in every Store View at a glance. |
| **Storefront** | Album list and album pages with breadcrumbs, canonical and hreflang links, the SMCstylus Slider gallery, and a CMS widget. Works without JavaScript too. |
| **Fast pages** | Full-page cache and Varnish friendly: only the pages that show a changed album or image are cleaned. |

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or later (tested up to 2.4.6-p15)
- PHP 8.1 – 8.4 (tested on 8.1)
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.30.3 or later
- [SMCstylus_Slider](https://github.com/smcstylus/magento2-slider) 1.0.2 or later
- Magento's image adapter (GD2 by default) with JPEG, PNG and WebP support, for re-encoding the uploads

## Install

```bash
composer require smcstylus/module-gallery
bin/magento module:enable SMCstylus_Gallery
bin/magento setup:upgrade
bin/magento setup:di:compile   # production mode
bin/magento setup:static-content:deploy <your locales>   # production mode
bin/magento cache:flush
```

<details>
<summary>Without Composer</summary>

Copy the module to `app/code/SMCstylus/Gallery`, install Main Core and Slider the same way, then run the commands above from `module:enable`.

</details>

**First run**

1. **Stores → Configuration → SMCstylus → Gallery**: choose a Store View in the Scope switcher, set its **Gallery URL Prefix** (for example `gallery`, `galerie`, `galleria`) and turn **Enable Gallery Storefront** on. Repeat for every Store View that should show the gallery.
2. **Content → SMCstylus → Gallery → Images → Upload Images**: add your pictures.
3. **Albums → Add Album**: give it a title in the Store Views where it should appear, set **Published** to Yes, add images and pick the cover.

**Update**: `composer update smcstylus/module-gallery`, then `bin/magento setup:upgrade` and, in production mode, the compile and static deploy commands again.

## Features

### Albums

<a href="media/readme/albums-grid.png"><img src="media/readme/albums-grid.png" alt="Albums grid with cover, title, Store View chips, image count and status" width="900"></a>

<sub>Every album with its state in each Store View: green = published, yellow = translated but hidden, dashed = not translated.</sub>

- Search by title, URL key or ID; filter by **Published in** to see exactly what one Store View shows.
- Mass **Enable**, **Disable** and **Delete**; deleting an album keeps its images.

**The album form**

<a href="media/readme/album-form.png"><img src="media/readme/album-form.png" alt="Album form: status, position, one block per Store View and the album images" width="900"></a>

<sub>Status and position, one block per Store View, and the album images with their order and the cover.</sub>

- An album shows in a Store View when it is active, has a title there and **Published** is Yes.
- The URL key is made from the title once; later title changes keep the address. Changing the key keeps the old address as a 301 redirect.
- Leave a Store View's title empty to remove that translation and its address.
- Images come from the library (**Add to album**, with a search by title or ID); the numbers set the order. The cover may also be an image outside the album.
- Two people editing the same album: the second save is refused instead of overwriting the first.

### Images

<a href="media/readme/images-grid.png"><img src="media/readme/images-grid.png" alt="Images grid with preview, title, type, dimensions, size and album count" width="900"></a>

<sub>The image library: preview, type, dimensions, size and the number of albums that use each image.</sub>

<a href="media/readme/upload.png"><img src="media/readme/upload.png" alt="Upload page with a drop zone, status and an album to add the images to" width="900"></a>

<sub>Upload up to 20 images at once, by choosing or dropping them, straight into an album if you like.</sub>

<a href="media/readme/image-form.png"><img src="media/readme/image-form.png" alt="Image form with preview, file facts, albums and texts per Store View" width="900"></a>

<sub>An image: preview, file facts, the albums that use it, default texts and per-Store-View overrides.</sub>

- Limits: 10 MB, 6000 px per side, 36 megapixels per file. The file name must match its real type.
- Variants of 320, 640, 1280 and 1920 px (never larger than the original) and WebP copies are made at upload.
- An image used in an album, also as a cover, cannot be deleted until it is removed from that album.

### Storefront

<a href="media/readme/album-list.png"><img src="media/readme/album-list.png" alt="Album list cards with cover and title; one card with its hover shadow" width="900"></a>

<sub>The album list: four cards per row on desktop, with a hover shadow, a light zoom on the cover and the title underlined.</sub>

- `/<prefix>` opens the album list, `/<prefix>/<url-key>` an album; both have breadcrumbs, a canonical link and hreflang links to the same album in the other Store Views.
- Album pages use the SMCstylus Slider gallery when Slider's **Album Pages** switch is on, and a plain image grid otherwise.
- **CMS widget** "SMCstylus Gallery Album": one album as a grid (no JavaScript) or as a Slider gallery, with a maximum number of images.

## Configuration

**Stores → Configuration → SMCstylus → Gallery**

| Setting | Scope | Default | What it does |
| --- | --- | --- | --- |
| Enable Gallery Storefront | Store View | No | Turns the album list and album pages on in that Store View. |
| Gallery URL Prefix | Store View | from the locale | First part of every gallery address, such as `gallery`. Changing it redirects the old addresses. |
| Page Title | any | "Gallery", translated | Heading of the album list. |
| CMS Block Above the Albums | any | empty | Identifier of a CMS block shown full width above the list (for example a banner). The list title then becomes a second-level heading. |
| CMS Block Below the Albums | any | empty | Identifier of a CMS block shown under the list. |

## Uninstall

```bash
bin/magento module:disable SMCstylus_Gallery
composer remove smcstylus/module-gallery
bin/magento setup:upgrade
```

Left behind: the tables `smcstylus_gallery_*`, the URL rewrites of type `smc_gallery_*`, the settings under `smc_gallery/*` and the images in `pub/media/smcstylus/gallery/`. Delete them by hand if you do not need them.

## Where things are

- **Content → SMCstylus → Gallery** — Albums, Images, Settings, Help, About (also under **SMCstylus Tools**)
- **Stores → Configuration → SMCstylus → Gallery**
- Images: `pub/media/smcstylus/gallery/` (originals and generated variants)
- Log: `var/log/smcstylus_gallery.log`

## Links

- Repository: <https://github.com/smcstylus/magento2-gallery>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-gallery/issues>
- Packagist: <https://packagist.org/packages/smcstylus/module-gallery>

## License

MIT. See [LICENSE](LICENSE).

© Mihai-Călin SIMION · smcstylus@gmail.com · [www.smcstylus.com](https://www.smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
