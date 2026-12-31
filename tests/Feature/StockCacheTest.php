<?php

namespace Tests\Feature;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Support\OpeningHours;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/** De drukste pagina's mogen niet bij elk bezoek opnieuw opgebouwd worden, maar nooit een oude prijs tonen. */
class StockCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_busy_pages_build_their_cards_once_and_follow_every_change(): void
    {
        $car = Car::factory()->create(['status' => CarStatus::Available, 'price' => 24950, 'mileage' => 40000, 'year' => now()->year - 2]);

        $rendered = 0;
        View::composer('components.car-card', function () use (&$rendered) {
            $rendered++;
        });

        foreach (['home', 'cars.index', 'financial-lease'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('€ 24.950');
            $first = $rendered;
            $this->get(route($route))->assertOk()->assertSee('€ 24.950');
            $this->assertSame($first, $rendered, "{$route} bouwt de kaarten opnieuw op");
        }

        DB::table('cars')->where('id', $car->id)->update(['price' => 21500]);
        foreach (['home', 'cars.index', 'financial-lease'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('€ 21.500')->assertDontSee('€ 24.950');
        }

        DB::table('cars')->where('id', $car->id)->update(['status' => 'sold']);
        foreach (['home', 'cars.index', 'financial-lease'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('€ 21.500');
        }
    }

    public function test_services_page_counts_the_real_stock_per_brand(): void
    {
        Car::factory()->count(2)->create(['status' => CarStatus::Available, 'brand' => 'Audi']);
        Car::factory()->create(['status' => CarStatus::Available, 'brand' => 'Volkswagen']);
        Car::factory()->create(['status' => CarStatus::Sold, 'brand' => 'Audi']);

        $this->assertSame(['Audi' => 2, 'Volkswagen' => 1], Car::stockByBrand());
        $this->get(route('diensten'))->assertOk()->assertSee("Bekijk alle 3 auto's", false);
    }

    public function test_opening_status_follows_the_clock_and_special_days(): void
    {
        config(['brand.opening_hours.special' => ['2026-12-31' => ['09:30', '18:00'], '2027-01-04' => null]]);

        foreach ([
            '2026-12-30 09:00' => [true, 'Nu open, tot 18:00'],
            '2026-12-30 18:00' => [false, 'Nu gesloten, morgen open vanaf 09:30'],
            '2026-12-31 09:10' => [false, 'Vandaag open vanaf 09:30'],
            '2027-01-02 19:00' => [false, 'Nu gesloten, dinsdag open vanaf 09:00'], // zondag dicht, maandag afwijkend dicht
        ] as $time => [$open, $text]) {
            $this->travelTo($time);
            $this->assertSame(['open' => $open, 'text' => $text], OpeningHours::status(), $time);
        }

        $this->travelTo('2026-12-30 12:00');
        $this->get(route('contact'))->assertOk()->assertSee('Donderdag 31 december')->assertSee('09:30 – 18:00');
        // Op de afwijkende dag zelf is dát "vandaag", niet de gewone weektijd erboven.
        $this->travelTo('2026-12-31 12:00');
        $html = $this->get(route('contact'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '>vandaag<'));
        $this->assertMatchesRegularExpression('/Donderdag 31 december\s*<span[^>]*>vandaag/', $html);
        $this->travelTo('2027-02-01 12:00');
        $this->get(route('contact'))->assertOk()->assertDontSee('Aangepaste openingstijden');
    }

    /** Google leest dezelfde tijden als de bezoeker: aanpassen in config/brand.php is genoeg. */
    public function test_search_engines_get_the_opening_hours_from_the_config(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('"openingHours":["Mo,Tu,We,Th,Fr 09:00-18:00","Sa 09:00-18:00"]', false);

        config(['brand.opening_hours.days' => [['label' => 'Zondag', 'value' => '10:00 – 14:00', 'weekdays' => [7], 'hours' => ['10:00', '14:00']]]]);
        $this->get(route('home'))->assertOk()->assertSee('"openingHours":["Su 10:00-14:00"]', false);

        // Afwijkende dagen ook: vandaag nog wel, gisteren niet meer, en gesloten is 00:00-00:00.
        $this->travelTo('2026-12-31 12:00');
        config(['brand.opening_hours.special' => ['2026-12-30' => null, '2026-12-31' => ['09:30', '18:00'], '2027-01-01' => null]]);
        $this->assertSame([['2026-12-31', '09:30', '18:00'], ['2027-01-01', '00:00', '00:00']],
            array_map(fn ($day) => [$day['validFrom'], $day['opens'], $day['closes']], OpeningHours::specialSchema()));
        $this->get(route('home'))->assertOk()->assertSee('"validFrom":"2027-01-01"', false);
    }

    /** Nooit een merk aanbieden dat naar een lege lijst leidt (dat deed de knop "Škoda"). */
    public function test_volkswagen_page_only_links_brands_that_are_in_stock(): void
    {
        Car::factory()->count(2)->create(['status' => CarStatus::Available, 'brand' => 'Volkswagen']);
        Car::factory()->create(['status' => CarStatus::Sold, 'brand' => 'Škoda']);
        Car::factory()->create(['status' => CarStatus::Available, 'brand' => 'BMW']);

        $this->get(route('vw-specialist'))->assertOk()
            ->assertSee(route('cars.index', ['brand' => 'Volkswagen']), false)
            ->assertDontSee('brand=%C5%A0koda', false)
            ->assertDontSee('brand=BMW', false)
            ->assertSee('Zoek je een Audi, Cupra, SEAT of Škoda?');
    }

    /** Weinig voorraad of ontbrekende gegevens: geen lege koppen, geen "€ 0", geen "1 auto's". */
    public function test_small_stock_and_missing_price_read_normally(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('Onze aanraders')->assertDontSee('Net binnengereden');

        $car = Car::factory()->create(['status' => CarStatus::Available, 'brand' => 'Volkswagen', 'price' => 0, 'is_featured' => true]);

        $this->get(route('home'))->assertOk()
            ->assertSee('Onze aanraders')->assertDontSee('Net binnengereden')
            ->assertSee('Prijs op aanvraag')->assertDontSee('€ 0<', false)
            ->assertSee('Toon 1 auto<', false);
        $this->get(route('cars.show', $car))->assertOk()->assertSee('Prijs op aanvraag')->assertDontSee('"offers"', false);
    }
}
