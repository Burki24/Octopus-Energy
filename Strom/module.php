<?php

declare(strict_types=1);

use Burki24\Octopus\Clock;
use Burki24\Octopus\Connection;
use Burki24\Octopus\Planner;
use Burki24\Octopus\PriceChart;
use Burki24\Octopus\Prices;
use Burki24\Octopus\Simulation;
use Burki24\SymconModuleHelper\ConfigurationFormHelper;
use Burki24\SymconModuleHelper\SVGPreviewHelper;
use Burki24\SymconModuleHelper\VariablePresentationHelper;

require_once __DIR__ . '/../libs/Clock.php';
require_once __DIR__ . '/../libs/Connection.php';
require_once __DIR__ . '/../libs/Planner.php';
require_once __DIR__ . '/PriceChart.php';
require_once __DIR__ . '/../libs/helper/ConfigurationFormHelper.php';
require_once __DIR__ . '/../libs/helper/VariablePresentationHelper.php';

class OctopusDemoElectricity extends IPSModuleStrict
{
    use Clock;
    use ConfigurationFormHelper;
    use Connection;
    use VariablePresentationHelper;

    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString('Account', '');
        $this->RegisterPropertyString('Location', '');
        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $this->RegisterTimer('PriceChange', 0, 'OEPOWER_Update($_IPS["TARGET"]);');
        $this->RegisterTimer('PlannerMinute', 0, 'IPS_RequestAction($_IPS["TARGET"], "RefreshPlanner", true);');

