<?php

declare(strict_types=1);

namespace Burki24\Octopus;

use UnexpectedValueException;

require_once __DIR__ . '/Prices.php';

final class Tariffs
{
    /** Resolve identities before selecting the agreement. Display names may repeat. */
    public static function sites(array $data): array
    {
        $sites = [];
        foreach (self::items($data['viewer']['accounts'] ?? null) as $account) {
            $number = self::identifier($account['number'] ?? null);
            foreach (self::items($account['properties'] ?? null) as $property) {
                foreach (self::items($property['electricityMalos'] ?? null) as $malo) {
                    $id = self::identifier($malo['id'] ?? null);
                    $key = json_encode([$number, $id], JSON_THROW_ON_ERROR);
                    if (isset($sites[$key])) {
                        throw new UnexpectedValueException('Duplicate supply point');
                    }
                    $sites[$key] = [
                        'account'    => $number,
                        'location'   => $id,
                        'name'       => self::identifier($property['name'] ?? null),
                        'agreements' => self::items($malo['agreements'] ?? null)
                    ];
                }
            }
        }
        return array_values($sites);
    }

    public static function resolve(array $site, int $now): array
    {
        $active = [];
        $change = null;
        foreach ($site['agreements'] as $agreement) {
            if (($agreement['active'] ?? null) !== true) {
                continue;
            }
            [$start, $end] = self::bounds($agreement);
            foreach ([$start, $end] as $boundary) {
                if ($boundary > $now) {
                    $change = min($change ?? $boundary, $boundary);
                }
            }
            if ($start <= $now && $now < $end) {
                $active[] = $agreement;
            }
        }
        if (count($active) !== 1) {
            return ['issue' => $active === [] ? 'expired' : 'ambiguous', 'change' => $change];
        }
        $contract = $active[0];
        $end = min($change, $contract['validTo']);
        $rows = [];
        if (array_key_exists('unitRateForecast', $contract)) {
            foreach (self::items($contract['unitRateForecast']) as $period) {
                $rates = self::items($period['unitRateInformation']['rates'] ?? null);
                if (count($rates) !== 1) {
                    throw new UnexpectedValueException('Unresolved forecast');
                }
                $rows[] = self::interval($period, $rates[0], $contract['validFrom'], $end);
            }
        } else {
            $info = $contract['unitRateInformation'] ?? [];
            switch ($info['__typename'] ?? '') {
                case 'SimpleProductUnitRateInformation':
                    $rows[] = self::interval($contract, $info, $contract['validFrom'], $end);
                    break;
                case 'TimeOfUseProductUnitRateInformation':
                    foreach (self::items($info['rates'] ?? null) as $rate) {
                        $rows[] = self::interval($rate, $rate, $contract['validFrom'], $end);
                    }
                    break;
                default:
                    throw new UnexpectedValueException('Unknown tariff');
            }
        }
        return [
            'contract' => self::identifier($contract['id'] ?? null),
            'change'   => $change,
            'rows'     => (new Prices(array_filter($rows)))->rows
        ];
    }

    private static function interval(array $period, array $rate, int $from, int $to): ?array
    {
        [$start, $end] = self::bounds($period);
        $start = max($from, $start);
        $end = min($to, $end);
        $value = $rate['latestGrossUnitRateCentsPerKwh'] ?? null;
        if ($end <= $start || $value === null) {
            return null;
        }
        if (!is_numeric($value)) {
            throw new UnexpectedValueException('Invalid price');
        }
        return ['start' => $start, 'end' => $end, 'price' => (float) $value];
    }

    private static function bounds(array $row): array
    {
        $start = $row['validFrom'] ?? null;
        $end = $row['validTo'] ?? null;
        if (!is_int($start) || !is_int($end) || $end <= $start) {
            throw new UnexpectedValueException('Invalid validity');
        }
        return [$start, $end];
    }

    private static function items(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value) || !array_all($value, static fn (mixed $item): bool => is_array($item))) {
            throw new UnexpectedValueException('Incomplete list');
        }
        return $value;
    }

    private static function identifier(mixed $value): string
    {
        if (!is_string($value) || trim($value) === '') {
            throw new UnexpectedValueException('Missing identifier');
        }
        return $value;
    }
}
