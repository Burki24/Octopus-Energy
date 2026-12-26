<?php

declare(strict_types=1);

use Burki24\Octopus\Planner;
use Burki24\Octopus\Prices;

require_once __DIR__ . '/../libs/Prices.php';
require_once __DIR__ . '/../libs/Planner.php';

function check(bool $ok, string $case): void
{
    if (!$ok) {
        throw new RuntimeException($case);
    }
}

$noon = strtotime('2026-01-15T12:00:00+01:00');
$rows = [];
foreach ([30, 12, 8, 24, 16] as $i => $price) {
    $rows[] = ['start' => $noon + 900 * $i, 'end' => $noon + 900 * ($i + 1), 'price' => $price];
}
$prices = new Prices($rows);
foreach ([899 => [30, 12], 900 => [12, 8]] as $offset => $expected) {
    $state = $prices->at($noon + $offset);
    check([$state['current'], $state['next']] === $expected, 'Boundary +' . $offset);
}
$plan = Planner::best($prices, $noon, $noon + 4500, 1800, 2.0);
check($plan['start'] === $noon + 900 && $plan['end'] === $noon + 2700, '12:15–12:45');
check($plan['average'] == 10 && $plan['costEUR'] === 0.1, '10 ct/kWh, EUR 0.10');
$gap = $rows;
$gap[2]['price'] = null;
$missing = new Prices($gap);
$plan = Planner::best($missing, $noon, $noon + 4500, 1800, 2.0);
check($plan['start'] === $noon + 2700 && $plan['end'] === $noon + 4500 && $plan['average'] == 20, 'Skip gap');
check(Planner::best($missing, $noon + 900, $noon + 2700, 1800, 2.0) === null, 'No complete window');
echo "January acceptance cases passed\n";

foreach (['2026-03-29' => 92, '2026-01-15' => 96, '2026-10-25' => 100] as $date => $count) {
    [$start, $end] = Prices::day(strtotime($date . 'T12:00:00Z'));
    $day = [];
    for ($t = $start; $t < $end; $t += 900) {
        $day[] = ['start' => $t, 'end' => $t + 900, 'price' => 12];
    }
    check(count($day) === $count && (new Prices($day))->at($start - 1)['tomorrow'], 'Berlin day ' . $date);
    unset($day[2]);
    check(!(new Prices($day))->at($start - 1)['tomorrow'], 'Incomplete day ' . $date);
}
$midnight = $noon + 43200;
$night = new Prices([
    ['start' => $midnight, 'end' => $midnight + 1800, 'price' => -2.25],
    ['start' => $midnight - 900, 'end' => $midnight, 'price' => 0]
]);
$run = Planner::best($night, $midnight - 900, $midnight + 1800, 2100, 2, 0);
check($run['start'] === $midnight - 300 && $run['costEUR'] === -0.0225, 'Weighted cost over midnight, cap zero');
check(Planner::best($prices, $noon, $noon + 4500, 1800, 2, 10) === null, 'Per-interval ceiling');
check(Planner::best($prices, $noon, $noon + 4500, 1200, 2)['start'] === $noon + 1500, 'Optimum ends at boundary');
check(Planner::best($night, $midnight + 60, $midnight + 1800, 600, 1)['start'] === $midnight + 60, 'Earlier equal cost');
check($missing->at($noon + 900)['next'] === null && $missing->at($noon + 1800)['current'] === null, 'Do not bridge gaps');
check((new Prices([...$rows, $rows[2]]))->rows === $rows, 'Identical duplicate');
foreach ([['price' => 0], ['start' => $noon - 1], ['end' => $noon], ['price' => false]] as $bad) {
    try {
        new Prices([...$rows, $bad + $rows[0]]);
        throw new RuntimeException('Invalid interval accepted');
    } catch (UnexpectedValueException) {
    }
}
echo "DST, missing data and planner edge cases passed\n";
