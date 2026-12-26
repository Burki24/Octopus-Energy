<?php

declare(strict_types=1);

use Burki24\Octopus\Clock;
use Burki24\Octopus\FixtureTransport;
use Burki24\Octopus\Prices;
use Burki24\Octopus\Simulation;
use Burki24\SymconModuleHelper\DataFlowHelper;
use Burki24\SymconModuleHelper\PersistentJsonCacheHelper;

require_once __DIR__ . '/../libs/Clock.php';
require_once __DIR__ . '/../libs/Simulation.php';
require_once __DIR__ . '/../libs/helper/DataFlowHelper.php';
require_once __DIR__ . '/../libs/helper/PersistentJsonCacheHelper.php';

class OctopusDemoGateway extends IPSModuleStrict
{
    use Clock;
    use DataFlowHelper;
    use PersistentJsonCacheHelper;

    private const CACHE = 'SimulationV1';
    private const ERRORS = ['http' => 201, 'auth' => 202, 'limit' => 203, 'partial' => 204, 'invalid' => 205];

    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyBoolean('ReplayExample', false);
        $this->RegisterPersistentJsonCache(self::CACHE);
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->snapshot($this->getTime());
    }

    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($Ident !== 'RestartDemo') {
            throw new InvalidArgumentException('Unknown action');
        }
        $this->snapshot($this->getTime(), true);
    }

    public function ForwardData(string $JSONString): string
    {
        try {
            $request = $this->DecodeDataFlowMessage($JSONString, Simulation::REQUEST);
            $clock = $this->getTime();
            $result = Simulation::reply($this->snapshot($clock), $clock, $request);
        } catch (Throwable) {
            $result = ['issue' => 'invalid'];
        }
        return $this->EncodeDataFlowMessage(Simulation::RESET, $result);
    }

    private function snapshot(int $clock, bool $restart = false): array
    {
        try {
            $cache = $this->ReadPersistentJsonCache(self::CACHE);
        } catch (UnexpectedValueException) {
            $cache = [];
        }
        $day = $this->ReadPropertyBoolean('ReplayExample') ? null : Prices::day($clock)[0];
        $modeChanged = isset($cache['anchor']) && isset($cache['day']) !== ($day !== null);
        if ($restart || !isset($cache['sites'], $cache['anchor']) || ($cache['day'] ?? null) !== $day) {
            $cache = Simulation::load(new FixtureTransport($day), $clock, $cache);
            $this->WritePersistentJsonCache(self::CACHE, $cache);
        }
        $status = self::ERRORS[$cache['issue'] ?? ''] ?? IS_ACTIVE;
        $this->SetStatus($status);
        if ($restart || $modeChanged) {
            $this->SendDataToChildren($this->EncodeDataFlowMessage(Simulation::RESET, ['event' => 'restart']));
        }
        return $cache;
    }
}
