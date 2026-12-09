# Changelog

All notable changes to this project are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.1.1] - 2026-12-09

### Changed

- Author identity and contact details (name Mihai-Călin SIMION, smcstylus@gmail.com, www.smcstylus.com); single author.

## [1.1.0] - 2026-11-14

### Added
- Albums and Images grids with keyword search, filters, column choice, thumbnails and mass Enable, Disable and Delete.
- The Albums grid shows each album's state in every Store View (published, translated but hidden, not translated) and filters by "Published in".
- One album form for all Store Views, with the album images picked from the library, ordered by number, and the cover.
- Image form with default texts and a "Use default" switch per field and Store View, and the albums that use the image.
- Upload page for up to 20 images at once, optionally added straight to an album.
- Gallery Page settings per Store View: list title and CMS blocks above and below the albums.
- Breadcrumbs on the album list and album pages.

### Changed
- New storefront look: centred title, album description as wide as the gallery, album cards with a hover shadow and zoom.
- Album pages use the original image when no larger variant exists.
- A caption repeated as description is shown once.

### Fixed
- The album gallery did not start on album pages.
- The Settings page opened only at Store View scope.
- The page title was printed twice above an album.

## [1.0.0] - 2026-11-14

### Added
- First public release, under the MIT licence. Needs SMCstylus Main Core 1.30.3 or later and SMCstylus Slider 1.0.2 or later.
