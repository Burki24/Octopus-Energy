<?php

declare(strict_types=1);

namespace Burki24\Octopus {
    function time(): int
    {
        return $GLOBALS['clock'];
    }
}

namespace {
    use IPS\InstanceManager;
    use IPS\Kernel;
    use IPS\ModuleLoader;

    $stubs = getenv('SYMCON_STUBS') ?: (is_dir(__DIR__ . '/stubs') ? __DIR__ . '/stubs' : __DIR__ . '/../../Symcon_ModuleCI/tests/stubs');
    if (!is_file($stubs . '/autoload.php')) {
        throw new RuntimeException('Set SYMCON_STUBS to an offline SymconStubs checkout');
    }
    require_once $stubs . '/autoload.php';
    Kernel::reset();
    $clock = 1900000000;
    ModuleLoader::loadLibrary(__DIR__ . '/../library.json');

    function createModule(string $folder): int
    {
        $json = file_get_contents(__DIR__ . '/../' . $folder . '/module.json');
        return IPS_CreateInstance(json_decode($json, true, 16, JSON_THROW_ON_ERROR)['id']);
    }

    function discover(int $id): array
    {
        $form = json_decode(IPS_GetConfigurationForm($id), true, 32, JSON_THROW_ON_ERROR);
        return $form['elements'][1]['values'];
    }

    function attach(int $gateway, array $row): int
    {
        $create = $row['create'];
        $id = IPS_CreateInstance($create['moduleID']);
        IPS_ConnectInstance($id, $gateway);
        foreach ($create['configuration'] as $name => $value) {
            IPS_SetProperty($id, $name, $value);
        }
        IPS_ApplyChanges($id);
        return $id;
    }

    function reading(int $id, string $ident): mixed
    {
        return GetValue(IPS_GetObjectIDByIdent($ident, $id));
    }

