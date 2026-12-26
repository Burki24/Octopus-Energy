<?php

declare(strict_types=1);

use Burki24\Octopus\Clock;
use Burki24\Octopus\Connection;
use Burki24\Octopus\Planner;
use Burki24\Octopus\Prices;
use Burki24\Octopus\Simulation;
use Burki24\SymconModuleHelper\VariablePresentationHelper;

require_once __DIR__ . '/../libs/Clock.php';
require_once __DIR__ . '/../libs/Connection.php';
require_once __DIR__ . '/../libs/Planner.php';
require_once __DIR__ . '/../libs/helper/VariablePresentationHelper.php';

class OctopusDemoElectricity extends IPSModuleStrict
{
    use Clock;
    use Connection;
    use VariablePresentationHelper;

    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString('Account', '');
        $this->RegisterPropertyString('Location', '');
        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $this->RegisterTimer('PriceChange', 0, 'OEPOWER_Update($_IPS["TARGET"]);');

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
