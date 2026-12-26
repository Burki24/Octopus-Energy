<?php

declare(strict_types=1);

use Burki24\Octopus\PriceChart;

// The SDK stubs discard UpdateFormField calls. Record updates with the instance's actual timers and buffers.
final class ChartFormProbe extends OctopusDemoElectricity
{
    public array $fields = [];
    public array $translations = [];
    public array $updates = [];
    public bool $acceptUpdates = true;

    public function __construct(int $InstanceID)
    {
        parent::__construct($InstanceID);
        $module = new ReflectionProperty(IPSModuleStrict::class, 'module');
        $module->setValue($this, $module->getValue(IPS\InstanceManager::getInstanceInterface($InstanceID)));
    }

    public function Translate(string $Text): string
    {
        return $this->translations[$Text] ?? $Text;
    }

    protected function UpdateFormField(string $Field, string $Parameter, mixed $Value): bool
    {
        $this->updates[] = $Field . '.' . $Parameter;
        if (!$this->acceptUpdates) {
            return false;
        }
        $this->fields[$Field][$Parameter] = $Value;
        return true;
    }
}

function chartXml(array $fields): SimpleXMLElement
{
    $image = $fields['PriceChart'];
    $prefix = 'data:image/svg+xml;base64,';
    check($image['visible'] && str_starts_with($image['image'], $prefix), 'Visible inline SVG');
    $svg = base64_decode(substr($image['image'], strlen($prefix)), true);
    $chart = simplexml_load_string($svg, SimpleXMLElement::class, LIBXML_NONET);
    check($chart !== false && $chart->getName() === 'svg', 'Valid XML');
    check((string) $chart->title === $fields['PlanResult']['caption'], 'Chart and accessible text agree');
    check(!str_contains($svg, 'href=') && !str_contains($svg, '<script'), 'No external resources or scripts');
    return $chart;
}

function chartItems(int $id): array
{
    $form = json_decode(IPS_GetConfigurationForm($id), true, 32, JSON_THROW_ON_ERROR);
    $actions = array_column($form['actions'], null, 'name');
    return array_column($actions['PricePlanner']['items'], null, 'name');
}

function checkCurrentMarker(SimpleXMLElement $chart, string $reading, float $x, ?float $y): void
{
    $today = $chart->g[0];
    check(count($chart->xpath('//*[@class="now"]')) === 1 && isset($today->g[1]->line), 'Time marker only on the current day');
    $cursor = $today->g[1];
    $line = $cursor->line;
    check((float) $line['x1'] === $x && (float) $line['x2'] === $x && (int) $line['y1'] === 0 && (int) $line['y2'] === 112, 'Vertical line at ' . $reading);
    check((string) $line['stroke'] === '#ca1635', 'Red time marker');
    $initial = $chart->xpath('//*[@class="current-price"]')[0];
    check((string) $chart->desc === $reading && $initial->tspan[0] . $initial->tspan[1] === $reading, 'Current price label ' . $reading);
    if ($y === null) {
        check(!isset($cursor->circle), 'No price point in a gap');
    } else {
        check(isset($cursor->circle) && (float) $cursor->circle['cx'] === $x && (float) $cursor->circle['cy'] === $y, 'Price point at ' . $reading);
    }
}

$clock = strtotime('2026-01-15T12:00:00+01:00');
$gateway = createModule('Gateway');
$cfg = createModule('Konfigurator');
IPS_ConnectInstance($cfg, $gateway);
$sites = discover($cfg);
$id = attach($gateway, $sites[0]);
$probe = new ChartFormProbe($id);
$items = chartItems($id);
$chart = chartXml($items);
checkCurrentMarker($chart, 'Now 12:00 CET · 30.00 ct/kWh', 318, 28);
check($items['PriceChart']['width'] === '100%' && count($chart->g) === 2, 'Two responsive day panels');
check((string) $chart->g[0]->text[0] === 'Today · 15.01.2026' && (string) $chart->g[1]->text[0] === 'Tomorrow · 16.01.2026', 'Berlin dates');
check((float) $chart->g[0]->rect['x'] === 323.5 && (float) $chart->g[0]->rect['width'] === 11.0 && !isset($chart->g[1]->rect), 'Initial noon highlight');
check($items['PlanResult']['caption'] === OEPOWER_PreviewPlan($id, '12:00', '13:15', 30, 2, ''), 'Default preview matches text API');
check(OEPOWER_ShowPlan($id, '23:00', '01:00', 30, 2, '') === OEPOWER_PreviewPlan($id, '23:00', '01:00', 30, 2, ''), 'Button API and text API agree');

