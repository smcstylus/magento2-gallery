<?php
/**
 * SMCstylus Gallery – Admin: album form page.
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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Gallery\Model\AlbumRepository;

class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_Gallery::albums';

    public function __construct(
        Context $context,
        private readonly PageFactory $pageFactory,
        private readonly AlbumRepository $albums
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $id = max(0, (int)$this->getRequest()->getParam('album_id'));
        $title = __('New Album');
        if ($id) {
            try {
                $album = $this->albums->load($id);
            } catch (NoSuchEntityException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
                return $this->resultRedirectFactory->create()->setPath('*/*/index');
            }
            $names = array_filter(array_column($album['stores'], 'title'));
            $title = __('Edit Album "%1"', reset($names) ?: '#' . $id);
        }
        $page = $this->pageFactory->create();
        $page->setActiveMenu('SMCstylus_Gallery::albums');
        $page->getConfig()->getTitle()->prepend($title);
        return $page;
    }
}
