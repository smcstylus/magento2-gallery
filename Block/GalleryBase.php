<?php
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
            foreach ([$side, 1920, 1280, 640, 320] as $wanted) {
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
