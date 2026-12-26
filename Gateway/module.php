<?php

declare(strict_types=1);

use Burki24\Octopus\Clock;
use Burki24\Octopus\FixtureTransport;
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
        $this->RegisterPersistentJsonCache(self::CACHE);
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->snapshot(false);
    }

    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($Ident !== 'RestartDemo') {
            throw new InvalidArgumentException('Unknown action');
        }
        $this->snapshot(true);
        $this->SendDataToChildren($this->EncodeDataFlowMessage(Simulation::RESET, ['event' => 'restart']));
    }

    public function ForwardData(string $JSONString): string
    {
        try {
            $request = $this->DecodeDataFlowMessage($JSONString, Simulation::REQUEST);
            $result = Simulation::reply($this->snapshot(false), $this->getTime(), $request);
        } catch (Throwable) {
            $result = ['issue' => 'invalid'];
        }
        return $this->EncodeDataFlowMessage(Simulation::RESET, $result);
    }

    private function snapshot(bool $restart): array
    {
        try {
            $cache = $this->ReadPersistentJsonCache(self::CACHE);
        } catch (UnexpectedValueException) {
            $cache = [];
        }
        if ($restart || !isset($cache['sites'], $cache['anchor'])) {
            $cache = Simulation::load(new FixtureTransport(), $this->getTime(), $cache);
            $this->WritePersistentJsonCache(self::CACHE, $cache);
        }
        $status = self::ERRORS[$cache['issue'] ?? ''] ?? IS_ACTIVE;
        $this->SetStatus($status);
        return $cache;
    }
}
