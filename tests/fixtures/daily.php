<?php

declare(strict_types=1);

use Burki24\Octopus\Prices;

// Synthetic viewer response. Walk elapsed quarters so both occurrences of 02:00 survive in October.
return static function (int $start): array
{
    [, $tomorrow] = Prices::day($start);
    [, $end] = Prices::day($tomorrow);
    $berlin = (new DateTimeImmutable('@' . $start))->setTimezone(new DateTimeZone('Europe/Berlin'));
    $forecast = [];
    $rates = [];
    // Fixed quarters for the midnight run and the original midday example.
    $examples = [0 => 4, 48 => 30, 49 => 12, 50 => 8, 51 => 24, 52 => 16, 95 => 6];
    foreach ([[$start, $tomorrow], [$tomorrow, $end]] as [$from, $to]) {
        $day = $berlin->setTimestamp($from);
        $morning = $day->setTime(6, 0)->getTimestamp();
        $evening = $day->setTime(22, 0)->getTimestamp();
        foreach ([[$from, $morning, '18'], [$morning, $evening, '28.75'], [$evening, $to, '18']] as [$a, $b, $rate]) {
            $rates[] = ['validFrom' => $a, 'validTo' => $b, 'latestGrossUnitRateCentsPerKwh' => $rate];
        }

        // Derive prices from the actual date, independent of its position in the forecast.
        $offset = (int) $day->format('z') % 5;
        for ($time = $from; $time < $to; $time += 900) {
            $local = $day->setTimestamp($time);
            $hour = (int) $local->format('G');
            $quarter = intdiv((int) $local->format('i'), 15);
            $base = $hour < 6 || $hour >= 22 ? 15 : 25;
            $price = $examples[$hour * 4 + $quarter] ?? ($base + $offset + $quarter);
            $forecast[] = [
                'validFrom'           => $time,
                'validTo'             => $time + 900,
                'unitRateInformation' => [
                    '__typename' => 'TimeOfUseProductUnitRateInformation',
                    'rates'      => [['latestGrossUnitRateCentsPerKwh' => (string) $price]]
                ]
            ];
        }
    }

    $validity = ['active' => true, 'validFrom' => $start, 'validTo' => $end];
    $dynamic = $validity + ['id' => 'DYNAMIC', 'unitRateForecast' => $forecast];
    $tiered = $validity + ['id' => 'TOU', 'unitRateInformation' => [
        '__typename' => 'TimeOfUseProductUnitRateInformation',
        'rates'      => $rates
    ]];
    $fixed = $validity + ['id' => 'FIXED-B', 'unitRateInformation' => [
        '__typename'                     => 'SimpleProductUnitRateInformation',
        'latestGrossUnitRateCentsPerKwh' => '33'
    ]];
    return ['data' => ['viewer' => ['accounts' => [
        ['number' => 'DEMO-A', 'properties' => [['name' => 'Demo Haus', 'electricityMalos' => [
            ['id' => 'M1', 'agreements' => [$dynamic]],
            ['id' => 'M2', 'agreements' => [$tiered]]
        ]]]],
        ['number' => 'DEMO-B', 'properties' => [['name' => 'Demo Haus', 'electricityMalos' => [
            ['id' => 'M1', 'agreements' => [$fixed]]
        ]]]]
    ]]]];
};
