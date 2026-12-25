<?php

namespace App\Support;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\CarImage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * De kaarten van de aanbodpagina als HTML. Ruim honderd kaarten opbouwen is het traagste
 * deel van de site, terwijl de uitkomst alleen verandert als de voorraad verandert.
 *
 * Bij de HTML bewaren we een vingerafdruk van alles wat op een kaart staat. Klopt die niet
 * meer, dan bouwen we opnieuw: een nieuwe prijs of status is dus altijd meteen zichtbaar,
 * ook als iemand de database buiten de site om aanpast.
 */
class CarGrid
{
    public const CACHE_KEY = 'aanbod:kaarten';

    /** @param Collection<int, Car> $cars met primaryImage geladen */
    public static function html(Collection $cars, int $perPage): string
    {
        $fingerprint = self::fingerprint($cars, $perPage);

        // rescue: een haperende cache mag het aanbod nooit platleggen.
        $cached = rescue(fn () => Cache::get(self::CACHE_KEY));
        if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint) {
            return $cached['html'];
        }

        $html = view('cars.partials.cards', compact('cars', 'perPage'))->render();
        rescue(fn () => Cache::put(self::CACHE_KEY, ['fingerprint' => $fingerprint, 'html' => $html], now()->addDay()));

        return $html;
    }

    /** @param Collection<int, Car> $cars */
    private static function fingerprint(Collection $cars, int $perPage): string
    {
        // Ook de code achter een kaart telt mee, zodat een update van de site meteen zichtbaar is.
        $files = array_map(fn (string $class) => (new \ReflectionClass($class))->getFileName(), [Car::class, CarImage::class, CarStatus::class]);
        foreach (['cars.partials.cards', 'components.car-card', 'components.status-badge', 'components.icon'] as $view) {
            $files[] = view()->getFinder()->find($view);
        }

        return md5(serialize([
            $cars->map(fn (Car $car) => [$car->getAttributes(), $car->primaryImage?->getAttributes()])->all(),
            $perPage,
            url('/'), config('app.url'), // links en foto-adressen
            config('brand.finance.lease'), now()->year, // maandbedrag
            array_map('filemtime', $files),
        ]));
    }
}
