<?php

declare(strict_types=1);

namespace Burki24\Octopus;

use Burki24\SymconModuleHelper\DataFlowHelper;
use Burki24\SymconModuleHelper\ParentConnectionHelper;
use Throwable;

require_once __DIR__ . '/Simulation.php';
require_once __DIR__ . '/helper/DataFlowHelper.php';
require_once __DIR__ . '/helper/ParentConnectionHelper.php';

trait Connection
{
    use DataFlowHelper;
    use ParentConnectionHelper;

    protected function request(array $payload): array
    {
        if (!$this->HasParent()) {
            return ['issue' => 'gateway'];
        }
        try {
            $reply = $this->SendDataToParent($this->EncodeDataFlowMessage(Simulation::REQUEST, $payload));
            return $this->DecodeDataFlowMessage($reply, Simulation::RESET);
        } catch (Throwable) {
            return ['issue' => 'gateway'];
        }
    }
}
