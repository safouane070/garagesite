<?php

namespace App\Support;

use App\Enums\CarStatus;
use App\Http\Controllers\CarController;
use App\Http\Controllers\HomeController;
use App\Models\Car;
use App\Models\CarImage;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Bewaart wat de drukste pagina's uit de voorraad opbouwen (kaarten als HTML, filterkeuzes).
 * Dat opbouwen is verreweg het zwaarste werk van de site, terwijl de uitkomst alleen
 * verandert als de voorraad verandert.
 *
 * Bij de uitkomst staat een vingerafdruk van de voorraad (twee lichte query's). Klopt die niet
 * meer, dan bouwen we opnieuw: een nieuwe prijs of status is dus altijd meteen zichtbaar, ook
 * als iemand de database buiten de site om aanpast.
 *
 * Bewaar hier nooit iets van de bezoeker (sessie, login, filters).
 */
class StockCache
{
    /**
     * @param  Closure(): array<string, mixed>  $build  alleen tekst, getallen en arrays
     * @return array<string, mixed>
     */
    public static function remember(string $page, Closure $build): array
    {
        $fingerprint = self::fingerprint();

        // rescue: een haperende cache mag de site nooit platleggen.
        $cached = rescue(fn () => Cache::get("voorraad:{$page}"));
        if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint) {
            return $cached['data'];
        }

        $data = $build();
        rescue(fn () => Cache::put("voorraad:{$page}", ['fingerprint' => $fingerprint, 'data' => $data], now()->addDay()));

        return $data;
    }

    private static function fingerprint(): string
    {
        $cars = DB::table('cars')->select(Car::CARD_COLUMNS)
            ->where('status', '!=', CarStatus::Sold->value)->orderBy('id')->get();

        // Foto erbij of eraf, andere omslag, andere volgorde of nieuwe maten: één van deze verandert.
        $photos = DB::table('car_images')->selectRaw(
            'count(*) as n, sum(id) as ids, sum(case when is_primary then id else 0 end) as covers, '
            .'sum(id * sort_order) as positions, max(updated_at) as changed'
        )->first();

        // Ook de code achter de pagina's telt mee, zodat een update van de site meteen zichtbaar is.
        $files = array_map(fn (string $class) => (new \ReflectionClass($class))->getFileName(), [
            Car::class, CarImage::class, CarStatus::class, CarController::class, HomeController::class,
        ]);
        foreach (['cars.partials.cards', 'cars.partials.teaser-cards', 'cars.partials.brand-tiles', 'components.car-card', 'components.status-badge', 'components.icon'] as $view) {
            $files[] = view()->getFinder()->find($view);
        }

        return md5(serialize([
            $cars->map(fn ($car) => (array) $car)->all(),
            (array) $photos,
            url('/'), config('app.url'), // links en foto-adressen
            config('brand.finance.lease'), now()->year, // maandbedrag
            array_map('filemtime', $files),
        ]));
    }
}
