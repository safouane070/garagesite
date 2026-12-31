<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Is de showroom nu open? Uit config('brand.opening_hours'), inclusief afwijkende dagen. */
class OpeningHours
{
    /** @return array{open: bool, text: string} */
    public static function status(): array
    {
        $now = now();

        if ($hours = self::on($now)) {
            if ($now->format('H:i') < $hours[0]) {
                return ['open' => false, 'text' => "Vandaag open vanaf {$hours[0]}"];
            }
            if ($now->format('H:i') < $hours[1]) {
                return ['open' => true, 'text' => "Nu open, tot {$hours[1]}"];
            }
        }

        for ($i = 1; $i <= 7; $i++) {
            $day = $now->copy()->addDays($i);
            if ($hours = self::on($day)) {
                $label = $i === 1 ? 'morgen' : $day->locale('nl')->dayName;

                return ['open' => false, 'text' => "Nu gesloten, {$label} open vanaf {$hours[0]}"];
            }
        }

        return ['open' => false, 'text' => 'Nu gesloten'];
    }

    /**
     * Afwijkende dagen in de komende twee weken, voor een melding naast de gewone tijden.
     *
     * @return list<array{label: string, value: string, today: bool}>
     */
    public static function upcoming(): array
    {
        $out = [];
        foreach (config('brand.opening_hours.special', []) as $date => $hours) {
            $day = Carbon::parse($date);
            if ($day->betweenIncluded(today(), today()->addDays(14))) {
                $out[] = [
                    'label' => ucfirst($day->locale('nl')->isoFormat('dddd D MMMM')),
                    'value' => $hours ? implode(' – ', $hours) : 'Gesloten',
                    'today' => $day->isToday(),
                ];
            }
        }

        return $out;
    }

    /**
     * De gewone openingstijden voor zoekmachines, bv. "Mo,Tu 09:00-18:00" (schema.org).
     *
     * @return list<string>
     */
    public static function schema(): array
    {
        $codes = [1 => 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];

        return collect(config('brand.opening_hours.days'))
            ->filter(fn (array $row) => $row['hours'] !== null)
            ->map(fn (array $row) => implode(',', array_map(fn (int $day) => $codes[$day], $row['weekdays'])).' '.implode('-', $row['hours']))
            ->values()->all();
    }

    /**
     * Afwijkende dagen voor zoekmachines; 00:00 tot 00:00 leest Google als de hele dag gesloten.
     *
     * @return list<array<string, string>>
     */
    public static function specialSchema(): array
    {
        return collect(config('brand.opening_hours.special', []))
            ->filter(fn (?array $hours, string $date) => $date >= today()->toDateString())
            ->map(fn (?array $hours, string $date) => [
                '@type' => 'OpeningHoursSpecification',
                'validFrom' => $date,
                'validThrough' => $date,
                'opens' => $hours[0] ?? '00:00',
                'closes' => $hours[1] ?? '00:00',
            ])->values()->all();
    }

    /** @return array{0: string, 1: string}|null */
    private static function on(CarbonInterface $day): ?array
    {
        $special = config('brand.opening_hours.special', []);
        if (array_key_exists($day->toDateString(), $special)) {
            return $special[$day->toDateString()];
        }

        foreach (config('brand.opening_hours.days') as $row) {
            if (in_array($day->dayOfWeekIso, $row['weekdays'], true)) {
                return $row['hours'];
            }
        }

        return null;
    }
}
