<?php

declare(strict_types=1);

namespace Burki24\Octopus;

use Throwable;

require_once __DIR__ . '/Tariffs.php';

interface Transport
{
    /** Returns status and body, optionally retryAfter (seconds) or day (Unix timestamp of local midnight). */
    public function viewer(): array;
}

final class FixtureTransport implements Transport
{
    public function __construct(private readonly ?int $day = null)
    {
    }

    public function viewer(): array
    {
        if ($this->day !== null) {
            $path = __DIR__ . '/../tests/fixtures/daily.php';
            if (!is_readable($path)) {
                return ['status' => 404];
            }
            $generate = require $path;
            return ['status' => 200, 'day' => $this->day, 'body' => json_encode($generate($this->day), JSON_THROW_ON_ERROR)];
        }
        $path = __DIR__ . '/../tests/fixtures/viewer.json';
        return is_readable($path) ? ['status' => 200, 'body' => file_get_contents($path)] : ['status' => 404];
    }
}

final class Simulation
{
    public const START = 1768474800;
    public const REQUEST = '{2B88D396-4DBC-46E3-A528-2D2E5DD1CA33}';
    public const RESET = '{0D0F9D4A-67A1-424B-9A27-AE97B40961F2}';

    /** Keep only validated site data or a sanitized failure with a retry deadline. */
    public static function load(Transport $transport, int $clock, array $cache): array
    {
        if (($cache['retry'] ?? 0) > $clock) {
            return $cache;
        }
        $issue = 'http';
        $retry = 0;
        try {
            $result = $transport->viewer();
            $status = $result['status'];
            $retry = max(0, (int) ($result['retryAfter'] ?? 0));
            if ($status === 200) {
                $issue = 'invalid';
                $response = json_decode($result['body'], true, 64, JSON_THROW_ON_ERROR);
                if (empty($response['errors'])) {
                    $sites = Tariffs::sites($response['data'] ?? []);
                    return ['anchor' => $clock, 'sites' => $sites, 'day' => $result['day'] ?? null];
                }
                $issue = 'partial';
                foreach ($response['errors'] as $error) {
                    $issue = match ($error['extensions']['code'] ?? '') {
                        'UNAUTHENTICATED', 'TOKEN_EXPIRED' => 'auth',
                        'RATE_LIMITED'                     => 'limit',
                        default                            => $issue
                    };
                }
            } elseif ($status === 401 || $status === 403) {
                $issue = 'auth';
            } elseif ($status === 429) {
                $issue = 'limit';
            }
        } catch (Throwable) {
            // Do not expose raw responses or transport messages.
        }
        $delay = min(900, max(30, 2 * ($cache['delay'] ?? 0)));
        return ['issue' => $issue, 'delay' => $delay, 'retry' => $clock + max($delay, $retry)];
    }

    public static function reply(array $cache, int $clock, array $request): array
    {
        if (isset($cache['issue'])) {
            return ['issue' => $cache['issue']];
        }
        if (!isset($cache['anchor'], $cache['sites']) || $clock < $cache['anchor']) {
            return ['issue' => 'invalid'];
        }
        $updated = isset($cache['day']) ? $cache['anchor'] : self::START;
        $now = isset($cache['day']) ? $clock : self::START + ($clock - $cache['anchor']);
        $list = ($request['operation'] ?? '') === 'discover';
        $sites = [];
        foreach ($cache['sites'] as $site) {
            if (!$list && ($site['account'] !== ($request['account'] ?? '') || $site['location'] !== ($request['location'] ?? ''))) {
                continue;
            }
            try {
                $result = Tariffs::resolve($site, $now);
            } catch (Throwable) {
                $result = ['issue' => 'invalid'];
            }
            if (!$list && ($request['operation'] ?? '') === 'prices') {
                return $result + ['now' => $now, 'updated' => $updated, 'replay' => !isset($cache['day'])];
            }
            unset($site['agreements'], $result['rows']);
            $sites[] = $site + $result;
        }
        return $list ? ['sites' => $sites] : ['issue' => 'unknown'];
    }
}
