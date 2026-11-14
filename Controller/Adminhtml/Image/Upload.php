<?php
/**
 * SMCstylus Gallery – Admin: upload one or more images, optionally straight into an album.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Image;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Gallery\Model\AlbumRepository;
use SMCstylus\Gallery\Model\ImageStorage;
use SMCstylus\Gallery\Model\ItemRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

class Upload extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::image_upload';
    private const MAX_FILES = 20;

    public function __construct(
        Context $context,
        private readonly ImageStorage $storage,
        private readonly ItemRepository $items,
        private readonly AlbumRepository $albums,
        private readonly LoggerManager $loggerManager
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $files = $this->splitFiles('images');
        if (!$files) {
            $this->messageManager->addErrorMessage(__('Choose at least one image.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/new');
        }
        if (count($files) > self::MAX_FILES) {
            $this->messageManager->addErrorMessage(__('Upload at most %1 images at a time.', self::MAX_FILES));
            return $this->resultRedirectFactory->create()->setPath('*/*/new');
        }
        $active = $this->getRequest()->getParam('is_active', '0');
        $created = [];
        foreach ($files as $fileId => $name) {
            $file = null;
            try {
                $file = $this->storage->storeUploaded($fileId);
                $created[] = $this->items->create($file, ['is_active' => $active]);
            } catch (\Throwable $e) {
                if ($file !== null) {
                    $this->storage->delete($file['path'], $file['variants']);
                }
                if (!$e instanceof LocalizedException) {
                    $this->loggerManager->getForModule('SMCstylus_Gallery')->error(
                        '[Image upload] The image could not be stored',
                        ['error' => $e->getMessage()]
                    );
                }
                $this->messageManager->addErrorMessage(__('%1 was not added: %2', $name, $e instanceof LocalizedException
                    ? $e->getMessage() : __('an unexpected error stopped the upload.')));
            }
        }
        if (!$created) {
            return $this->resultRedirectFactory->create()->setPath('*/*/new');
        }
        $this->messageManager->addSuccessMessage(__('%1 image(s) uploaded. Add their titles and alternative texts.', count($created)));
        $albumId = max(0, (int)$this->getRequest()->getParam('album_id'));
        if ($albumId) {
            try {
                $album = $this->albums->load($albumId);
                $this->albums->save([
                    'album_id' => $albumId,
                    'is_active' => $album['is_active'],
                    'position' => (string)$album['position'],
                    'cover_item_id' => (string)($album['cover_item_id'] ?: $created[0]),
                    'item_ids' => array_merge($album['item_ids'], $created),
                ], $this->albums->version($album));
                $this->messageManager->addSuccessMessage(__('The images were added to the album.'));
                return $this->resultRedirectFactory->create()->setPath('*/album/edit', ['album_id' => $albumId]);
            } catch (LocalizedException $e) {
                $this->messageManager->addErrorMessage(__('The images were not added to the album. %1', $e->getMessage()));
            }
        }
        return count($created) === 1
            ? $this->resultRedirectFactory->create()->setPath('*/*/edit', ['item_id' => $created[0]])
            : $this->resultRedirectFactory->create()->setPath('*/*/index');
    }

    /**
     * Turn the multiple-file field into one $_FILES entry per file, the shape ImageStorage and
     * Magento's uploader expect.
     *
     * @return array<string, string> upload field ID => original file name
     */
    private function splitFiles(string $field): array
    {
        $upload = $_FILES[$field] ?? null;
        if (!is_array($upload) || !is_array($upload['name'] ?? null)) {
            return [];
        }
        $files = [];
        foreach ($upload['name'] as $index => $name) {
            if ((int)($upload['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $fileId = 'smcgallery_upload_' . (int)$index;
            $_FILES[$fileId] = [
                'name' => (string)$name,
                'type' => (string)($upload['type'][$index] ?? ''),
                'tmp_name' => (string)($upload['tmp_name'][$index] ?? ''),
                'error' => (int)($upload['error'][$index] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int)($upload['size'][$index] ?? 0),
            ];
            $files[$fileId] = (string)$name;
        }

        return $files;
    }
}
