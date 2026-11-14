<?php
/**
 * SMCstylus Gallery – Storefront: media URLs and image variant choice shared by the gallery blocks.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Block;

use Magento\Framework\UrlInterface;
trait GalleryBase
{
    public function mediaUrl(string $path): string
    {
        return $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . ltrim($path, '/');
    }

    /** @param array<string,mixed> $row */
    public function imagePath(array $row, int $side): string
    {
        $variants = json_decode((string)($row['variants'] ?? $row['cover_variants'] ?? ''), true);
        if (is_array($variants)) {
            // The requested width or the next larger one; when none exists the original is not larger
            // than the requested width, so it is better than a smaller variant.
            foreach (array_filter([320, 640, 1280, 1920], static fn(int $width): bool => $width >= $side) as $wanted) {
                $path = $variants[(string)$wanted]['path'] ?? null;
                if (is_string($path) && $path !== '') {
                    return $path;
                }
            }
        }
        return (string)($row['image_path'] ?? $row['cover_path'] ?? '');
    }

    /** @param array<string,mixed> $row */
    public function webpPath(array $row, int $side): ?string
    {
        $variants = json_decode((string)($row['variants'] ?? $row['cover_variants'] ?? ''), true);
        if (!is_array($variants)) {
            return null;
        }
        $value = $variants[(string)$side]['webp'] ?? null;
        return is_string($value) && $value !== '' ? $value : null;
    }

    public function publicUrl(string $requestPath): string
    {
        return $this->storeManager->getStore()->getBaseUrl() . ltrim($requestPath, '/');
    }
}
