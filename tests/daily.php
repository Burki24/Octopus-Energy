<?php

declare(strict_types=1);

use IPS\InstanceManager;

function dailyMarket(int $id): array
{
    return json_decode(reading($id, 'MarketData'), true, 8, JSON_THROW_ON_ERROR);
}

$clock = strtotime('2026-01-15T12:00:00+01:00');
$start = strtotime('2026-01-15T00:00:00+01:00');
$midnight = strtotime('2026-01-16T00:00:00+01:00');
$end = strtotime('2026-01-17T00:00:00+01:00');
$gateway = createModule('Gateway');
$cfg = createModule('Konfigurator');
IPS_ConnectInstance($cfg, $gateway);
IPS_ApplyChanges($cfg);
$sites = discover($cfg);
check(array_column($sites, 'contract') === ['DYNAMIC', 'TOU', 'FIXED-B'], 'Default daily contracts');
$ids = [];
foreach ($sites as $site) {
    $id = attach($gateway, $site);
    $ids[] = $id;
    check(reading($id, 'DataValid') && reading($id, 'TomorrowAvailable'), 'Two complete Berlin days');
    $cursor = $start;
    foreach (dailyMarket($id) as $row) {
        check($row['start'] === $cursor && $row['end'] > $cursor, 'Contiguous daily prices');
        $cursor = $row['end'];
    }
    check($cursor === $end, 'Exclusive end of tomorrow');
}
[$power, $tiered, $fixed] = $ids;
$market = dailyMarket($power);
check(count($market) === 192 && array_column(array_slice($market, 48, 5), 'price') === [30, 12, 8, 24, 16], 'Daily quarters include noon example');
check(reading($tiered, 'CurrentPrice') == 28.75 && reading($fixed, 'CurrentPrice') == 33, 'Daily tariff selection');
$night = ['earliest' => $midnight - 3600, 'latest' => $midnight + 3600, 'seconds' => 1800, 'powerKW' => 2];
$expected = ['start' => $midnight - 900, 'end' => $midnight + 900, 'average' => 5, 'costEUR' => 0.05];
foreach ([6, 5] as $limit) {
    $answer = OEPOWER_Plan($power, json_encode($night + ['maxPrice' => $limit], JSON_THROW_ON_ERROR));
    check(json_decode($answer, true) === ['simulation' => true, 'plan' => $limit === 6 ? $expected : null], 'Overnight plan and per-quarter cap');
}
$preview = OEPOWER_PreviewPlan($power, '23:00', '01:00', 30, 2, '6');
foreach (['15.01.2026 23:45', '16.01.2026 00:15', '1.00 kWh', '5.00 ct/kWh', '0.05 €'] as $value) {
    check(str_contains($preview, $value), 'Overnight preview ' . $value);
}
check(str_contains(OEPOWER_PreviewPlan($power, '23:00', '01:00', 30, 2, '5'), 'price limit'), 'Overnight limit');
check(str_contains(OEPOWER_PreviewPlan($power, '+1 12:00', '13:15', 30, 2, ''), '16.01.2026 12:15'), 'Select tomorrow');
check(str_contains(OEPOWER_PreviewPlan($power, '+1 23:00', '01:00', 30, 2, ''), 'forecast ends'), 'No third day');
check(str_contains(OEPOWER_PreviewPlan($power, '+1 23:45', '00:00', 15, 2, ''), '17.01.2026 00:00'), 'Exclusive midnight end');

