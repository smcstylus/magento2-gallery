<?php
/**
 * SMCstylus Gallery – Admin: save an album with all its Store View texts and images.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Controller\Adminhtml\Album;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Gallery\Model\AlbumRepository;
use SMCstylus\MainCore\Logger\LoggerManager;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::albums';

    public function __construct(
        Context $context,
        private readonly AlbumRepository $albums,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly LoggerManager $loggerManager
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $request = $this->getRequest();
        $data = [
            'album_id' => (string)$request->getParam('album_id', '0'),
            'is_active' => $request->getParam('is_active', '0'),
            'position' => (string)$request->getParam('position', '0'),
            'cover_item_id' => (string)$request->getParam('cover_item_id', '0'),
            'item_ids' => $this->orderedIds($request->getParam('positions', [])),
            'stores' => $request->getParam('stores', []),
        ];
        try {
            $albumId = $this->albums->save($data, (string)$request->getParam('version', '') ?: null);
            $this->dataPersistor->clear('smc_gallery_album');
            $this->messageManager->addSuccessMessage(__('The album has been saved.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/edit', ['album_id' => $albumId]);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage(__('The album was not saved. %1', $e->getMessage()));
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_Gallery')->error(
                '[Album save] The album could not be saved',
                ['album' => (int)$data['album_id'], 'error' => $e->getMessage()]
            );
            $this->messageManager->addErrorMessage(__('An unexpected error stopped the save; nothing was changed.'));
        }
        // keep what was typed; the version stays the one the form was opened with
        $stores = is_array($data['stores']) ? $data['stores'] : [];
        $this->dataPersistor->set('smc_gallery_album', [
            'album_id' => (int)$data['album_id'],
            'is_active' => (int)(bool)$data['is_active'],
            'position' => (int)$data['position'],
            'cover_item_id' => (int)$data['cover_item_id'],
            'item_ids' => $data['item_ids'],
            'stores' => array_map(static fn($values) => is_array($values) ? $values : [], $stores),
        ]);
        return $this->resultRedirectFactory->create()->setPath(
            '*/*/edit',
            (int)$data['album_id'] ? ['album_id' => (int)$data['album_id']] : []
        );
    }

    /** Image IDs from the posted "positions" (image ID => number), ordered by number then by form order. */
    private function orderedIds(mixed $positions): array
    {
        if (!is_array($positions)) {
            return [];
        }
        $rank = 0;
        $rows = [];
        foreach ($positions as $id => $position) {
            $rows[] = [(int)$position, $rank++, (string)$id];
        }
        sort($rows);

        return array_column($rows, 2);
    }
}