    $gateway = createModule('Gateway');
    IPS_SetProperty($gateway, 'ReplayExample', true);
    IPS_ApplyChanges($gateway);
    $cfg = createModule('Konfigurator');
    check(discover($cfg) === [], 'Disconnected configurator');
    IPS_ConnectInstance($cfg, $gateway);
    IPS_ApplyChanges($cfg);
    $sites = discover($cfg);
    check(count($sites) === 3 && $sites[0]['name'] === $sites[1]['name'], 'Two accounts, three locations');
    $power = attach($gateway, $sites[0]);
    $fixed = attach($gateway, $sites[1]);
    $other = attach($gateway, $sites[2]);
    check(array_column(discover($cfg), 'instanceID') === [$power, $fixed, $other], 'Repeat discovery');
    check(reading($fixed, 'CurrentPrice') == 28.75 && reading($other, 'CurrentPrice') == 33, 'Price per account and site');
    check(reading($power, 'DataValid') && !reading($power, 'TomorrowAvailable'), 'Current, no tomorrow');
    $market = json_decode(reading($power, 'MarketData'), true, 8, JSON_THROW_ON_ERROR);
    check($market === $rows, 'MarketData exact JSON fields, Unix seconds and cents');
    $form = json_decode(file_get_contents(__DIR__ . '/../Strom/form.json'), true, 32, JSON_THROW_ON_ERROR);
    $planner = array_column($form['actions'], null, 'name')['PricePlanner'] ?? null;
    check(isset($planner['items']), 'Planner is available in the electricity form');
    $defaults = array_column($planner['items'], 'value', 'name');
    $button = array_column($planner['items'], null, 'name')['CalculatePlan'];
    check($defaults['PlanDay'] === 0 && $button['onClick'] === 'echo OEPOWER_PreviewPlan($id, ($PlanDay == 1 ? \'+1 \' : \'\') . $PlanStart, $PlanEnd, $PlanMinutes, $PlanPower, $PlanLimit);' && !$button['link'], 'Read-only preview dialog');
    $preview = OEPOWER_PreviewPlan($power, $defaults['PlanStart'], $defaults['PlanEnd'], $defaults['PlanMinutes'], $defaults['PlanPower'], $defaults['PlanLimit']);
    check(str_contains($preview, '12:15') && str_contains($preview, '12:45') && str_contains($preview, '1.00 kWh') && str_contains($preview, '10.00 ct/kWh') && str_contains($preview, '0.10 €'), 'Default plan and energy');
    check(OEPOWER_PreviewPlan($power, '12:00', '13:15', 30, 2, '12,00') === $preview, 'Inclusive ceiling with decimal comma');
    $small = OEPOWER_PreviewPlan($power, '12:00', '13:15', 1, 0.001, '');
    check(str_contains($small, '0.000017 kWh') && str_contains($small, '0.0000013 €'), 'Small positive amounts remain visible');
    check(str_contains(OEPOWER_PreviewPlan($power, '12:00', '13:15', 30, 2, '0'), 'price limit'), 'Zero is a real ceiling');
    check(str_contains(OEPOWER_PreviewPlan($power, '12:00', '13:15', 30, 2, '11.99'), 'price limit'), 'Limit applies to each interval');
    foreach ([
        ['24:00', '13:15', 30, 2, '', 'HH:MM'],
        ['12:00', '12:60', 30, 2, '', 'HH:MM'],
        ['12:00', '12:00', 30, 2, '', 'end time'],
        ['12:00', '12:15', 30, 2, '', 'duration'],
        ['12:00', '13:15', 0, 2, '', 'duration'],
        ['12:00', '13:15', 30, 0, '', 'power'],
        ['12:00', '13:15', 30, PHP_FLOAT_MAX, '', 'smaller power'],
        ['12:00', '13:15', 30, 2, '1,2.3', 'number']
    ] as [$from, $to, $minutes, $kw, $limit, $hint]) {
        check(str_contains(OEPOWER_PreviewPlan($power, $from, $to, $minutes, $kw, $limit), $hint), 'Preview validation ' . $hint);
    }
    check(reading($power, 'MarketData') === json_encode($market) && reading($power, 'DataValid'), 'Preview leaves prices unchanged');
    $startClock = $clock;
    $clock += 899;
    IPS_ApplyChanges($gateway);
    IPS_ApplyChanges($power);
    check(reading($power, 'CurrentPrice') == 30 && reading($power, 'NextPrice') == 12, '12:14:59');
    $timer = new ReflectionMethod(IPSModuleStrict::class, 'GetTimerInterval');
    check($timer->invoke(InstanceManager::getInstanceInterface($power), 'PriceChange') === 1000, 'Next transition in one second');
    ++$clock;
    OEPOWER_Update($power);
    check(reading($power, 'CurrentPrice') == 12 && reading($power, 'NextPrice') == 8, '12:15:00');
    check(reading($power, 'LastUpdate') === $noon && reading($power, 'ValidUntil') === $noon + 1800, 'Clock and validity');
    $request = ['earliest' => $noon, 'latest' => $noon + 4500, 'seconds' => 1800, 'powerKW' => 2];
    $result = json_decode(OEPOWER_Plan($power, json_encode($request)), true);
    check($result === ['simulation' => true, 'plan' => ['start' => $noon + 900, 'end' => $noon + 2700, 'average' => 10, 'costEUR' => 0.1]], 'Read-only simulated plan');
    check(json_decode(OEPOWER_Plan($power, '{}'), true)['issue'] === 'parameters', 'Bad plan');
    $ids = IPS_GetChildrenIDs($fixed);
    $priceID = IPS_GetObjectIDByIdent('CurrentPrice', $fixed);
    IPS_SetName($priceID, 'Custom');
    $clock += 900;
    IPS_ApplyChanges($fixed);
    check(reading($fixed, 'CurrentPrice') == -1.25 && reading($fixed, 'NextPrice') == 0 && reading($fixed, 'NextAvailable'), 'Negative and zero');
    check(str_contains(OEPOWER_PreviewPlan($fixed, '12:30', '13:15', 30, 2, '-1,25'), '-1.25 ct/kWh'), 'Negative price and negative ceiling');
    $free = OEPOWER_PreviewPlan($fixed, '13:00', '13:15', 15, 2, '0');
    check(str_contains($free, '0.00 ct/kWh') && str_contains($free, '0.00 €'), 'True zero price and cost');
    check(discover($cfg)[1]['contract'] === 'TOU' && discover($cfg)[1]['instanceID'] === $fixed, 'New contract, same identity');
    check(IPS_GetChildrenIDs($fixed) === $ids && IPS_GetName($priceID) === 'Custom', 'Stable variable IDs and name');
    $clock = $startClock + 3600;
    OEPOWER_Update($power);
    check(!reading($power, 'NextAvailable') && IPS_GetObject(IPS_GetObjectIDByIdent('NextPrice', $power))['ObjectIsHidden'], 'Unknown next hidden');
    $clock += 900;
    InstanceManager::getInstanceInterface($power)->MessageSink($clock, 0, IPS_KERNELSTARTED, []);
    check(!reading($power, 'DataValid') && reading($power, 'MarketData') === '[]' && reading($power, 'CurrentPrice') == 16, 'Expired after restart, preserve history');
    check(!isset(json_decode(OEPOWER_Plan($power, json_encode($request)), true)['plan']), 'No expired plan');
    check(str_contains(OEPOWER_PreviewPlan($power, '12:00', '13:15', 30, 2, ''), 'Restart the simulation'), 'Expired preview');
    IPS_RequestAction($gateway, 'RestartDemo', true);
    check($timer->invoke(InstanceManager::getInstanceInterface($power), 'PriceChange') === 1, 'Reset notifies child');
    OEPOWER_Update($power);
    check(reading($power, 'CurrentPrice') == 30 && reading($power, 'DataValid'), 'Restart simulation');
    $parent = InstanceManager::getInstanceInterface($gateway);
    $snapshot = (new ReflectionMethod($parent, 'ReadPersistentJsonCache'))->invoke($parent, 'SimulationV1');
    $write = new ReflectionMethod($parent, 'WritePersistentJsonCache');
    $contract = &$snapshot['sites'][0]['agreements'][0];
    $contract['unitRateForecast'][2]['unitRateInformation']['rates'][0]['latestGrossUnitRateCentsPerKwh'] = null;
    $write->invoke($parent, 'SimulationV1', $snapshot);
    $clock += 900;
    OEPOWER_Update($power);
    check(IPS_GetInstance($power)['InstanceStatus'] === 205 && !reading($power, 'NextAvailable'), 'Gap flagged before missing interval');
    $plan = json_decode(OEPOWER_Plan($power, json_encode($request)), true)['plan'];
    check($plan['start'] === $noon + 2700 && $plan['average'] === 20, 'Simulated gap replans');
    check(str_contains(OEPOWER_PreviewPlan($power, '12:00', '13:15', 30, 2, ''), '20.00 ct/kWh'), 'Preview skips gap');
    check(str_contains(OEPOWER_PreviewPlan($power, '12:15', '12:45', 30, 2, '0'), 'price data'), 'Missing data takes precedence over ceiling');
    $request['earliest'] = $noon + 900;
    $request['latest'] = $noon + 2700;
    check(json_decode(OEPOWER_Plan($power, json_encode($request)), true) === ['simulation' => true, 'plan' => null], 'No permission on gap');
    $clock += 900;
    OEPOWER_Update($power);
    check(!reading($power, 'DataValid') && reading($power, 'CurrentPrice') == 12, 'Missing price does not overwrite history');
    check($timer->invoke(InstanceManager::getInstanceInterface($power), 'PriceChange') === 900000, 'Resume after gap');
    $snapshot['sites'][0]['agreements'][] = $contract;
    unset($contract);
    $write->invoke($parent, 'SimulationV1', $snapshot);
    OEPOWER_Update($power);
    check(IPS_GetInstance($power)['InstanceStatus'] === 202 && reading($power, 'MarketData') === '[]', 'Ambiguous status');
    check(!isset(discover($cfg)[0]['create']) && discover($cfg)[0]['instanceID'] === $power, 'Preserve ambiguous instance');
    check(OEPOWER_PreviewPlan($power, '12:00', '13:15', 30, 2, '') === 'Multiple active contracts', 'Ambiguous preview');
    $second = createModule('Gateway');
    IPS_ConnectInstance($cfg, $second);
    check(array_column(discover($cfg), 'instanceID') === [0, 0, 0], 'Connection scope');
    IPS_DisconnectInstance($power);
    check(OEPOWER_PreviewPlan($power, '12:00', '13:15', 30, 2, '') === 'Check the demo gateway and location IDs', 'No preview without gateway');
    echo "Symcon module integration passed\n";
}
