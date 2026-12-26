<?php

declare(strict_types=1);

namespace Burki24\Octopus;

use InvalidArgumentException;

final class Planner
{
    /** Constant load, duration in seconds. A cap applies to every part of the run. */
    public static function best(Prices $prices, int $from, int $to, int $seconds, float $kw, ?float $cap = null): ?array
    {
        if ($from >= $to || $seconds <= 0 || !is_finite($kw) || $kw <= 0 || ($cap !== null && !is_finite($cap))) {
            throw new InvalidArgumentException('Invalid planning parameters');
        }
        if ($seconds > $to - $from) {
            return null;
        }

        // Between two crossings of a price boundary by either edge the cost is linear.
        $starts = [$from, $to - $seconds];
        foreach ($prices->rows as $row) {
            $starts[] = $row['start'];
            $starts[] = $row['end'] - $seconds;
        }
        sort($starts, SORT_NUMERIC);
        $best = null;
        $minimum = INF;
        $first = 0;
        foreach (array_unique($starts) as $start) {
            if ($start < $from || $start > $to - $seconds) {
                continue;
            }
            $end = $start + $seconds;
            $cursor = $start;
            $sum = 0.0;
            while (isset($prices->rows[$first]) && $prices->rows[$first]['end'] <= $start) {
                ++$first;
            }
            for ($i = $first; $cursor < $end && isset($prices->rows[$i]); ++$i) {
                $row = $prices->rows[$i];
                if ($cursor < $row['start'] || ($cap !== null && $row['price'] > $cap)) {
                    break;
                }
                $stop = min($end, $row['end']);
                $sum += ($stop - $cursor) * $row['price'];
                $cursor = $stop;
            }
            if ($cursor === $end && ($best === null || $sum < $minimum - 1e-12 * max(1, abs($minimum)))) {
                $minimum = $sum;
                $best = compact('start', 'end') + ['average' => $sum / $seconds, 'costEUR' => $sum * $kw / 360000];
            }
        }
        return $best;
    }
}
