<?php
/**
 * SMCstylus Gallery – Validation of HTTPS YouTube and Vimeo links.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-gallery
 */
declare(strict_types=1);

namespace SMCstylus\Gallery\Model;

use Magento\Framework\Exception\LocalizedException;

class VideoUrlValidator
{
    public function validate(mixed $value): ?string
    {
        if (!is_string($value) && !is_numeric($value) && $value !== null) {
            throw new LocalizedException(__('Use a valid HTTPS YouTube or Vimeo video URL.'));
        }
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        $parts = parse_url($value);
        if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || empty($parts['host'])
            || (isset($parts['port']) && (int)$parts['port'] !== 443)
        ) {
            throw new LocalizedException(__('Use a valid HTTPS YouTube or Vimeo video URL.'));
        }
        $host = strtolower((string)$parts['host']);
        $host = str_starts_with($host, 'www.') ? substr($host, 4) : $host;
        $path = trim((string)($parts['path'] ?? ''), '/');
        if ($host === 'youtu.be') {
            $id = explode('/', $path)[0] ?? '';
        } elseif (in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com'], true)) {
            parse_str((string)($parts['query'] ?? ''), $query);
            $segments = explode('/', $path);
            $id = (string)($query['v'] ?? (in_array($segments[0] ?? '', ['embed', 'shorts'], true) ? ($segments[1] ?? '') : ''));
        } else {
            $id = '';
        }
        if (preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) === 1) {
            return 'https://www.youtube.com/watch?v=' . $id;
        }
        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)) {
            $segments = array_values(array_filter(explode('/', $path), 'strlen'));
            $vimeoId = end($segments);
            if (is_string($vimeoId) && preg_match('/^[0-9]{5,12}$/D', $vimeoId) === 1) {
                return 'https://vimeo.com/' . $vimeoId;
            }
        }
        throw new LocalizedException(__('Use a valid HTTPS YouTube or Vimeo video URL.'));
    }
}
