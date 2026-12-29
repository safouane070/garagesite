<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Support\StockCache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', StockCache::remember('home', $this->stock(...)));
    }

    /** De autokaarten (als HTML) en de voorraad voor de zoekbalk in de hero. */
    private function stock(): array
    {
        // Uitgelichte occasions voor de highlight-sectie.
        $featured = Car::available()
            ->featured()
            ->with('primaryImage')
            ->latest()
            ->take(6)
            ->get();

        // Nieuwste binnengekomen auto's — exclusief wat al bij de aanraders staat.
        // "Net binnengereden" onder de aanraders: twee rijen van vier. Een prijs-/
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
