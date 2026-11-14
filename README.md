# SMCstylus Gallery for Magento 2

Localized image and video albums for Magento 2, with secure uploads, Store View
URLs, CMS widgets and cache-friendly storefront rendering.

## Features

- Albums, shared images and optional HTTPS YouTube/Vimeo videos.
- Localized album titles, URL keys, image text and gallery prefix per Store View.
- Responsive variants generated during upload, with optional WebP output.
- Magento URL rewrites, one-hop history redirects, canonical and hreflang links.
- No-JavaScript storefront grid and automatic SMCstylus Slider rendering when enabled.
- Targeted cache invalidation compatible with Magento FPC and Varnish.
- Admin pages for Albums, Images, Settings, Help and About, plus a CMS widget.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or later
- PHP 8.1 or later
- SMCstylus Main Core 1.30.3 or later
- SMCstylus Slider 1.0.2 or later

## Install

```bash
composer require smcstylus/module-gallery
bin/magento module:enable SMCstylus_Gallery
bin/magento setup:upgrade
bin/magento setup:static-content:deploy
bin/magento cache:flush
```

Without Composer, copy the module to `app/code/SMCstylus/Gallery`, install Main Core
and Slider, then run the Magento commands above.

Configure the module under **Stores → Configuration → SMCstylus → Gallery**. Manage
content under **Content → SMCstylus → Gallery → Albums / Images**. Each Store View can
use its own public prefix, such as `gallery`, `galerie` or `galleria`.

## Links

- Repository: <https://github.com/smcstylus/magento2-gallery>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-gallery/issues>
- SMCstylus: <https://www.smcstylus.com/>

## License

MIT. See [LICENSE](LICENSE).

© Mihai Calin Simion · [simion.mihai.calin@gmail.com](mailto:simion.mihai.calin@gmail.com) · [smcstylus.com](https://smcstylus.com)
