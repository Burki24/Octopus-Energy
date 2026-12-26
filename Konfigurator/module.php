<?php

declare(strict_types=1);

use Burki24\Octopus\Connection;
use Burki24\SymconModuleHelper\ConfigurationFormHelper;

require_once __DIR__ . '/../libs/Connection.php';
require_once __DIR__ . '/../libs/helper/ConfigurationFormHelper.php';

class OctopusDemoConfigurator extends IPSModuleStrict
{
    use Connection;
    use ConfigurationFormHelper;

    private const ELECTRICITY = '{867E49F3-D2F9-442F-8C38-33BBCC978A98}';

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->SetStatus($this->HasParent() ? IS_ACTIVE : 201);
    }

    public function GetConfigurationForm(): string
    {
        $form = $this->LoadConfigurationForm();
        $reply = $this->request(['operation' => 'discover']);
        $sites = $reply['sites'] ?? [];
        $this->SetStatus(isset($reply['issue']) ? 201 : IS_ACTIVE);
        if ($sites === []) {
            $form['elements'][] = [
                'type'    => 'Label',
                'caption' => isset($reply['issue']) ? 'Check the demo gateway connection.' : 'No electricity locations found.'
            ];
        }
        $existing = [];
        foreach (IPS_GetInstanceListByModuleID(self::ELECTRICITY) as $id) {
            if (IPS_GetInstance($id)['ConnectionID'] === $this->GetParentID()) {
                $existing[IPS_GetProperty($id, 'Account')][IPS_GetProperty($id, 'Location')] = $id;
            }
        }
        foreach ($sites as $site) {
            $account = $site['account'];
            $location = $site['location'];
            $row = [
                'name'     => $site['name'],
                'account'  => $account,
                'location' => $location,
                'contract' => $site['contract'] ?? $this->Translate(match ($site['issue']) {
                    'ambiguous' => 'Multiple contracts',
                    'expired'   => 'No active contract',
                    default     => 'Invalid prices'
                }),
                'instanceID' => $existing[$account][$location] ?? 0
            ];
            if (!isset($site['issue'])) {
                $row['create'] = [
                    'moduleID'      => self::ELECTRICITY,
                    'name'          => 'Demo · ' . $site['name'] . ' · ' . $account . ' / ' . $location,
                    'configuration' => ['Account' => $account, 'Location' => $location]
                ];
            }
            $form['elements'][1]['values'][] = $row;
        }
        return $this->EncodeConfigurationForm($form);
    }

    public function ReceiveData(string $JSONString): string
    {
        return '';
    }
}
