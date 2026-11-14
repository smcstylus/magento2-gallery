<?php
declare(strict_types=1);

namespace SMCstylus\Gallery\Model;

use Magento\Framework\App\CacheInterface;
use SMCstylus\MainCore\Logger\LoggerManager;

class CacheInvalidator
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly LoggerManager $loggerManager
    ) {
    }

    /** @param list<string> $tags */
    public function clean(array $tags): void
    {
        try {
            $this->cache->clean(array_values(array_unique($tags)));
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_Gallery')->error(
                '[Cache] Gallery cache tags could not be invalidated',
                ['tags' => $tags, 'error' => $e->getMessage()]
            );
        }
    }
}
