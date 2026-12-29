<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Support\StockCache;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Zoveel auto's vullen op desktop één rij. */
    private const ROW = 4;

    public function index(): View
    {
        return view('home', StockCache::remember('home', $this->stock(...)));
    }

    /** De autokaarten (als HTML) en de voorraad voor de zoekbalk in de hero. */
    private function stock(): array
    {
        // Aanraders: wat de beheerder uitlicht. Zijn dat er minder dan vier (een volle rij), dan vullen
        // we aan met de jongste auto's met de minste kilometers, van elk model hooguit één.
        $featured = Car::available()->featured()->with('primaryImage')->latest()->take(8)->get();
        if ($featured->count() < self::ROW) {
            $extra = Car::available()
                ->whereNotIn('id', $featured->pluck('id'))
                ->where('price', '>=', 15000)
                ->with('primaryImage')
                ->orderByDesc('year')->orderBy('mileage')
                ->take(40)
                ->get()
                ->unique(fn (Car $car) => $car->shortTitle());
            $featured = $featured->concat($extra->take(self::ROW - $featured->count()));
        }

        // Nieuwste binnengekomen auto's — exclusief wat al bij de aanraders staat.
        // "Net binnengereden" onder de aanraders. Een prijs-/
        // kilometerdrempel houdt ze in lijn met de premium-toon.
        $newest = Car::available()
            ->whereNotIn('id', $featured->pluck('id'))
            ->where('price', '>=', 15000)
            ->where('mileage', '<=', 200000)
            ->with('primaryImage')
            ->latest()
            ->take(8)
            ->get();

        // Voor de zoekbalk in de hero: merk + prijs van de actuele voorraad,
        // zodat de knop live "Toon N auto's" kan zeggen.
        $stockIndex = Car::where('status', '!=', CarStatus::Sold->value)
            ->get(['brand', 'price'])
            ->map(fn (Car $c) => [$c->brand, (int) $c->price]);

        return [
            'featured' => view('cars.partials.teaser-cards', ['cars' => $featured])->render(),
            'newest' => view('cars.partials.teaser-cards', ['cars' => $newest])->render(),
            'stockIndex' => $stockIndex->all(),
        ];
    }
}