$probe->translations = json_decode(file_get_contents(__DIR__ . '/../Strom/locale.json'), true)['translations']['de'];
$clock += 899;
$probe->ShowPlan('12:00', '13:15', 30, 2, '');
checkCurrentMarker(chartXml($probe->fields), 'Aktuell 12:14 CET · 30,00 ct/kWh', 323.494, 28);
++$clock;
$probe->ShowPlan('23:00', '01:00', 30, 2, '6');
$chart = chartXml($probe->fields);
checkCurrentMarker($chart, 'Aktuell 12:15 CET · 12,00 ct/kWh', 323.5, 78.4);
check(str_contains($chart->asXML(), 'Heute') && str_contains($chart->asXML(), 'Morgen') && str_contains((string) $chart->title, '0,05 €'), 'German price chart');
foreach ([['23:45–24:00', 576.5], ['00:00–00:15', 54.0]] as $i => [$span, $left]) {
    $panel = $chart->g[$i];
    check(str_contains($panel->asXML(), $span) && (float) $panel->rect['x'] === $left && (float) $panel->rect['width'] === 5.5, 'Exact midnight split ' . $span);
    check((string) $panel->rect['fill'] === '#00b879', 'Colored highlight');
}
$probe->ShowPlan('+1 12:31', '13:15', 1, 2, '');
$chart = chartXml($probe->fields);
check(!isset($chart->g[0]->rect) && str_contains($chart->g[1]->asXML(), '12:31–12:32') && (float) $chart->g[1]->rect['width'] < 1, 'Partial quarter and short run tomorrow');
foreach (['5', 'invalid'] as $limit) {
    $probe->ShowPlan('23:00', '01:00', 30, 2, $limit);
    $chart = chartXml($probe->fields);
    check(count($chart->g) === 2 && !str_contains($chart->asXML(), 'class="window"'), 'No stale highlight on failed plan');
    checkCurrentMarker($chart, 'Aktuell 12:15 CET · 12,00 ct/kWh', 323.5, 78.4);
}

foreach (['2026-03-29' => 23, '2026-10-25' => 25] as $date => $hours) {
    $clock = strtotime($date . 'T00:00:00Z');
    $probe->ShowPlan('00:00', '04:00', ($hours - 20) * 60, 2, '');
    $chart = chartXml($probe->fields);
    check(str_contains($chart->g[0]->asXML(), $hours . ' h') && (float) $chart->g[0]->rect['width'] === round(528 * ($hours - 20) / $hours, 3), 'Elapsed-time geometry on ' . $date);
}
foreach (['+02:00' => [2.5, 'CEST'], '+01:00' => [3.5, 'CET']] as $offset => [$elapsed, $zone]) {
    $clock = strtotime('2026-10-25T02:30:00' . $offset);
    $probe->ShowPlan('+1 12:00', '13:15', 30, 2, '');
    $chart = chartXml($probe->fields);
    check((float) $chart->g[0]->g[1]->line['x1'] === round(54 + 528 * $elapsed / 25, 3) && str_contains((string) $chart->desc, '02:30 ' . $zone), 'Distinct autumn hour ' . $zone);
}
$clock = strtotime('2026-12-31T23:59:59+01:00');
$probe->ShowPlan('23:00', '01:00', 30, 2, '');
checkCurrentMarker(chartXml($probe->fields), 'Aktuell 23:59 CET · 6,00 ct/kWh', 581.994, 95.2);
check(str_contains(chartXml($probe->fields)->g[1]->asXML(), '01.01.2027'), 'Next year');
++$clock;
$probe->ShowPlan('23:00', '01:00', 30, 2, '');
check(str_contains(chartXml($probe->fields)->g[1]->asXML(), '02.01.2027'), 'Recalculate after rollover');
checkCurrentMarker(chartXml($probe->fields), 'Aktuell 00:00 CET · 4,00 ct/kWh', 54, 97.07);

IPS_SetProperty($gateway, 'ReplayExample', true);
IPS_ApplyChanges($gateway);
$chart = chartXml(chartItems($id));
check(count($chart->g) === 1 && (float) $chart->g[0]->rect['width'] === 211.2, 'Only the actual 75-minute replay');
checkCurrentMarker($chart, 'Now 12:00 CET · 30.00 ct/kWh', 54, 0);
$clock += 1800;
checkCurrentMarker(chartXml(chartItems($id)), 'Now 12:30 CET · 8.00 ct/kWh', 265.2, 82.13);
$clock += 2700;
$probe->ShowPlan('12:00', '13:15', 30, 2, '');
check(!$probe->fields['PriceChart']['visible'] && !chartItems($id)['PriceChart']['visible'], 'Expired replay hides chart');
IPS_DisconnectInstance($id);
check(!chartItems($id)['PriceChart']['visible'], 'No chart without gateway');

$data = ['now' => $clock, 'replay' => false, 'rows' => [
    ['start' => $clock, 'end' => $clock + 900, 'price' => -2],
    ['start' => $clock + 900, 'end' => $clock + 1800, 'price' => 0],
    ['start' => $clock + 2700, 'end' => $clock + 3600, 'price' => 2]
]];
$labels = ['today' => '<Today>', 'tomorrow' => 'Tomorrow', 'now' => 'Now', 'missing' => 'No price', 'decimal' => '.'];
$svg = PriceChart::render($data, null, 'A & B', $labels);
$chart = simplexml_load_string($svg, SimpleXMLElement::class, LIBXML_NONET);
$curve = $chart->xpath('//*[@class="prices"]')[0];
check(substr_count((string) $curve['d'], 'M') === 2 && str_contains((string) $curve['d'], 'V56H'), 'Negative and zero prices with a visible gap');
check((string) $chart->title === 'A & B' && str_contains($svg, '&lt;Today&gt;'), 'XML safe labels');
foreach ([['-2.00 ct/kWh', 112], ['0.00 ct/kWh', 56], ['No price', null]] as $i => [$price, $level]) {
    $data['now'] = $clock + $i * 900;
    $chart = simplexml_load_string(PriceChart::render($data, null, '', $labels), SimpleXMLElement::class, LIBXML_NONET);
    checkCurrentMarker($chart, 'Now ' . gmdate('H:i', $data['now'] + 3600) . ' CET · ' . $price, 81.5 + 5.5 * $i, $level);
}
echo "Price chart, form updates, replay, gaps and DST passed\n";
