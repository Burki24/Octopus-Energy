<?php

declare(strict_types=1);

use Burki24\Octopus\Planner;
use Burki24\Octopus\Prices;

// Independent oracle: sum individual seconds for every possible start.
function referenceStart(array $ticks, int $from, int $to, int $duration, ?int $limit): ?int
{
    $minimum = INF;
    $best = null;
    for ($start = $from; $start + $duration <= $to; ++$start) {
        $window = array_slice($ticks, $start, $duration);
        if (in_array(null, $window, true) || ($limit !== null && max($window) > $limit)) {
            continue;
        }
        $cost = array_sum($window);
        if ($cost < $minimum) {
            $minimum = $cost;
            $best = $start;
        }
    }
    return $best;
}

$comparisons = 0;
foreach ([null, 0, 2] as $limit) {
    for ($mask = 0; $mask < 8; ++$mask) {
        $ticks = [2, 2, -1, -1, -1, 0, 3, 3, 2, 2, 2, 2];
        $intervals = [];
        foreach ([[0, 2], [2, 5], [5, 6], [6, 8], [8, 12]] as $i => [$begin, $stop]) {
            if (($mask & (1 << $i)) !== 0) {
                for ($j = $begin; $j < $stop; ++$j) {
                    $ticks[$j] = null;
                }
            } else {
                $intervals[] = ['start' => $begin, 'end' => $stop, 'price' => $ticks[$begin]];
            }
        }
        $series = new Prices($intervals);
        for ($from = 0; $from < 12; ++$from) {
            for ($to = $from + 1; $to <= 12; ++$to) {
                for ($duration = 1; $duration <= 12; ++$duration) {
                    $expected = referenceStart($ticks, $from, $to, $duration, $limit);
                    $actual = Planner::best($series, $from, $to, $duration, 2, $limit);
                    check(($actual['start'] ?? null) === $expected, "Reference mismatch for $mask/$limit/$from/$to/$duration");
                    ++$comparisons;
                }
            }
        }
    }
}
echo $comparisons . " independent planner comparisons passed\n";