        $rate = $this->DecimalPresentation('ct/kWh', 2);
        $available = $this->BooleanPresentation($this->Translate('Yes'), $this->Translate('No'));
        $this->RegisterVariableBoolean('DataValid', $this->Translate('Demo · Current price valid'), $available, 1);
        $this->RegisterVariableFloat('CurrentPrice', $this->Translate('Demo · Current price'), $rate, 2);
        $this->RegisterVariableInteger('ValidUntil', $this->Translate('Demo · Valid until'), $this->DateTimePresentation(), 3);
        $this->RegisterVariableBoolean('NextAvailable', $this->Translate('Demo · Next price available'), $available, 4);
        $this->RegisterVariableFloat('NextPrice', $this->Translate('Demo · Next price'), $rate, 5);
        $this->RegisterVariableBoolean('TomorrowAvailable', $this->Translate('Demo · Tomorrow complete'), $available, 6);
        $this->RegisterVariableInteger('LastUpdate', $this->Translate('Demo · Data loaded'), $this->DateTimePresentation(), 7);
        $this->RegisterVariableString('MarketData', $this->Translate('Demo · Price intervals'), $this->TextPresentation(true), 8);
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->Update();
        $this->wakePlanner();
    }

    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        if ($Message === IPS_KERNELSTARTED) {
            $this->Update();
        }
    }

    public function ReceiveData(string $JSONString): string
    {
        $event = $this->DecodeDataFlowMessage($JSONString, Simulation::RESET);
        if (($event['event'] ?? '') === 'restart') {
            $this->SetTimerInterval('PriceChange', 1);
            $this->wakePlanner();
        }
        return '';
    }

    /** Recheck the simulated instant, including after a kernel restart. */
    public function Update(): void
    {
        $data = $this->source();
        $issue = $data['issue'] ?? '';
        $prices = new Prices($data['rows'] ?? []);
        $now = $data['now'] ?? 0;
        $state = $prices->at($now);
        $valid = $state['current'] !== null;
        $this->publish('CurrentPrice', $state['current']);
        $this->publish('ValidUntil', $state['until']);
        $this->publish('NextPrice', $state['next']);
        $this->publish('LastUpdate', $data['updated'] ?? null);
        $this->SetValue('DataValid', $valid);
        $this->SetValue('NextAvailable', $state['next'] !== null);
        $this->SetValue('TomorrowAvailable', $state['tomorrow']);
        $this->SetValue('MarketData', json_encode($prices->rows, JSON_THROW_ON_ERROR));

        $this->SetStatus(match ($issue) {
            'gateway', 'unknown' => 201,
            'ambiguous'          => 202,
            'expired'            => 203,
            ''                   => !$valid ? 204 : ($state['gap'] ? 205 : IS_ACTIVE),
            default              => 206
        });
        $change = $state['change'] ?? $data['change'] ?? null;
        if ($change !== null) {
            [, $midnight] = Prices::day($now);
            $ms = max(1, (min($midnight, $change) - $now) * 1000);
        } else {
            $ms = in_array($issue, ['expired', 'unknown'], true) ? 0 : 30000;
        }
        $this->SetTimerInterval('PriceChange', $ms);
    }

    /** Calculate one hypothetical constant-load run. No switching output. */
    public function Plan(string $Request): string
    {
        try {
            $input = json_decode($Request, true, 8, JSON_THROW_ON_ERROR);
            $data = $this->source();
            if (isset($data['issue'])) {
                return json_encode(['simulation' => true, 'issue' => $data['issue']], JSON_THROW_ON_ERROR);
            }
            $plan = Planner::best(
                new Prices($data['rows']),
                $input['earliest'] ?? null,
                $input['latest'] ?? null,
                $input['seconds'] ?? null,
                $input['powerKW'] ?? null,
                $input['maxPrice'] ?? null
            );
            return json_encode(['simulation' => true, 'plan' => $plan], JSON_THROW_ON_ERROR);
        } catch (InvalidArgumentException | TypeError | JsonException) {
            return '{"simulation":true,"issue":"parameters"}';
        }
    }

    public function GetConfigurationForm(): string
    {
        $form = $this->LoadConfigurationForm();
        foreach ($form['actions'] as $index => $panel) {
            if (($panel['name'] ?? '') !== 'PricePlanner') {
                continue;
            }
            $defaults = array_column($panel['items'], 'value', 'name');
            $this->SetBuffer('PlannerOpen', ($panel['expanded'] ?? false) ? '1' : '0');
            [$text, $svg] = $this->chartPreview(
                ($defaults['PlanDay'] === 1 ? '+1 ' : '') . $defaults['PlanStart'],
                $defaults['PlanEnd'],
                $defaults['PlanMinutes'],
                $defaults['PlanPower'],
                $defaults['PlanLimit']
            );
            foreach ($panel['items'] as $key => $item) {
                if (($item['name'] ?? '') === 'PlanResult') {
                    $form['actions'][$index]['items'][$key]['caption'] = $text;
                }
            }
            $form['actions'][$index]['items'] = $this->SetFormFieldVisibility($form['actions'][$index]['items'], ['PriceChart'], $svg !== '');
            if ($svg !== '') {
                $form = SVGPreviewHelper::withImage($form, 'PriceChart', $svg);
            }
            break;
        }
        return $this->EncodeConfigurationForm($form);
    }

    /** Read-only text preview. Prefix the start with "+1 " to select tomorrow. */
    public function PreviewPlan(string $Start, string $End, int $Minutes, float $PowerKW, string $Limit): string
    {
        return $this->calculatePreview($this->source(), $Start, $End, $Minutes, $PowerKW, $Limit)[0];
    }

    /** Refresh the open form without reloading or saving the user's inputs. */
    public function ShowPlan(string $Start, string $End, int $Minutes, float $PowerKW, string $Limit): string
    {
        [$text, $svg] = $this->chartPreview($Start, $End, $Minutes, $PowerKW, $Limit);
        $this->updateChartFields($text, $svg);
        return $text;
    }

    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($Ident === 'TogglePlanner') {
            $this->SetBuffer('PlannerOpen', $this->GetBuffer('PlannerOpen') === '1' ? '0' : '1');
        } elseif ($Ident !== 'RefreshPlanner') {
            throw new InvalidArgumentException('Unknown action');
        }
        $state = $this->GetBuffer('PlannerPreview');
        if ($this->GetBuffer('PlannerOpen') !== '1' || $state === '') {
            $this->SetTimerInterval('PlannerMinute', 0);
            return;
        }
        $preview = json_decode($state, true, 8, JSON_THROW_ON_ERROR);
        $data = $this->source();
        $this->schedulePlannerMinute($data);

        // Keep the absolute run, including its remaining portion after midnight.
        // Only a different tariff, demo mode or connection needs a new result.
        if ($preview['scope'] !== $this->previewScope($data)) {
            [$text, $svg] = $this->prepareChart($data, $preview['inputs']);
            $this->updateChartFields($text, $svg);
            return;
        }
        $svg = $this->renderChart($data, $preview['plan'], $preview['text']);
        $this->updateChartFields($preview['text'], $svg, true);
    }

    private function wakePlanner(): void
    {
        if ($this->GetBuffer('PlannerOpen') === '1') {
            $this->SetTimerInterval('PlannerMinute', 1);
        }
    }

    private function schedulePlannerMinute(array $data): void
    {
        if ($this->GetBuffer('PlannerOpen') !== '1') {
            return;
        }
        $interval = isset($data['now']) ? (60 - $data['now'] % 60) * 1000 : 60000;
        if (in_array($data['issue'] ?? '', ['expired', 'unknown', 'gateway'], true)) {
            $interval = 0;
        }
        $this->SetTimerInterval('PlannerMinute', $interval);
    }

    private function updateChartFields(string $text, string $svg, bool $imageOnly = false): void
    {
        if (!$imageOnly) {
            $this->UpdateFormField('PlanResult', 'caption', $text);
        }
        $visible = $svg !== '';
        if ($visible && !$this->UpdateFormField('PriceChart', 'image', SVGPreviewHelper::dataUri($svg))) {
            $visible = false;
            $this->SetTimerInterval('PlannerMinute', 0);
        }
        if (!$imageOnly || !$visible) {
            $this->UpdateFormField('PriceChart', 'visible', $visible);
        }
    }

    private function previewScope(array $data): array
    {
        return [
            $this->GetParentID(),
            $this->ReadPropertyString('Account'),
            $this->ReadPropertyString('Location'),
            $data['replay'] ?? null,
            $data['contract'] ?? null,
            $data['issue'] ?? null,
            !empty($data['rows'])
        ];
    }

    private function chartPreview(string $start, string $end, int $minutes, float $power, string $limit): array
    {
        $data = $this->source();
        $this->schedulePlannerMinute($data);
        return $this->prepareChart($data, [$start, $end, $minutes, is_finite($power) ? $power : 0, $limit]);
    }

    private function prepareChart(array $data, array $inputs): array
    {
        [$text, $plan] = $this->calculatePreview($data, ...$inputs);
        if ($this->GetBuffer('PlannerOpen') !== '') {
            $scope = $this->previewScope($data);
            $this->SetBuffer('PlannerPreview', json_encode(compact('scope', 'inputs', 'text', 'plan'), JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
        }
        return [$text, $this->renderChart($data, $plan, $text)];
    }

    private function renderChart(array $data, ?array $plan, string $text): string
    {
        return PriceChart::render($data, $plan, $text, [
            'today'    => $this->Translate('Today'),
            'tomorrow' => $this->Translate('Tomorrow'),
            'now'      => $this->Translate('Now'),
            'missing'  => $this->Translate('No price'),
            'decimal'  => $this->Translate('.')
        ]);
    }

    /** @return array{string, ?array} Localized result and the exact run to highlight, if any. */
    private function calculatePreview(array $data, string $Start, string $End, int $Minutes, float $PowerKW, string $Limit): array
    {
        if (isset($data['issue'])) {
            $message = match ($data['issue']) {
                'gateway', 'unknown' => $this->Translate('Check the demo gateway and location IDs'),
                'ambiguous'          => $this->Translate('Multiple active contracts'),
                'expired'            => $this->Translate('No active contract. Restart the simulation in the gateway.'),
                default              => $this->Translate('Check simulation data in the gateway')
            };
            return [$message, null];
        }
        $day = (new DateTimeImmutable('@' . $data['now']))->setTimezone(new DateTimeZone('Europe/Berlin'))->setTime(0, 0);
        $window = $this->planningWindow($day, trim($Start), trim($End));
        if (is_string($window)) {
            return [$window, null];
        }
        [$from, $to] = $window;
        if ($Minutes < 1 || $Minutes > intdiv($to - $from, 60)) {
            return [$this->Translate('Choose a positive duration that fits in the selected window.'), null];
        }
        if (!is_finite($PowerKW) || $PowerKW <= 0) {
            return [$this->Translate('Enter a positive power in kW.'), null];
        }
        $limit = str_replace(',', '.', trim($Limit));
        if ($limit !== '' && (!preg_match('/^[+-]?[0-9]+(?:\.[0-9]+)?$/D', $limit) || !is_finite((float) $limit))) {
            return [$this->Translate('Enter a number for the price limit or leave it blank.'), null];
        }
        $cap = $limit === '' ? null : (float) $limit;
        $prices = new Prices($data['rows']);
        $seconds = $Minutes * 60;
        $plan = Planner::best($prices, $from, $to, $seconds, $PowerKW, $cap);
        if ($plan === null) {
            if ($cap !== null && Planner::best($prices, $from, $to, $seconds, $PowerKW) !== null) {
                return [$this->Translate('No complete window meets the price limit.'), null];
            }
            return [$this->Translate('No complete window has price data for the entire duration.'), null];
        }
        $energy = $PowerKW * ($Minutes / 60);
        if (!is_finite($energy) || !is_finite($plan['costEUR'])) {
            return [$this->Translate('Enter a smaller power in kW.'), null];
        }
        return [$this->formatPreview($day, $plan, $energy), $plan];
    }

    private function planningWindow(DateTimeImmutable $day, string $start, string $end): array|string
    {
        $tomorrow = str_starts_with($start, '+1 ');
        if ($tomorrow) {
            $day = $day->modify('+1 day');
            $start = trim(substr($start, 3));
        }
        $pattern = '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D';
        if (!preg_match($pattern, $start) || ($end !== '24:00' && !preg_match($pattern, $end))) {
            return $this->Translate('Enter both times in HH:MM format.');
        }
        if ($start === $end) {
            return $this->Translate('Choose a different start and end time.');
        }
        if ($tomorrow && $end < $start && $end !== '00:00') {
            return $this->Translate('The forecast ends at midnight after tomorrow.');
        }
        $overnight = $end < $start || $end === '24:00';
        $lastDay = $overnight ? $day->modify('+1 day') : $day;
        $times = [];
        foreach ([[$day, $start], [$lastDay, $end === '24:00' ? '00:00' : $end]] as [$date, $time]) {
            [$hour, $minute] = explode(':', $time);
            $local = $date->setTime((int) $hour, (int) $minute);
            $timestamp = $local->getTimestamp();
            // Berlin skips one hour in March and repeats one hour in October.
            if ($local->format('H:i') !== $time
                || $local->setTimestamp($timestamp - 3600)->format('H:i') === $time
                || $local->setTimestamp($timestamp + 3600)->format('H:i') === $time) {
                return $this->Translate('Choose an unambiguous time outside the daylight saving change.');
            }
            $times[] = $timestamp;
        }
        return $times;
    }

    private function formatPreview(DateTimeImmutable $day, array $plan, float $energy): string
    {
        $format = function (float $value): string
        {
            // Keep two significant digits for small non-zero amounts.
            $digits = $value != 0 && abs($value) < 0.01 ? 1 - (int) floor(log10(abs($value))) : 2;
            return number_format($value, $digits, $this->Translate('.'), '');
        };
        return implode("\n", [
            sprintf(
                $this->Translate('Simulation · %s–%s (Berlin)'),
                $day->setTimestamp($plan['start'])->format('d.m.Y H:i T'),
                $day->setTimestamp($plan['end'])->format('d.m.Y H:i T')
            ),
            $this->Translate('Energy') . ' · ' . $format($energy) . ' kWh',
            $this->Translate('Average price') . ' · ' . $format($plan['average']) . ' ct/kWh',
            $this->Translate('Energy cost') . ' · ' . $format($plan['costEUR']) . ' €'
        ]);
    }

    private function source(): array
    {
        if (IPS_GetKernelRunlevel() !== KR_READY) {
            return ['issue' => 'gateway'];
        }
        $account = trim($this->ReadPropertyString('Account'));
        $location = trim($this->ReadPropertyString('Location'));
        if ($account === '' || $location === '') {
            return ['issue' => 'unknown'];
        }
        return $this->request(['operation' => 'prices', 'account' => $account, 'location' => $location]);
    }

    private function publish(string $ident, int|float|null $value): void
    {
        if ($value !== null) {
            $this->SetValue($ident, $value);
        }
        IPS_SetHidden($this->GetIDForIdent($ident), $value === null);
    }
}
