<?php
/**
 * SMCstylus Gallery – Safe image upload: validation, re-encoding, responsive variants and atomic publication.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Image\AdapterFactory;
use Magento\MediaStorage\Model\File\UploaderFactory;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\MainCore\Model\Image\CachedResizer;
use SMCstylus\MainCore\Model\Image\MediaPathGuard;
use SMCstylus\MainCore\Model\Image\WebpConverter;

class ImageStorage
{
    public const MAX_BYTES = 10485760;
    private const SOURCE_DIR = 'smcstylus/gallery/original';
    private const CACHE_DIR = 'smcstylus/gallery/cache';
    private const STAGE_DIR = 'smcstylus/gallery';
    private const SIZES = [320, 640, 1280, 1920];
    private const TYPES = [
        IMAGETYPE_JPEG => ['ext' => 'jpg', 'mime' => 'image/jpeg'],
        IMAGETYPE_PNG => ['ext' => 'png', 'mime' => 'image/png'],
        IMAGETYPE_WEBP => ['ext' => 'webp', 'mime' => 'image/webp'],
    ];

    private WriteInterface $media;
    private WriteInterface $var;

    public function __construct(
        Filesystem $filesystem,
        private readonly UploaderFactory $uploaderFactory,
        private readonly AdapterFactory $imageFactory,
        private readonly MediaPathGuard $guard,
        private readonly CachedResizer $resizer,
        private readonly WebpConverter $webpConverter,
        private readonly LoggerManager $loggerManager
    ) {
        $this->media = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $this->var = $filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
    }

    /** @return array{path:string,width:int,height:int,bytes:int,variants:array<string,mixed>} */
    public function storeUploaded(string $fileId): array
    {
        $file = $_FILES[$fileId] ?? null;
        if (!is_array($file) || is_array($file['name'] ?? null) || is_array($file['tmp_name'] ?? null)) {
            throw new LocalizedException(__('Choose one image to upload.'));
        }
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new LocalizedException(__($this->uploadError($error)));
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        $name = (string)($file['name'] ?? '');
        $this->validate($tmp, $name);

        $this->var->create(self::STAGE_DIR);
        $uploader = $this->uploaderFactory->create(['fileId' => $fileId]);
        $uploader->setAllowedExtensions(['jpg', 'jpeg', 'png', 'webp']);
        if (!$uploader->checkMimeType(array_column(self::TYPES, 'mime'))) {
            throw new LocalizedException(__('Only JPG, PNG or WebP images can be uploaded.'));
        }
        $uploader->setAllowRenameFiles(true);
        $uploader->setFilesDispersion(false);
        $saved = $uploader->save($this->var->getAbsolutePath(self::STAGE_DIR));
        if (!$saved || empty($saved['file'])) {
            throw new LocalizedException(__('The uploaded image could not be staged.'));
        }
        $relative = self::STAGE_DIR . '/' . ltrim((string)$saved['file'], '/');
        $staged = $this->var->getAbsolutePath($relative);
        try {
            return $this->publish($staged, $name);
        } finally {
            $this->var->delete($relative);
        }
    }

    /** Used by the private migration runner; it applies the same validation and re-encoding as HTTP upload. */
    public function storeLocal(string $source, string $clientName): array
    {
        if (is_link($source)) {
            throw new LocalizedException(__('The source image cannot be a symbolic link.'));
        }
        $this->validate($source, $clientName);
        return $this->publish($source, $clientName);
    }

    /** @param array<string,mixed> $variants */
    public function delete(string $path, array $variants): void
    {
        $paths = [$path];
        array_walk_recursive($variants, static function ($value, $key) use (&$paths): void {
            if (in_array($key, ['path', 'webp'], true) && is_string($value)) {
                $paths[] = $value;
            }
        });
        foreach (array_unique($paths) as $owned) {
            if ($this->guard->isValidRelative($owned)) {
                try {
                    $this->media->delete($owned);
                } catch (\Throwable $e) {
                    $this->loggerManager->getForModule('SMCstylus_Gallery')->warning(
                        '[Image cleanup] An unreferenced Gallery file could not be removed',
                        ['path' => $owned, 'error' => $e->getMessage()]
                    );
                }
            }
        }
    }

    /** @return array{path:string,width:int,height:int,bytes:int,variants:array<string,mixed>} */
    private function publish(string $source, string $clientName): array
    {
        $info = $this->validate($source, $clientName);
        $type = self::TYPES[$info['type']];
        $name = bin2hex(random_bytes(16));
        $path = self::SOURCE_DIR . '/' . $name . '.' . $type['ext'];
        $this->media->create(self::SOURCE_DIR);
        $target = $this->media->getAbsolutePath($path);
        $tmp = dirname($target) . '/' . $name . '.tmp.' . bin2hex(random_bytes(4)) . '.' . $type['ext'];
        $variants = [];
        try {
            $image = $this->imageFactory->create();
            $image->open($source);
            $image->quality(90);
            $image->save($tmp);
            unset($image);
            $clean = $this->guard->inspect($tmp);
            $mime = is_file($tmp) ? (string)(new \finfo(FILEINFO_MIME_TYPE))->file($tmp) : '';
            if ($clean === null || $clean['type'] !== $info['type'] || $mime !== $type['mime']
                || $clean['width'] !== $info['width'] || $clean['height'] !== $info['height']
                || $clean['bytes'] > self::MAX_BYTES
            ) {
                throw new LocalizedException(__('The server could not safely re-encode this image.'));
            }
            if (!@rename($tmp, $target)) {
                throw new LocalizedException(__('The image could not be published atomically.'));
            }
            foreach (self::SIZES as $side) {
                if (max($clean['width'], $clean['height']) <= $side) {
                    continue;
                }
                $resized = $this->resizer->resize($path, $side, $side, self::CACHE_DIR);
                if ($resized === null) {
                    throw new LocalizedException(__('A required image variant could not be generated.'));
                }
                $variantPath = self::CACHE_DIR . '/' . $side . 'x' . $side . '/' . $path;
                $variants[(string)$side] = [
                    'path' => $variantPath,
                    'width' => (int)$resized['width'],
                    'height' => (int)$resized['height'],
                ];
            }
            if ($info['type'] !== IMAGETYPE_WEBP) {
                $originalWebp = $this->webp($path);
                if ($originalWebp !== null) {
                    $variants['original_webp'] = $originalWebp;
                }
                foreach ($variants as $key => $variant) {
                    if (ctype_digit((string)$key) && is_array($variant) && isset($variant['path'])) {
                        $webp = $this->webp((string)$variant['path']);
                        if ($webp !== null) {
                            $variants[$key]['webp'] = $webp['path'];
                            $variants[$key]['webp_bytes'] = $webp['bytes'];
                        }
                    }
                }
            }
            return [
                'path' => $path,
                'width' => $clean['width'],
                'height' => $clean['height'],
                'bytes' => $clean['bytes'],
                'variants' => $variants,
            ];
        } catch (\Throwable $e) {
            @unlink($tmp);
            $this->delete($path, $variants);
            throw $e;
        } finally {
            @unlink($tmp);
        }
    }

    /** @return array{path:string,bytes:int}|null */
    private function webp(string $path): ?array
    {
        $source = $this->media->getAbsolutePath($path);
        $targetPath = $path . '.webp';
        $result = $this->webpConverter->convert($source, $this->media->getAbsolutePath($targetPath), 85);
        return $result->status === 'done' ? ['path' => $targetPath, 'bytes' => $result->bytesOut] : null;
    }

    /** @return array{type:int,width:int,height:int,bytes:int} */
    private function validate(string $source, string $clientName): array
    {
        if ($source === '' || !is_file($source)) {
            throw new LocalizedException(__('The image upload is missing.'));
        }
        $bytes = @filesize($source);
        if ($bytes === false || $bytes < 1 || $bytes > self::MAX_BYTES) {
            throw new LocalizedException(__('The image must be at most %1 MB.', self::MAX_BYTES / 1048576));
        }
        $info = $this->guard->inspect($source);
        $type = $info === null ? null : (self::TYPES[$info['type']] ?? null);
        $mime = (string)(new \finfo(FILEINFO_MIME_TYPE))->file($source);
        $claimed = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
        $claimed = $claimed === 'jpeg' ? 'jpg' : $claimed;
        if ($info === null || $type === null || $type['mime'] !== $mime || $type['ext'] !== $claimed) {
            throw new LocalizedException(__(
                'Upload a real JPG, PNG or WebP file of at most %1 px on a side and %2 megapixels; its name must match its contents.',
                MediaPathGuard::MAX_SOURCE_SIDE,
                (int)(MediaPathGuard::MAX_SOURCE_PIXELS / 1000000)
            ));
        }
        $need = $info['width'] * $info['height'] * 5 + 16 * 1048576;
        $left = $this->memoryLeft();
        if ($left !== null && $need > $left) {
            throw new LocalizedException(__('This image is too large to process safely with the available memory.'));
        }
        return $info;
    }

    private function memoryLeft(): ?int
    {
        $raw = trim((string)ini_get('memory_limit'));
        if ($raw === '' || $raw === '-1') {
            return null;
        }
        $limit = (int)$raw;
        foreach (['g' => 3, 'm' => 2, 'k' => 1] as $suffix => $power) {
            if (strtolower(substr($raw, -1)) === $suffix) {
                $limit *= 1024 ** $power;
                break;
            }
        }
        return $limit <= 0 ? null : max(0, $limit - memory_get_usage(true));
    }

    private function uploadError(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The image is larger than the server upload limit.',
            UPLOAD_ERR_PARTIAL => 'The image upload was incomplete.',
            UPLOAD_ERR_NO_FILE => 'Choose an image to upload.',
            default => 'The image could not be uploaded.',
        };
    }
}
