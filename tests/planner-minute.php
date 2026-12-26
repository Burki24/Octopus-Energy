<?php

declare(strict_types=1);

use IPS\InstanceManager;

// Closing a window may produce no callback. Neither opening nor using the form
// should register or reschedule any module timer.
$clock = strtotime('2026-01-15T12:13:37+01:00');
$gateway = createModule('Gateway');
$cfg = createModule('Konfigurator');
IPS_ConnectInstance($cfg, $gateway);
$sites = discover($cfg);
$id = attach($gateway, $sites[0]);
$module = InstanceManager::getInstanceInterface($id);
$stub = (new ReflectionProperty(IPSModuleStrict::class, 'module'))->getValue($module);
$timers = new ReflectionProperty(IPSModule::class, 'timers');
$registered = static fn (): array => $timers->getValue($stub);
$initial = $registered();
check(array_keys($initial) === ['PriceChange'] && $initial['PriceChange']['millis'] === 83000, 'Only the regular price timer');
$panel = array_column(json_decode(file_get_contents(__DIR__ . '/../Strom/form.json'), true)['actions'], null, 'name')['PricePlanner'];
check($panel['expanded'] && $panel['onClick'] === "IPS_RequestAction(\$id, 'TogglePlanner', true);", 'Panel toggle wired to live preview');

$probe = new ChartFormProbe($id);
$probe->fields = chartItems($id);
$chart = chartXml($probe->fields);
$movement = $chart->xpath('//*[local-name()="animateTransform"]')[0];
check((string) $movement['begin'] === '23s' && (string) $movement['dur'] === '60s', 'First step aligns to the gateway minute');
check((string) $movement['calcMode'] === 'discrete' && (float) $movement['values'] === 0.14, 'One minute step before 12:15');
check(str_contains($chart->g[0]->asXML(), '14 CET · 30.00 ct/kWh') && !str_contains($chart->asXML(), 'repeatCount'), 'Self-contained finite clock');
$night = $probe->ShowPlan('23:00', '01:00', 30, 2, '6');
check($registered() === $initial, 'Calculating leaves only the unchanged tariff timer');
$probe->updates = [];
$clock += 23;
check($registered() === $initial && !$probe->updates, 'No minute callback needed after direct window close');
$clock += 60;
$probe->Update();
$chart = chartXml($probe->fields);
checkCurrentMarker($chart, 'Now 12:15 CET · 12.00 ct/kWh', 323.5, 78.4);
check($probe->updates === ['PriceChart.image'] && (string) $chart->title === $night, 'Price change retains custom window and untouched form inputs');
check(isset($chart->g[0]->rect, $chart->g[1]->rect), 'Overnight highlights retained');
check($registered()['PriceChange']['millis'] === 900000, 'Next tariff boundary, no minute polling');
$movement = $chart->xpath('//*[local-name()="animateTransform"]')[0];
check(count(explode(';', (string) $movement['values'])) === 14 && (string) $movement['dur'] === '840s', 'Clock stops at the next quarter');

IPS_RequestAction($id, 'TogglePlanner', true);
$probe->updates = [];
$clock += 900;
$probe->Update();
check($probe->updates === [] && reading($id, 'CurrentPrice') == 8, 'Collapsed panel leaves the regular price update intact');
$probe->RequestAction('TogglePlanner', true);
check($probe->updates === ['PriceChart.image'], 'Expanding refreshes immediately');
$chart = chartXml($probe->fields);
check((string) $chart->title === $night, 'Expanding retains previous plan');
checkCurrentMarker($chart, 'Now 12:30 CET · 8.00 ct/kWh', 329, 89.6);

$clock = strtotime('2026-01-16T00:00:00+01:00');
$probe->Update();
$chart = chartXml($probe->fields);
checkCurrentMarker($chart, 'Now 00:00 CET · 4.00 ct/kWh', 54, 97.07);
check((string) $chart->title === $night && str_contains($chart->g[0]->asXML(), '00:00–00:15') && !isset($chart->g[1]->rect), 'No shift to the next night');
$failed = $probe->ShowPlan('23:00', '01:00', 30, 2, '5');
$clock += 900;
$probe->Update();
$chart = chartXml($probe->fields);
check((string) $chart->title === $failed && !str_contains($chart->asXML(), 'class="window"'), 'No stale highlight after rejected plan');

$clock += 17;
IPS_SetProperty($gateway, 'ReplayExample', true);
IPS_ApplyChanges($gateway);
check($registered()['PriceChange']['millis'] === 1, 'Mode change wakes only the regular timer');
$probe->Update();
$chart = chartXml($probe->fields);
checkCurrentMarker($chart, 'Now 12:00 CET · 30.00 ct/kWh', 54, 0);
$movement = $chart->xpath('//*[local-name()="animateTransform"]')[0];
check((string) $movement['begin'] === '60s' && str_starts_with((string) $movement['values'], '7.04;'), 'Use replay time and scale');
$clock += 75 * 60;
$probe->Update();
check(!$probe->fields['PriceChart']['visible'] && $registered()['PriceChange']['millis'] === 0, 'Expired demo hides old prices');
IPS_RequestAction($gateway, 'RestartDemo', true);
$probe->Update();
checkCurrentMarker(chartXml($probe->fields), 'Now 12:00 CET · 30.00 ct/kWh', 54, 0);
$probe->acceptUpdates = false;
$probe->Update();
$probe->updates = [];
$probe->Update();
check($probe->updates === [], 'Rejected update releases the buffered preview');
$probe->acceptUpdates = true;
$probe->fields = chartItems($id);
IPS_DisconnectInstance($id);
$probe->Update();
check(!$probe->fields['PriceChart']['visible'], 'No stale price after disconnect');
check(array_keys($registered()) === ['PriceChange'], 'Reopening cannot accumulate timers');

IPS_SetProperty($gateway, 'ReplayExample', false);
IPS_ApplyChanges($gateway);
$clock = strtotime('2026-10-25T00:00:00+02:00');
$fixed = attach($gateway, $sites[2]);
$chart = chartXml(chartItems($fixed));
$movement = $chart->xpath('//*[local-name()="animateTransform"]')[0];
check(count(explode(';', (string) $movement['values'])) === 1499, 'All remaining minutes of the 25-hour day');
check(str_contains($chart->asXML(), '00 CEST') && str_contains($chart->asXML(), '00 CET'), 'Clock changes time zone during fixed tariff');
check(strlen($chart->asXML()) < 70000, 'Reuse labels during long fixed-price periods');
$clock = strtotime('2026-10-25T23:59:01+01:00');
$chart = chartXml(chartItems($fixed));
check(!$chart->xpath('//*[local-name()="animateTransform"]'), 'No local steps past midnight');
echo "Window-bound minute display, tariff timer, rollover and replay passed\n";
