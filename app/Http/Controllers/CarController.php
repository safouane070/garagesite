<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Support\StockCache;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CarController extends Controller
{
    /** Zoveel kaarten toont het aanbod per keer; de rest komt via "Toon meer auto's". */
    private const PER_PAGE = 24;

    /** De merken van de Volkswagen-groep, geschreven zoals in de voorraad. */
    private const VAG_BRANDS = ['Volkswagen', 'Audi', 'Cupra', 'SEAT', 'Škoda'];

    /** Crawlers en link-previews (WhatsApp, Facebook, …) zijn geen bezoekers. */
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget|python|headless/i';

    /**
     * Overzichtspagina. We laden de volledige collectie en filteren/sorteren
     * client-side met Alpine — instant, zonder page reload. De filters
     * uit de URL leest car-catalog.js zelf.
     */
    public function index(): View
    {
        return view('cars.index', StockCache::remember('aanbod', $this->catalog(...)));
    }

    /** Kaarten, filterkeuzes en grenzen voor de overzichtspagina. */
    private function catalog(): array
    {
        // Verkochte auto's horen niet in het actuele aanbod (wel in de
        // "met trots verkocht"-showcase op de homepage).
        $cars = Car::query()
            ->select(Car::CARD_COLUMNS)
            ->where('status', '!=', CarStatus::Sold->value)
            ->with('primaryImage')
            ->orderByDesc('is_featured')
            ->latest()
            ->get();

        // Keuzes en grenzen voor de filterbalk, afgeleid uit de echte data.
        $brands = $cars->pluck('brand')->unique()->sort()->values();
        $fuelTypes = $cars->pluck('fuel_type')->unique()->sort()->values();
        $bodyTypes = $cars->pluck('body_type')->filter()->unique()->sort()->values();

        // Aantallen per keuze (echt uit de data) voor "(26)"-achtige labels.
        $brandCounts = $cars->countBy('brand');
        $fuelCounts = $cars->countBy('fuel_type');
        $bodyCounts = $cars->countBy('body_type');
        $transmissionCounts = $cars->countBy('transmission');
        $transmissions = collect(Car::TRANSMISSIONS)->reverse()->filter(fn ($t) => $transmissionCounts->has($t))->values();

        $priceMin = (int) floor(($cars->min('price') ?? 0) / 500) * 500;
        $priceMax = (int) ceil(($cars->max('price') ?? 100000) / 500) * 500;
        $yearMin = (int) ($cars->min('year') ?? 2000);
        $yearMax = (int) ($cars->max('year') ?? (int) date('Y'));

        return [
            'total' => $cars->count(),
            'grid' => view('cars.partials.cards', ['cars' => $cars, 'perPage' => self::PER_PAGE])->render(),
            'perPage' => self::PER_PAGE,
            'brands' => $brands->all(),
            'fuelTypes' => $fuelTypes->all(),
            'bodyTypes' => $bodyTypes->all(),
            'brandCounts' => $brandCounts->all(),
            'fuelCounts' => $fuelCounts->all(),
            'bodyCounts' => $bodyCounts->all(),
            'transmissions' => $transmissions->all(),
            'transmissionCounts' => $transmissionCounts->all(),
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
            'yearMin' => $yearMin,
            'yearMax' => $yearMax,
        ];
    }

    /** Financial lease: eigen voorraad met leaseprijs (Car::monthlyFrom), aanraders voorop. */
    public function lease(): View
    {
        return view('pages.financial-lease', StockCache::remember('lease', function () {
            $cars = Car::available()
                ->where('price', '>=', config('brand.finance.lease.min_price'))
                ->where('year', '>=', now()->year - config('brand.finance.lease.max_age'))
                ->with('primaryImage')->orderByDesc('is_featured')->latest()->take(6)->get();

            return [
                'leaseCars' => view('cars.partials.teaser-cards', ['cars' => $cars])->render(),
                'prices' => Car::where('status', '!=', CarStatus::Sold->value)->pluck('price')->map(fn ($p) => (int) $p)->all(),
            ];
        }));
    }

    /** Volkswagen-specialist: de VAG-merken die er echt staan, met foto en aantal, en de nieuwste Volkswagens. */
    public function volkswagen(): View
    {
        return view('pages.vw-specialist', StockCache::remember('volkswagen', function () {
            // Zelfde telling als het aanbod waar de tegels naartoe gaan: alles behalve verkocht.
            $cars = Car::where('status', '!=', CarStatus::Sold->value)->whereIn('brand', self::VAG_BRANDS)
                ->with('primaryImage')->latest()->get();
            $brands = $cars->groupBy('brand')->sortByDesc->count();

            return [
                'tiles' => view('cars.partials.brand-tiles', ['brands' => $brands])->render(),
                'newest' => view('cars.partials.teaser-cards', ['cars' => $cars->where('brand', 'Volkswagen')->take(8)])->render(),
                'missing' => array_values(array_diff(self::VAG_BRANDS, $brands->keys()->all())),
            ];
        }));
    }

    /** Detailpagina met alle specs en de foto-carousel. */
    public function show(Request $request, Car $car): View
    {
        $car->load('images');

        // De browser zet pagina's alvast klaar bij het aanwijzen van een link. Dat is nog geen
        // weergave: de pagina meldt zich zelf (viewed) zodra hij echt in beeld komt.
        $prepared = str_contains((string) $request->header('Sec-Purpose'), 'prefetch');
        if (! $prepared) {
            $this->countView($request, $car);
        }

        return view('cars.show', ['car' => $car, 'related' => $this->related($car), 'prepared' => $prepared]);
    }

    /** Een vooraf klaargezette autopagina is alsnog geopend (navigator.sendBeacon). */
    public function viewed(Request $request, Car $car): Response
    {
        $this->countView($request, $car);

        return response()->noContent();
    }

    /**
     * Weergave tellen: zonder cookies of IP-adres. Bots en de ingelogde beheerder tellen niet
     * mee. Buiten Eloquent om, zodat updated_at (en daarmee de sitemap) niet verandert.
     */
    private function countView(Request $request, Car $car): void
    {
        if (! $request->user() && ! preg_match(self::BOTS, (string) $request->userAgent())) {
            DB::table('cars')->where('id', $car->id)->increment('views');
        }
    }

    /**
     * Drie vergelijkbare auto's, dichtstbijzijnde prijs eerst. Eerst zelfde merk of
     * carrosserie binnen ±30% (bij een Q8 van € 98k geen Q2 van € 35k); is dat er
     * niet genoeg (de duurste of goedkoopste auto), dan aanvullen met wat qua prijs
     * het dichtst bij ligt, zodat het blok nooit leeg of half blijft.
     */
    private function related(Car $car): Collection
    {
        $price = (float) $car->price;
        $base = fn () => Car::available()->with('primaryImage')->where('id', '!=', $car->id)
            ->orderByRaw('ABS(price - ?)', [$price]);

        $related = $base()
            ->where(fn ($q) => $q->where('brand', $car->brand)->orWhere('body_type', $car->body_type))
            ->whereBetween('price', [$price * 0.7, $price * 1.3])
            ->take(3)
            ->get();

        if ($related->count() < 3) {
            $related = $related->concat(
                $base()->whereNotIn('id', $related->pluck('id'))->take(3 - $related->count())->get()
            );
        }

        return $related;
    }
}
