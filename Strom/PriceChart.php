<?php

declare(strict_types=1);

namespace Burki24\Octopus;

use Burki24\SymconModuleHelper\SVGPreviewHelper;
use DateTimeImmutable;
use DateTimeZone;

require_once __DIR__ . '/../libs/Prices.php';
require_once __DIR__ . '/../libs/Simulation.php';
require_once __DIR__ . '/../libs/helper/SVGPreviewHelper.php';

/** A shared price scale with a separate elapsed-time axis for each Berlin day. */
final class PriceChart
{
    private const LEFT = 54;
    private const WIDTH = 528;
    private const HEIGHT = 112;
    private const PANEL = 204;
    private const CURRENT_ROW = 38;

    public static function render(array $data, ?array $plan, string $summary, array $labels): string
    {
        $rows = $data['rows'] ?? [];
        if ($rows === []) {
            return '';
        }
        $date = (new DateTimeImmutable('@' . $data['now']))->setTimezone(new DateTimeZone('Europe/Berlin'));
        [$start, $middle] = Prices::day($data['now']);
        [, $end] = Prices::day($middle);
        $panels = [[$start, $middle, $labels['today']], [$middle, $end, $labels['tomorrow']]];
        if ($data['replay']) {
            $panels = [[Simulation::START, Simulation::START + 75 * 60, $labels['today']]];
        }

        $current = (new Prices($rows))->at($data['now'])['current'];
        $priceText = $current === null ? $labels['missing'] : number_format($current, 2, $labels['decimal'], '') . ' ct/kWh';
        $reading = SVGPreviewHelper::escape($labels['now'] . ' ' . $date->format('H:i T') . ' · ' . $priceText);
        $prices = array_column($rows, 'price');
        $low = min(0, min($prices));
        $high = max(0, max($prices));
        $step = max(1, ceil(($high - $low) / 4));
        if ($step > 5) {
            $step = ceil($step / 5) * 5;
        }
        $low = floor($low / $step) * $step;
        $high = max($low + $step, ceil($high / $step) * $step);
        $y = static fn (float $price): float => round(self::HEIGHT * ($high - $price) / ($high - $low), 2);

        $height = count($panels) * self::PANEL + self::CURRENT_ROW;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 608 ' . $height . '" role="img" font-family="Arial, sans-serif" font-size="17" fill="#33485c">'
            . '<title>' . SVGPreviewHelper::escape($summary) . '</title>'
            . '<desc>' . $reading . '</desc>'
            . '<rect width="100%" height="100%" fill="#f8fafc"/>';
        foreach ($panels as $i => [$from, $to, $label]) {
            $day = $date->setTimestamp($from);
            $x = static fn (int $time): float => round(self::LEFT + self::WIDTH * ($time - $from) / ($to - $from), 3);
            $hours = ($to - $from) / 3600;
            $duration = !$data['replay'] && $hours != 24 ? ' · ' . $hours . ' h' : '';
            $nowInPanel = $from <= $data['now'] && $data['now'] < $to;
            $heading = -25 - ($nowInPanel ? self::CURRENT_ROW : 0);
            $svg .= '<g transform="translate(0 ' . (54 + self::CURRENT_ROW + $i * self::PANEL) . ')">'
                . '<text x="16" y="' . $heading . '" font-size="20" font-weight="bold" fill="#172f47">'
                . SVGPreviewHelper::escape($label) . ' · ' . $day->format('d.m.Y') . $duration . '</text>'
                . '<text x="' . $x($to) . '" y="' . $heading . '" text-anchor="end">ct/kWh</text>';
            for ($price = $low; $price <= $high; $price += $step) {
                $pos = $y($price);
                $svg .= '<path d="M' . self::LEFT . ' ' . $pos . 'h' . self::WIDTH . '" stroke="' . ($price == 0 ? '#8597a8' : '#cedae4') . '"/>'
                    . '<text x="42" y="' . ($pos + 6) . '" text-anchor="end">' . $price . '</text>';
            }
            $ticks = $data['replay'] ? range(0, 75, 15) : range(0, 24, 4);
            foreach ($ticks as $tick) {
                $instant = $data['replay'] ? $from + $tick * 60 : $day->setTime($tick, 0)->getTimestamp();
                $time = $instant === $to && !$data['replay'] ? '24:00' : $day->setTimestamp($instant)->format('H:i');
                $svg .= '<text x="' . $x($instant) . '" y="139" text-anchor="middle">' . $time . '</text>';
            }
            $svg .= self::curve($rows, $from, $to, $x, $y);
            if ($plan !== null && $plan['start'] < $to && $plan['end'] > $from) {
                $a = max($plan['start'], $from);
                $b = min($plan['end'], $to);
                $finish = $b === $to && !$data['replay'] ? '24:00' : $day->setTimestamp($b)->format('H:i');
                $span = $day->setTimestamp($a)->format('H:i') . '–' . $finish;
                $left = $x($a);
                $width = round($x($b) - $left, 3);
                $center = $left + $width / 2;
                $svg .= '<rect class="window" x="' . $left . '" width="' . $width . '" height="' . self::HEIGHT . '" fill="#00b879" fill-opacity=".26"/>'
                    . '<path d="M' . $left . ' -7h' . $width . '" stroke="#006444" stroke-width="5"/>'
                    . '<path d="M' . $center . ' 3l-8 -14h16Z" fill="#006444"/>'
                    . '<text x="470" y="' . $heading . '" text-anchor="end" font-weight="bold" fill="#006444">' . $span . '</text>';
            }
            if ($nowInPanel) {
                $position = $x($data['now']);
                $anchor = max(198, min(410, $position));
                $svg .= '<text class="current-price" x="' . $anchor . '" y="-25" text-anchor="middle" font-size="20" font-weight="bold" fill="#ab1730">' . $reading . '</text>'
                    . '<line class="now" x1="' . $position . '" x2="' . $position . '" y1="0" y2="' . self::HEIGHT . '" stroke="#ca1635" stroke-width="2.5"/>';
                if ($current !== null) {
                    $svg .= '<circle cx="' . $position . '" cy="' . $y($current) . '" r="5" fill="#ca1635" stroke="#fff" stroke-width="2"/>';
                }
            }
            $svg .= '</g>';
        }
        return $svg . '</svg>';
    }

    /** Close each contiguous run at zero. Never draw across a missing price. */
    private static function curve(array $rows, int $from, int $to, callable $x, callable $y): string
    {
        $path = $area = '';
        $last = null;
        $zero = $y(0);
        foreach ($rows as $row) {
            $a = max($row['start'], $from);
            $b = min($row['end'], $to);
            if ($a >= $b) {
                continue;
            }
            $level = $y($row['price']);
            $path .= ($last === $a ? 'V' : 'M' . $x($a) . ' ') . $level . 'H' . $x($b);
            $area .= 'M' . $x($a) . ' ' . $zero . 'V' . $level . 'H' . $x($b) . 'V' . $zero . 'Z';
            $last = $b;
        }
        return '<path d="' . $area . '" fill="#c6def5"/>'
            . '<path class="prices" d="' . $path . '" fill="none" stroke="#195994" stroke-width="2.6" stroke-linejoin="round"/>';
    }
}
