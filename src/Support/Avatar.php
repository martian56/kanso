<?php

declare(strict_types=1);

namespace Kanso\Support;

final class Avatar
{
    public const DEFAULT = 'enso';

    private const PRESETS = [
        'enso' => ['Ensō', '#5e6ad2', '#8f7cf0', '<path d="M22.6 11.2A8 8 0 1 1 16.4 8" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/><circle cx="20.6" cy="8.9" r="1.5" fill="#fff"/>'],
        'moon' => ['Moon', '#3b3f8f', '#7c83e8', '<path d="M19.5 8.2a8 8 0 1 0 4.3 12.6 6.4 6.4 0 0 1-4.3-12.6z" fill="#fff"/><circle cx="22.5" cy="10" r=".9" fill="#fff" opacity=".7"/><circle cx="24.6" cy="13.4" r=".6" fill="#fff" opacity=".5"/>'],
        'wave' => ['Wave', '#1e9bd7', '#5e6ad2', '<path d="M6 14c2.5-2.4 5-2.4 7.5 0s5 2.4 7.5 0 5-2.4 5 0" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/><path d="M6 19.5c2.5-2.4 5-2.4 7.5 0s5 2.4 7.5 0 5-2.4 5 0" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" opacity=".55"/>'],
        'peak' => ['Peak', '#26b5ce', '#3c7fe0', '<path d="M5.5 23 13 11l4.2 6.4L20 13.5 26.5 23z" fill="#fff"/><path d="m11 14.2 2-3.2 2 3.1-1 .9-1-.8-1 .8z" fill="#26b5ce" opacity=".55"/>'],
        'sun' => ['Sun', '#f2994a', '#f2c94c', '<circle cx="16" cy="16" r="4.6" fill="#fff"/><path d="M16 6.5v2.2M16 23.3v2.2M6.5 16h2.2M23.3 16h2.2M9.3 9.3l1.5 1.5M21.2 21.2l1.5 1.5M9.3 22.7l1.5-1.5M21.2 10.8l1.5-1.5" stroke="#fff" stroke-width="2" stroke-linecap="round"/>'],
        'orbit' => ['Orbit', '#7b5cf0', '#bb87fc', '<ellipse cx="16" cy="16" rx="10" ry="4.6" fill="none" stroke="#fff" stroke-width="1.8" transform="rotate(-24 16 16)" opacity=".75"/><circle cx="16" cy="16" r="4.2" fill="#fff"/><circle cx="24.4" cy="11.6" r="1.6" fill="#fff"/>'],
        'bloom' => ['Bloom', '#eb5757', '#f78fb3', '<circle cx="16" cy="11" r="4" fill="#fff" opacity=".9"/><circle cx="21" cy="16" r="4" fill="#fff" opacity=".9"/><circle cx="16" cy="21" r="4" fill="#fff" opacity=".9"/><circle cx="11" cy="16" r="4" fill="#fff" opacity=".9"/><circle cx="16" cy="16" r="2.6" fill="#eb5757"/>'],
        'grid' => ['Grid', '#2c3442', '#5b6478', '<g fill="#fff"><circle cx="10" cy="10" r="2"/><circle cx="16" cy="10" r="2" opacity=".5"/><circle cx="22" cy="10" r="2"/><circle cx="10" cy="16" r="2" opacity=".5"/><circle cx="16" cy="16" r="2"/><circle cx="22" cy="16" r="2" opacity=".5"/><circle cx="10" cy="22" r="2"/><circle cx="16" cy="22" r="2" opacity=".5"/><circle cx="22" cy="22" r="2"/></g>'],
        'spark' => ['Spark', '#f2c94c', '#f2994a', '<path d="M16 5.5c.9 5.6 4.9 9.6 10.5 10.5-5.6.9-9.6 4.9-10.5 10.5-.9-5.6-4.9-9.6-10.5-10.5 5.6-.9 9.6-4.9 10.5-10.5z" fill="#fff"/>'],
        'stack' => ['Stack', '#4cb782', '#26b5ce', '<rect x="8" y="9" width="16" height="3.6" rx="1.8" fill="#fff" opacity=".55"/><rect x="8" y="14.2" width="16" height="3.6" rx="1.8" fill="#fff" opacity=".8"/><rect x="8" y="19.4" width="16" height="3.6" rx="1.8" fill="#fff"/>'],
        'leaf' => ['Leaf', '#3fa86b', '#9bd35a', '<path d="M24 8c-9.5 0-15.5 4.8-15.5 12.5 0 1.4.3 2.6.7 3.5C10.5 17.6 15 13.6 20 12c-4.2 2.6-7.5 6.2-9.3 12.3 1 .2 2 .3 3 .3C21 24.6 24 18 24 8z" fill="#fff"/>'],
        'drop' => ['Drop', '#3c7fe0', '#26b5ce', '<path d="M16 6.5c3.8 5 6.4 8.6 6.4 12a6.4 6.4 0 0 1-12.8 0c0-3.4 2.6-7 6.4-12z" fill="#fff"/><path d="M13 19.2a3 3 0 0 0 2.4 2.9" fill="none" stroke="#3c7fe0" stroke-width="1.4" stroke-linecap="round" opacity=".6"/>'],
        'cloud' => ['Cloud', '#8b93a7', '#c5cbe0', '<path d="M11 22.5a4.5 4.5 0 0 1-.6-9 6 6 0 0 1 11.5 1.6A3.8 3.8 0 0 1 21.6 22.5z" fill="#fff"/>'],
        'kite' => ['Kite', '#bb87fc', '#5e6ad2', '<path d="m16 5.5 7 10.5-7 10.5L9 16z" fill="#fff"/><path d="M16 5.5v21M9 16h14" stroke="#7b5cf0" stroke-width="1.2" opacity=".5"/>'],
        'comet' => ['Comet', '#1f2a6b', '#5e6ad2', '<path d="M7 25 18.5 13.5" stroke="#fff" stroke-width="2" stroke-linecap="round" opacity=".45"/><path d="M10 25.5 19.5 16" stroke="#fff" stroke-width="1.4" stroke-linecap="round" opacity=".3"/><circle cx="21" cy="11" r="4.4" fill="#fff"/>'],
        'pebble' => ['Pebble', '#e2793f', '#eb5757', '<ellipse cx="13" cy="18" rx="6.5" ry="5.2" fill="#fff" opacity=".65"/><ellipse cx="19.5" cy="13.5" rx="5.6" ry="4.6" fill="#fff"/>'],
    ];