$parent = InstanceManager::getInstanceInterface($gateway);
$child = InstanceManager::getInstanceInterface($power);
$timer = new ReflectionMethod(IPSModuleStrict::class, 'GetTimerInterval');
$cache = (new ReflectionMethod($parent, 'ReadPersistentJsonCache'))->invoke($parent, 'SimulationV1');
$cache['sites'][0]['agreements'][0]['unitRateForecast'][96]['unitRateInformation']['rates'][0]['latestGrossUnitRateCentsPerKwh'] = null;
(new ReflectionMethod($parent, 'WritePersistentJsonCache'))->invoke($parent, 'SimulationV1', $cache);
OEPOWER_Update($power);
check(!reading($power, 'TomorrowAvailable') && str_contains(OEPOWER_PreviewPlan($power, '23:45', '00:15', 30, 2, ''), 'price data'), 'Midnight gap blocks plan');
IPS_RequestAction($gateway, 'RestartDemo', true);
$clock = $midnight - 1;
IPS_ApplyChanges($gateway);
OEPOWER_Update($power);
check(dailyMarket($power) === $market && reading($power, 'LastUpdate') === $start + 43200, 'Reload keeps daily prices and apply preserves load time');
check(reading($power, 'CurrentPrice') == 6 && reading($power, 'NextPrice') == 4, 'Next price crosses midnight');
check($timer->invoke($child, 'PriceChange') === 1000, 'Midnight in one second');
$clock = $midnight;
foreach ($ids as $id) {
    OEPOWER_Update($id);
    check(reading($id, 'LastUpdate') === $clock && reading($id, 'TomorrowAvailable') && dailyMarket($id)[0]['start'] === $clock, 'Rollover on all sites');
}
check(reading($power, 'CurrentPrice') == 4 && reading($power, 'ValidUntil') === $midnight + 900, 'First price after midnight');
check(count(dailyMarket($power)) === 192 && array_slice(dailyMarket($power), 0, 96) === array_slice($market, 96), 'Tomorrow becomes today unchanged');
check(str_contains(OEPOWER_PreviewPlan($power, '23:00', '01:00', 30, 2, ''), '17.01.2026 00:15'), 'Preview follows new date');

foreach ([true, false] as $replay) {
    IPS_SetProperty($gateway, 'ReplayExample', $replay);
    IPS_ApplyChanges($gateway);
    check($timer->invoke($child, 'PriceChange') === 1, 'Mode change notifies existing instance');
    OEPOWER_Update($power);
    check(count(dailyMarket($power)) === ($replay ? 5 : 192) && reading($power, 'TomorrowAvailable') !== $replay, 'Switch demo mode');
    check(array_column(discover($cfg), 'instanceID') === $ids, 'Mode change keeps identities');
}

foreach (['2026-03-29' => 92, '2026-10-25' => 100] as $date => $count) {
    $day = new DateTimeImmutable($date, new DateTimeZone('Europe/Berlin'));
    $clock = $day->getTimestamp() - 1;
    OEPOWER_Update($power);
    $before = dailyMarket($power);
    check(count($before) === 96 + $count && reading($power, 'TomorrowAvailable'), 'Complete DST tomorrow ' . $date);
    check(str_contains(OEPOWER_PreviewPlan($power, '+1 02:15', '04:00', 15, 2, ''), 'daylight saving'), 'Reject skipped or ambiguous hour');
    check(str_contains(OEPOWER_PreviewPlan($power, '23:00', '02:30', 15, 2, ''), 'daylight saving'), 'Validate overnight end on correct day');
    ++$clock;
    OEPOWER_Update($power);
    $after = dailyMarket($power);
    check(array_slice($before, 96) === array_slice($after, 0, $count), 'DST prices unchanged');
    check(count($after) === $count + 96 && $after[array_key_last($after)]['end'] === $day->modify('+2 days')->getTimestamp(), 'DST horizon');
    foreach ($after as $i => $row) {
        check($row['start'] === $clock + 900 * $i && $row['end'] === $row['start'] + 900, 'DST quarter continuity');
    }
    check(str_contains(OEPOWER_PreviewPlan($power, '00:00', '24:00', $count * 15, 1, ''), 'Energy cost'), 'Full day in elapsed minutes');
}
echo "Daily prices, overnight planning, rollover and DST passed\n";
