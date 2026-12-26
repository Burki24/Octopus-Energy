<?php

declare(strict_types=1);

namespace Burki24\Octopus;

use DateTimeImmutable;
use DateTimeZone;
use UnexpectedValueException;

/** Non-overlapping gross prices in ct/kWh, with half-open Unix intervals. */
final class Prices
{
    public readonly array $rows;

    public function __construct(array $rows)
    {
        $sorted = [];
        foreach ($rows as $row) {
            $start = $row['start'] ?? null;
            $end = $row['end'] ?? null;
            $price = $row['price'] ?? null;
            if (!is_int($start) || !is_int($end) || $start >= $end) {
                throw new UnexpectedValueException('Invalid interval');
            }
            if ($price === null) {
                continue;
            }
            if ((!is_int($price) && !is_float($price)) || !is_finite($price)) {
                throw new UnexpectedValueException('Invalid gross rate');
            }
            $sorted[] = compact('start', 'end', 'price');
        }
        usort($sorted, static fn (array $a, array $b): int => $a['start'] <=> $b['start']);
        $result = [];
        $previous = null;
        foreach ($sorted as $row) {
            if ($row == $previous) {
                continue;
            }
            if ($previous !== null && $row['start'] < $previous['end']) {
                throw new UnexpectedValueException('Conflicting prices');
            }
            $result[] = $previous = $row;
        }
        $this->rows = $result;
    }

    public static function day(int $instant): array
    {
        $start = (new DateTimeImmutable('@' . $instant))->setTimezone(new DateTimeZone('Europe/Berlin'))->setTime(0, 0);
        return [$start->getTimestamp(), $start->modify('+1 day')->getTimestamp()];
    }

    public function at(int $now): array
    {
        [, $tomorrow] = self::day($now);
        [, $after] = self::day($tomorrow);
        $covered = $tomorrow;
        $current = $next = $until = $change = null;
        $gap = false;
        $last = $now;
        foreach ($this->rows as $i => $row) {
            if ($row['end'] <= $now) {
                continue;
            }
            $gap = $gap || $last < $row['start'];
            $last = $row['end'];
            if ($row['start'] <= $covered) {
                $covered = max($covered, $row['end']);
            }
            if ($row['start'] <= $now) {
                $current = $row['price'];
                $until = $row['end'];
                $following = $this->rows[$i + 1] ?? null;
                if (($following['start'] ?? null) === $until) {
                    $next = $following['price'];
                }
            }
            $change ??= $until ?? $row['start'];
        }
        return compact('current', 'next', 'until', 'change', 'gap') + ['tomorrow' => $covered >= $after];
    }
}
