<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\CarImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/** Bewaakt de snelheidsmaatregelen: ze gaan ongemerkt kapot, want de pagina blijft gewoon werken. */
class PageSpeedTest extends TestCase
{
    use RefreshDatabase;

    private function carWithPhotos(int $photos, int $primary): Car
    {
        $car = Car::factory()->create(['status' => 'available']);
        for ($i = 0; $i < $photos; $i++) {
            CarImage::create([
                'car_id' => $car->id, 'path' => "cars/{$car->id}/{$i}.webp",
                'is_primary' => $i === $primary, 'sort_order' => $i,
            ]);
        }

        return $car;
    }

    public function test_stock_page_loads_one_cover_per_car_and_picks_the_right_one(): void
    {
        $first = $this->carWithPhotos(5, primary: 3);
        $second = $this->carWithPhotos(5, primary: -1); // geen omslag gekozen: de eerste foto

        $loaded = 0;
        Event::listen('eloquent.retrieved: '.CarImage::class, function () use (&$loaded) {
            $loaded++;
        });

        $this->get(route('cars.index'))->assertOk()
            ->assertSee("cars/{$first->id}/3.webp", false)
            ->assertSee("cars/{$second->id}/0.webp", false);

        $this->assertSame(2, $loaded);
        $this->assertSame("cars/{$first->id}/3.webp", $first->fresh()->primaryImage->path);
    }

    public function test_stock_page_hides_cards_after_the_first_page_until_asked(): void
    {
        Car::factory()->count(26)->create(['status' => 'available']);

        $html = $this->get(route('cars.index'))->assertOk()->getContent();

        $this->assertSame(26, substr_count($html, 'data-name='));
        $this->assertSame(2, substr_count($html, 'style="display:none"'));
        $this->assertStringContainsString('<noscript><style>[data-car]', $html); // zonder JS: alles zichtbaar
    }

    public function test_stock_page_shows_every_change_immediately_despite_the_cache(): void
    {
        $car = $this->carWithPhotos(2, primary: 0);
        $car->update(['price' => 20000]);
        $page = fn () => $this->get(route('cars.index'))->assertOk();

        $page()->assertSee('€ 20.000')->assertSee("cars/{$car->id}/0.webp", false);

        // Buiten Eloquent om: updated_at verandert dan niet, de prijs op de site wel.
        DB::table('cars')->where('id', $car->id)->update(['price' => 18500]);
        $page()->assertSee('€ 18.500')->assertDontSee('€ 20.000');

        DB::table('cars')->where('id', $car->id)->update(['status' => 'reserved']);
        $page()->assertSee('Gereserveerd');

        $car->images()->update(['is_primary' => false]);
        $car->images()->where('sort_order', 1)->update(['is_primary' => true]);
        $page()->assertSee("cars/{$car->id}/1.webp", false)->assertDontSee("cars/{$car->id}/0.webp", false);

        DB::table('cars')->where('id', $car->id)->update(['status' => 'sold']);
        $page()->assertDontSee('data-name=', false);
    }

    public function test_stock_page_reuses_the_cards_and_survives_a_broken_cache(): void
    {
        $this->carWithPhotos(1, primary: 0);
        $first = $this->get(route('cars.index'))->getContent();

        $rendered = 0;
        View::composer('cars.partials.cards', function () use (&$rendered) {
            $rendered++;
        });
        $this->get(route('cars.index'))->assertOk();
        $this->assertSame(0, $rendered);
        $this->assertStringContainsString('data-name=', $first);

        Cache::shouldReceive('get')->andThrow(new \RuntimeException('cache weg'));
        Cache::shouldReceive('put')->andThrow(new \RuntimeException('cache weg'));
        $this->get(route('cars.index'))->assertOk()->assertSee('data-name=', false);
    }

    /** Bij een update krijgen bestaande foto's alsnog de nieuwe maat; onleesbare foto's houden dat niet op. */
    public function test_thumbs_command_adds_the_missing_size_to_existing_photos(): void
    {
        Storage::fake('public');
        $car = $this->carWithPhotos(101, primary: 0); // meer dan één blok van 100, zonder bestanden
        ob_start();
        imagewebp(imagecreatetruecolor(1600, 1200));
        Storage::disk('public')->put('cars/oud/foto.webp', (string) ob_get_clean());
        $old = $car->images()->create([
            'path' => 'cars/oud/foto.webp', 'xs_path' => 'x', 'thumb_path' => 'x', 'md_path' => 'x',
            'width' => 1600, 'height' => 1200, 'sort_order' => 200,
        ]);

        $this->artisan('images:thumbs')->expectsOutputToContain("1 foto's voorzien")->assertSuccessful();

        $this->assertSame('cars/oud/sm/foto.webp', $old->fresh()->sm_path);
        Storage::disk('public')->assertExists('cars/oud/sm/foto.webp');
    }

    /** Klaarzetten bij het aanwijzen van een link is geen weergave; echt openen wel, en maar één keer. */
    public function test_a_prepared_car_page_counts_only_once_it_is_opened(): void
    {
        $car = $this->carWithPhotos(1, primary: 0);
        $url = route('cars.viewed', $car);
        $browser = ['User-Agent' => 'Mozilla/5.0 Chrome/140.0'];

        $this->get(route('cars.show', $car), $browser + ['Sec-Purpose' => 'prefetch;prerender'])->assertOk()->assertSee('sendBeacon', false);
        $this->assertSame(0, (int) $car->fresh()->views);

        $this->post($url, [], $browser)->assertNoContent();
        $this->assertSame(1, (int) $car->fresh()->views);

        // Gewoon geopend: de server telt zelf, de pagina meldt zich niet nog eens.
        $this->get(route('cars.show', $car), $browser)->assertOk()->assertDontSee('sendBeacon', false);
        $this->assertSame(2, (int) $car->fresh()->views);
    }

    /** Alleen gewone pagina's klaarzetten: nooit beheer, inloggen of iets dat gegevens wijzigt. */
    public function test_only_public_pages_are_prepared_in_advance(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match('#<script type="speculationrules">(.*?)</script>#s', $html, $m);
        $paths = json_decode($m[1], true)['prerender'][0]['where']['href_matches'];

        $this->assertContains('/aanbod/*', $paths);
        $this->assertSame([], array_filter($paths, fn ($p) => $p === '/*' || preg_match('#admin|login|profile#', $p)));
    }

    public function test_every_responsive_image_on_the_public_pages_exists(): void
    {
        foreach (['home', 'diensten', 'financial-lease', 'vw-specialist', 'over-ons', 'contact'] as $route) {
            $html = $this->get(route($route))->assertOk()->getContent();
            $this->assertGreaterThan(0, preg_match_all('#/(images/[\w/-]+\.(?:webp|avif)) \d+w#', $html, $found), $route);

            foreach ($found[1] as $path) {
                $this->assertFileExists(public_path($path));
            }
        }
    }
}
