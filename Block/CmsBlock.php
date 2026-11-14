<?php
/**
 * SMCstylus Gallery – CMS block chosen in the Gallery Page settings.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Block;

use Magento\Cms\Block\Block;

/** Renders the CMS block whose identifier is stored at the "config_path" layout argument; nothing when empty. */
class CmsBlock extends Block
{
    public function getBlockId()
    {
        return trim((string)$this->_scopeConfig->getValue(
            (string)$this->getData('config_path'),
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        ));
    }
}