    public static function keys(): array
    {
        return array_keys(self::PRESETS);
    }

    public static function exists(string $key): bool
    {
        return isset(self::PRESETS[$key]);
    }

    public static function label(string $key): string
    {
        return self::PRESETS[$key][0] ?? self::PRESETS[self::DEFAULT][0];
    }

    public static function forSeed(string $seed): string
    {
        $keys = self::keys();

        return $keys[crc32(strtolower($seed)) % count($keys)];
    }

    public static function render(?string $key, int $size = 22, string $label = ''): string
    {
        $key = $key !== null && self::exists($key) ? $key : self::DEFAULT;
        [, $from, $to] = self::PRESETS[$key];

        return sprintf(
            '<span class="avatar" style="--avatar-size: %1$dpx; --avatar-from: %2$s; --avatar-to: %3$s"%4$s><svg width="%1$d" height="%1$d" aria-hidden="true" focusable="false"><use href="#av-%5$s"/></svg></span>',
            $size,
            $from,
            $to,
            $label !== '' ? ' role="img" aria-label="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '"' : '',
            $key
        );
    }

    public static function symbols(): string
    {
        $symbols = '';

        foreach (self::PRESETS as $key => [, , , $motif]) {
            $symbols .= '<symbol id="av-' . $key . '" viewBox="0 0 32 32">' . $motif . '</symbol>';
        }

        return $symbols;
    }
}
