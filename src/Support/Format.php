<?php

declare(strict_types=1);

namespace Kanso\Support;

use DateTimeImmutable;
use DateTimeInterface;

final class Format
{
    public static function relative(?DateTimeInterface $date): string
    {
        if ($date === null) {
            return '';
        }

        $seconds = time() - $date->getTimestamp();

        return match (true) {
            $seconds < 60 => 'just now',
            $seconds < 3600 => intdiv($seconds, 60) . 'm ago',
            $seconds < 86400 => intdiv($seconds, 3600) . 'h ago',
            $seconds < 604800 => intdiv($seconds, 86400) . 'd ago',
            $seconds < 2629800 => intdiv($seconds, 604800) . 'w ago',
            $seconds < 31557600 => intdiv($seconds, 2629800) . 'mo ago',
            default => intdiv($seconds, 31557600) . 'y ago',
        };
    }

    public static function shortDate(?DateTimeInterface $date): string
    {
        if ($date === null) {
            return '';
        }

        return $date->format('Y') === date('Y') ? $date->format('M j') : $date->format('M Y');
    }

    public static function dueLabel(?DateTimeInterface $date): string
    {
        if ($date === null) {
            return '';
        }

        $today = new DateTimeImmutable('today');
        $days = (int) $today->diff(DateTimeImmutable::createFromInterface($date)->setTime(0, 0))->format('%r%a');

        return match (true) {
            $days === 0 => 'Today',
            $days === 1 => 'Tomorrow',
            $days === -1 => 'Yesterday',
            $days < -1 && $days > -7 => abs($days) . ' days ago',
            default => self::shortDate($date),
        };
    }
}
