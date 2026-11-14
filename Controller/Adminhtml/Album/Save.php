<?php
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
        $store = $request->getParam('store');
        $storeId = is_int($store) || (is_string($store) && ctype_digit($store)) ? (int)$store : 0;
        $data = [];
        foreach (['album_id', 'is_active', 'position', 'cover_item_id', 'store_is_active', 'title', 'url_key', 'description', 'meta_title', 'meta_description'] as $key) {
            $data[$key] = $request->getParam($key);
        }
        $data['item_ids'] = $request->getParam('item_ids', []);
        try {
            $version = $request->getParam('version');
            $data['version'] = is_string($version) ? $version : '';
            $albumId = $this->albums->save($data, $storeId, $data['version']);
            $this->dataPersistor->clear('smc_gallery_album');
            $this->messageManager->addSuccessMessage(__('The album has been saved for the selected Store View.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/edit', ['album_id' => $albumId, 'store' => $storeId]);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage(__('The album was not saved. %1', $e->getMessage()));
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_Gallery')->error(
                '[Album save] The album could not be saved',
                ['album' => (int)($data['album_id'] ?? 0), 'error' => $e->getMessage()]
            );
            $this->messageManager->addErrorMessage(__('An unexpected error stopped the save; nothing was changed.'));
        }
        $this->dataPersistor->set('smc_gallery_album', $data + ['store' => $storeId]);
        return $this->resultRedirectFactory->create()->setPath('*/*/edit', [
            'album_id' => (int)($data['album_id'] ?? 0) ?: null,
            'store' => $storeId,
        ]);
    }
}
