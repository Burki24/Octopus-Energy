<?php

declare(strict_types=1);

use Burki24\Octopus\FixtureTransport;
use Burki24\Octopus\Simulation;
use Burki24\Octopus\Transport;

require_once __DIR__ . '/../libs/Simulation.php';

final class FakeTransport implements Transport
{
    public int $calls = 0;

    public function __construct(private readonly array $response)
    {
    }

    public function viewer(): array
    {
        ++$this->calls;
        return $this->response;
    }
}

$fixture = new FixtureTransport();
$body = json_decode($fixture->viewer()['body'], true, 64, JSON_THROW_ON_ERROR);
foreach ([
    [['status' => 503], 'http'],
    [['status' => 401], 'auth'],
    [['status' => 429, 'retryAfter' => 42], 'limit'],
    [['status' => 200, 'body' => '{'], 'invalid'],
    [['status' => 200, 'body' => '{}'], 'invalid'],
    [['status' => 200, 'body' => json_encode($body + ['errors' => [['message' => 'demo detail']]])], 'partial'],
    [['status' => 200, 'body' => '{"errors":[{"extensions":{"code":"TOKEN_EXPIRED"}}]}'], 'auth'],
    [['status' => 200, 'body' => '{"errors":[{"extensions":{"code":"RATE_LIMITED"}}]}'], 'limit']
] as [$response, $issue]) {
    $transport = new FakeTransport($response);
    $failure = Simulation::load($transport, 500, []);
    check($failure['issue'] === $issue && !isset($failure['sites']), 'Sanitized failure ' . $issue);
    check(!str_contains(json_encode($failure), 'demo detail'), 'No raw exception');
    check($failure['retry'] === 500 + ($response['retryAfter'] ?? 30), 'Retry delay');
    check(Simulation::load($transport, 529, $failure) === $failure && $transport->calls === 1, 'Backoff');
    $secondTry = Simulation::load($transport, 542, $failure);
    check($secondTry['retry'] === 602 && $transport->calls === 2, 'Backoff grows');
    check(isset(Simulation::load($fixture, 602, $secondTry)['sites']), 'Recovery');
}

$cache = Simulation::load($fixture, 500, []);
$request = ['operation' => 'prices', 'account' => 'DEMO-A', 'location' => 'M1'];
check(Simulation::reply($cache, 499, $request)['issue'] === 'invalid', 'Clock moved back');
$agreement = &$cache['sites'][0]['agreements'][0];
$agreement['unitRateForecast'][2]['unitRateInformation']['rates'][0]['latestGrossUnitRateCentsPerKwh'] = null;
$response = Simulation::reply($cache, 500, $request);
check(count($response['rows']) === 4 && $response['rows'][2]['start'] === $noon + 2700, 'Null price stays missing');
$cache['sites'][0]['agreements'][] = $agreement;
check(Simulation::reply($cache, 500, $request)['issue'] === 'ambiguous', 'Ambiguous agreement');
$cache['sites'][0]['agreements'][1]['active'] = false;
check(isset(Simulation::reply($cache, 500, $request)['rows']), 'Ignore inactive agreement');
$agreement['unitRateForecast'][0]['unitRateInformation']['rates'][0]['latestGrossUnitRateCentsPerKwh'] = false;
check(Simulation::reply($cache, 500, $request)['issue'] === 'invalid', 'Invalid price is not zero');
check(Simulation::reply($cache, 500, ['operation' => 'discover'])['sites'][1]['contract'] === 'FIXED', 'Other sites unaffected');
unset($agreement);
echo "Transport and agreement tests passed\n";
