<?php

namespace Tests\Feature;

use App\Models\Car;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyncCarsTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string,array{price:int,km:int,year:int,fuel:string,title:string,modified:string}> */
    private array $dealer = [];

    private bool $listFails = false;

    private bool $photosFail = false;

    private bool $photosHaveBanner = false;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Http::fake(function (Request $request) {
            $url = $request->url();

            if (str_contains($url, '/wp-json/wp/v2/voertuig')) {
                if ($this->listFails) {
                    return Http::response('', 500);
                }
                $list = [];
                foreach ($this->dealer as $slug => $v) {
                    $list[] = [
                        'slug' => $slug, 'title' => ['rendered' => $v['title']],
                        'link' => "https://autobedrijfrijswijk.nl/voertuig/{$slug}/",
                        'modified' => $v['modified'], 'featured_media' => $v['media'] ?? 7,
                    ] + (($v['embed'] ?? true) ? ['_embedded' => ['wp:featuredmedia' => [
                        ['source_url' => 'https://autobedrijfrijswijk.nl/wp-content/uploads/2026/09/555-1.jpg'],
                    ]]] : []);
                }

                return Http::response($list, 200, ['X-WP-TotalPages' => 1]);
            }
            if (str_contains($url, '/wp-json/wp/v2/media/')) {
                return Http::response(['source_url' => 'https://autobedrijfrijswijk.nl/wp-content/uploads/2026/09/555-1.jpg']);
            }
            if (preg_match('#/voertuig/([^/]+)/#', $url, $m)) {
                return Http::response($this->page($this->dealer[$m[1]]));
            }
            if (str_contains($url, '/wp-content/uploads/')) {
                return $this->photosFail ? Http::response('', 503) : Http::response($this->jpeg((int) preg_replace('#.*-(\d+)(-\d+x\d+)?\.jpg$#', '$1', $url)));
            }

            return Http::response('', 404);
        });
    }

    private function vehicle(string $slug, array $attrs = []): void
    {
        $this->dealer[$slug] = array_merge([
            'title' => 'Volkswagen Golf 1.5 TSI R-Line Pano/Camera', 'price' => 24950, 'km' => 50000,
            'year' => 2021, 'fuel' => 'B', 'modified' => '2026-09-20T10:00:00',
        ], $attrs);
    }

    /** Minimale nabootsing van de voertuigpagina van de dealer. */
    private function page(array $v): string
    {
        $row = fn ($label, $value) => "<div class=\"ct-div-block table-row\" ><span>{$label}</span><div><span>{$value}</span></div></div></div>";
        $price = $v['price'] ? "<h4>€&nbsp;<span id=\"span-375-134\" class=\"ct-span\" >{$v['price']}</span></h4>" : '';

        return '<html><body>'
            .$row('Bouwjaar', $v['year']).$row('Kilometerstand', "{$v['km']} km").$row('Brandstof', $v['fuel'])
            .$row('Caressorie', 'Hatchback').$row('Kleur', 'zwart').$row('Aantal deuren', 5)
            .$price
            .'<span class="ct-text-block">Transmissie</span><span class="ct-span">Automaat</span>'
            .'<ul class="optionstest"><li>Navigatie</li><li>LED-koplampen</li><li>Panoramadak</li></ul>'
            .implode('', array_map(fn ($n) => "<img src=\"https://autobedrijfrijswijk.nl/wp-content/uploads/2026/09/555-{$n}-1024x768.jpg\">", range(1, $v['photos'] ?? 2)))
            .'<img src="https://autobedrijfrijswijk.nl/wp-content/uploads/2026/09/999-1-300x225.jpg">' // andere auto
            .'</body></html>';
    }

    /** Foto $n: herkenbaar aan zijn blauwtint. Alleen foto 1 kan de balk van de dealer hebben. */
    private function jpeg(int $n): string
    {
        $img = imagecreatetruecolor(400, 300);
        imagefill($img, 0, 0, imagecolorallocate($img, 0, 0, $n * 8));
        if ($this->photosHaveBanner && $n === 1) { // de strook en het groene ballonnetje met witte driehoek, zoals de dealer ze plakt
            imagefilledrectangle($img, 0, 264, 400, 300, imagecolorallocate($img, 225, 225, 225));
            imagefilledellipse($img, 296, 264, 34, 46, imagecolorallocate($img, 18, 165, 157));
            imagefilledpolygon($img, [296, 253, 286, 273, 306, 273], imagecolorallocate($img, 255, 255, 255));
        }
        ob_start();
        imagejpeg($img);

        return (string) ob_get_clean();
    }

    private function car(array $attrs): Car
    {
        return Car::factory()->create(array_merge(['status' => 'available', 'options' => null], $attrs));
    }

    public function test_creates_new_car_with_photos_options_and_description(): void
    {
        $this->vehicle('volkswagen-golf-1-5-tsi-r-line-pano-camera');

        $this->artisan('cars:sync')->assertSuccessful();

        $car = Car::firstWhere('dealer_slug', 'volkswagen-golf-1-5-tsi-r-line-pano-camera');
        $this->assertNotNull($car);
        $this->assertSame(['Volkswagen', 'Golf', '1.5 TSI R-Line Pano'], [$car->brand, $car->model, $car->variant]);
        $this->assertSame([24950, 50000, 2021], [(int) $car->price, $car->mileage, $car->year]);
        $this->assertSame(['Benzine', 'Automaat', 'Hatchback', 'Zwart'], [$car->fuel_type, $car->transmission, $car->body_type, $car->color]);
        $this->assertSame(['Navigatie', 'LED-koplampen', 'Panoramadak'], $car->options);
        $this->assertCount(2, $car->images); // foto van de "andere auto" (999) telt niet mee
        $this->assertStringContainsString('panoramadak, LED-koplampen en navigatie', $car->description);
    }

    /**
     * Na de overstap: deze site draait op het oude domein, WordPress op een subdomein
     * maar geeft nog links met het oude domein terug. Alles moet van het subdomein komen.
     */
    public function test_after_domain_switch_everything_is_fetched_from_the_dealer_subdomain(): void
    {
        config(['app.url' => 'https://autobedrijfrijswijk.nl', 'brand.dealer_site_url' => 'https://voorraad.autobedrijfrijswijk.nl']);
        $this->vehicle('volkswagen-golf-1-5-tsi-r-line-pano-camera');

        $this->artisan('cars:sync')->assertSuccessful();

        $this->assertCount(2, Car::firstWhere('dealer_slug', 'volkswagen-golf-1-5-tsi-r-line-pano-camera')->images);
        Http::assertNotSent(fn (Request $r) => parse_url($r->url(), PHP_URL_HOST) === 'autobedrijfrijswijk.nl');
    }

    public function test_car_that_disappears_is_marked_sold_and_manual_car_is_left_alone(): void
    {
        $this->vehicle('audi-a3-sportback', ['title' => 'Audi A3 Sportback 35 TFSI', 'km' => 10000]);
        $this->vehicle('audi-a4-avant', ['title' => 'Audi A4 Avant 40 TFSI', 'km' => 20000]);
        $this->vehicle('audi-a5-coupe', ['title' => 'Audi A5 Coupé 45 TFSI', 'km' => 30000]);
        foreach (['audi-a3-sportback', 'audi-a4-avant', 'audi-a5-coupe'] as $slug) {
            $this->car(['slug' => $slug, 'dealer_slug' => $slug, 'dealer_modified_at' => '2026-09-21 00:00:00']);
        }
        $gone = $this->car(['slug' => 'bmw-weg', 'dealer_slug' => 'bmw-weg', 'dealer_modified_at' => '2026-09-21 00:00:00']);
        $manual = $this->car(['slug' => 'handmatig-ingevoerd', 'brand' => 'Tesla', 'mileage' => 1]);

        $this->artisan('cars:sync')->assertSuccessful();

        $this->assertSame('sold', $gone->fresh()->status->value);
        $this->assertModelExists($gone); // niet gewist: blijft in "met trots verkocht"
        $this->assertSame('available', $manual->fresh()->status->value);
    }

    /**
     * Dealer haalde een advertentie even offline tijdens een sync (→ verkocht) en zette
     * hem daarna bewerkt terug: weer te koop. Zette de beheerder een auto zelf op verkocht
     * en staat de ongewijzigde advertentie nog online, dan blijft hij verkocht.
     */
    public function test_relisted_car_becomes_available_again_but_manual_sale_stands(): void
    {
        $this->vehicle('audi-q3-terug', ['title' => 'Audi Q3 35 TFSI', 'modified' => '2026-09-20T10:00:00']);
        $this->vehicle('audi-q5-verkocht', ['title' => 'Audi Q5 40 TDI', 'modified' => '2026-09-20T10:00:00']);
        $relisted = $this->car(['slug' => 'audi-q3-terug', 'dealer_slug' => 'audi-q3-terug', 'status' => 'sold',
            'dealer_modified_at' => '2026-09-01 00:00:00', 'sold_at' => '2026-09-10 06:00:00']);
        $soldByOwner = $this->car(['slug' => 'audi-q5-verkocht', 'dealer_slug' => 'audi-q5-verkocht', 'status' => 'sold',
            'dealer_modified_at' => '2026-09-20 10:00:00', 'sold_at' => '2026-09-25 12:00:00']);

        $this->artisan('cars:sync')->assertSuccessful();

        $this->assertSame('available', $relisted->fresh()->status->value);
        $this->assertSame('sold', $soldByOwner->fresh()->status->value);
    }

    /**
     * Dealer verandert zijn template: de prijs staat niet meer waar we zoeken. Ook als er
     * geen nieuwe auto's zijn (alleen bij te werken bestaande), moet de sync falen,
     * zodat de foutmail komt in plaats van wekenlang oude prijzen.
     */
    public function test_unreadable_updates_fail_the_required_parse_ratio(): void
    {
        $this->vehicle('audi-a3', ['title' => 'Audi A3 35 TFSI', 'price' => 0, 'modified' => '2026-10-01T10:00:00']);
        $car = $this->car(['slug' => 'audi-a3', 'dealer_slug' => 'audi-a3', 'price' => 30000, 'dealer_modified_at' => '2026-09-01 00:00:00']);

        $this->artisan('cars:sync', ['--require-parse-ratio' => 0.5])->assertFailed();

        $this->assertSame(30000, (int) $car->fresh()->price);
    }

    public function test_scheduled_sync_uses_the_shared_lock_and_parse_check(): void
    {
        $sync = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains((string) $e->command, 'cars:sync'));

        // Zonder "=1": dan zou een run die het slot niet krijgt als fout tellen (foutmail).
        $this->assertMatchesRegularExpression('/--isolated(\s|$)/', $sync->command);
        $this->assertStringContainsString('--require-parse-ratio=0.5', $sync->command);
    }

    /** Lege voorraadlijst (storing of lege WordPress): niets op verkocht zetten. */
    public function test_empty_dealer_list_changes_nothing(): void
    {
        $car = $this->car(['slug' => 'audi-a3', 'dealer_slug' => 'audi-a3']);

        $this->artisan('cars:sync')->assertFailed();

        $this->assertSame('available', $car->fresh()->status->value);
    }

    /** Geen enkele foto te downloaden: geen halve auto zonder foto's, en geen losse bestanden. */
    public function test_new_car_without_downloadable_photos_is_not_created(): void
    {
        $this->vehicle('volkswagen-golf-1-5-tsi-r-line-pano-camera');
        $this->photosFail = true;

        $this->artisan('cars:sync')->assertSuccessful();

        $this->assertSame(0, Car::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** Demo: hoogstens zoveel foto's per auto (de dealer heeft er 20–40). */
    public function test_max_photos_caps_the_gallery(): void
    {
        $this->vehicle('volkswagen-golf-1-5-tsi-r-line-pano-camera');

        $this->artisan('cars:sync', ['--max-photos' => 1])->assertSuccessful();

        $this->assertCount(1, Car::firstWhere('dealer_slug', 'volkswagen-golf-1-5-tsi-r-line-pano-camera')->images);
    }

    /** Interieurfoto's staan achteraan de galerij: een begrensde galerij laat ze niet weg. */
    public function test_capped_gallery_keeps_the_interior_at_the_end(): void
    {
        $this->vehicle('volkswagen-golf-1-5-tsi-r-line-pano-camera', ['photos' => 30]);

        $this->artisan('cars:sync', ['--max-photos' => 12])->assertSuccessful();

        $got = collect(Http::recorded())->map(fn ($r) => $r[0]->url())
            ->filter(fn ($u) => preg_match('#/555-\d+-#', $u))
            ->map(fn ($u) => (int) preg_replace('#.*/555-(\d+)-.*#', '$1', $u))
            ->unique()->values()->all(); // de hoofdfoto wordt eerst bekeken op de balk van de dealer
        $this->assertCount(12, $got);
        $this->assertSame(1, $got[0]); // omslag voorop
        $this->assertContains(30, $got); // laatste foto = interieur
        $this->assertSame($got, collect($got)->sort()->values()->all()); // volgorde van de dealer
    }

    /** Omslagfoto zit in de voorraadlijst (_embed): geen extra, afgeremde aanvraag per auto. */
    public function test_cover_comes_from_the_list_without_a_media_request(): void
    {
        $this->vehicle('volkswagen-golf-1-5-tsi-r-line-pano-camera');

        $this->artisan('cars:sync')->assertSuccessful();

        $this->assertSame(1, Car::count());
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/wp-json/wp/v2/media/'));
        Http::assertSent(fn ($r) => str_contains($r->url(), '/voertuig?') && str_contains(urldecode($r->url()), '_embed=wp:featuredmedia'));
    }

    /** Zonder meegeleverde omslagfoto (oude WordPress, plugin uit) valt hij terug op de media-API. */
    public function test_cover_falls_back_to_the_media_api(): void
    {
        $this->vehicle('volkswagen-golf-1-5-tsi-r-line-pano-camera', ['embed' => false]);

        $this->artisan('cars:sync')->assertSuccessful();

        $this->assertSame(1, Car::count());
        Http::assertSent(fn ($r) => str_contains($r->url(), '/wp-json/wp/v2/media/7'));
    }

    public function test_limit_caps_the_number_of_new_cars(): void
    {
        $this->vehicle('audi-a3-sportback', ['title' => 'Audi A3 Sportback 35 TFSI', 'km' => 10000]);
        $this->vehicle('audi-a4-avant', ['title' => 'Audi A4 Avant 40 TFSI', 'km' => 20000]);

        $this->artisan('cars:sync', ['--limit' => 1])->assertSuccessful();

        $this->assertSame(1, Car::count());
        // De tweede voertuigpagina wordt niet meer gelezen: met het tempo naar de dealer
        // (2,5 s per aanvraag) kostte dat de build anders minuten voor niets.
        $this->assertCount(1, collect(Http::recorded())->filter(fn ($r) => str_contains($r[0]->url(), '/voertuig/')));
    }

    public function test_price_change_on_dealer_site_is_applied(): void
    {
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'price' => 17950, 'modified' => '2026-09-22T09:00:00']);
        $car = $this->car(['slug' => 'volkswagen-polo', 'dealer_slug' => 'volkswagen-polo', 'price' => 18950, 'dealer_modified_at' => '2026-09-01 00:00:00']);

        $this->artisan('cars:sync')->assertSuccessful();

        $this->assertSame(17950, (int) $car->fresh()->price);
    }

    /** Auto met 1 oude foto (bv. uit de Marktplaats-import); de dealer heeft er 2. */
    private function carWithOnePhoto(string $slug, string $modifiedAt): Car
    {
        $car = $this->car(['slug' => $slug, 'dealer_slug' => $slug, 'dealer_modified_at' => $modifiedAt]);
        Storage::disk('public')->put("cars/{$slug}/oud.webp", 'x');
        $car->images()->create(['path' => "cars/{$slug}/oud.webp", 'is_primary' => true, 'sort_order' => 0]);

        return $car;
    }

    public function test_incomplete_gallery_is_replaced_by_the_full_dealer_gallery(): void
    {
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'modified' => '2026-09-22T09:00:00']);
        $car = $this->carWithOnePhoto('volkswagen-polo', '2026-09-01 00:00:00');

        $this->artisan('cars:sync')->assertSuccessful();

        $images = $car->fresh()->images;
        $this->assertCount(2, $images);
        $this->assertTrue($images->first()->is_primary);
        Storage::disk('public')->assertMissing('cars/volkswagen-polo/oud.webp');
        Storage::disk('public')->assertExists($images->pluck('path')->all());
    }

    /** Eenmalige inhaalslag: ook auto's die op de dealersite niet gewijzigd zijn. */
    public function test_refresh_photos_also_rereads_unchanged_cars(): void
    {
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'modified' => '2026-09-01T00:00:00']);
        $car = $this->carWithOnePhoto('volkswagen-polo', '2026-09-01 00:00:00');

        $this->artisan('cars:sync')->assertSuccessful();
        $this->assertCount(1, $car->fresh()->images); // gewone run: niet gewijzigd → niet opnieuw gelezen

        $this->artisan('cars:sync', ['--refresh-photos' => true])->assertSuccessful();
        $this->assertCount(2, $car->fresh()->images);
    }

    /** --refresh-photos vult een galerij met alleen de omslagfoto aan tot het maximum. */
    public function test_refresh_photos_fills_a_cover_only_gallery(): void
    {
        $this->vehicle('volkswagen-golf-1-5-tsi-r-line-pano-camera', ['photos' => 30]);

        $this->artisan('cars:sync', ['--max-photos' => 1])->assertSuccessful();
        $car = Car::firstWhere('dealer_slug', 'volkswagen-golf-1-5-tsi-r-line-pano-camera');
        $this->assertCount(1, $car->images);

        $this->artisan('cars:sync', ['--refresh-photos' => true, '--max-photos' => 12])->assertSuccessful();
        $this->assertCount(12, $car->fresh()->images);
        $this->assertTrue($car->fresh()->images->first()->is_primary);
    }

    /**
     * De dealer plakte in dec 2026 een balk "Wij zijn geopend" op zijn foto's: zelfde aantal, zelfde
     * bestandsnaam, nieuw medianummer. Zonder deze controle bleef de oude foto voorgoed staan.
     */
    public function test_replaced_photos_are_fetched_again_even_when_the_count_is_the_same(): void
    {
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI']);
        $this->artisan('cars:sync')->assertSuccessful();
        $car = Car::firstWhere('dealer_slug', 'volkswagen-polo');
        $before = $car->images->pluck('path')->all();

        // Alleen de prijs gewijzigd: foto's blijven (en worden niet onnodig opgehaald).
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'price' => 17950, 'modified' => '2026-09-22T09:00:00']);
        $this->artisan('cars:sync')->assertSuccessful();
        $this->assertSame($before, $car->fresh()->images->pluck('path')->all());

        // Foto's vervangen, maar het downloaden hapert: oude galerij blijft, volgende keer opnieuw.
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'media' => 8, 'modified' => '2026-09-23T09:00:00']);
        $this->photosFail = true;
        $this->artisan('cars:sync')->assertSuccessful();
        $this->assertSame($before, $car->fresh()->images->pluck('path')->all());

        $this->photosFail = false;
        $this->artisan('cars:sync')->assertSuccessful();
        $after = $car->fresh()->images;
        $this->assertCount(2, $after);
        $this->assertTrue($after->first()->is_primary);
        $this->assertEmpty(array_intersect($before, $after->pluck('path')->all()));
        Storage::disk('public')->assertMissing($before);
        Storage::disk('public')->assertExists($after->pluck('path')->all());

        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'media' => 0, 'modified' => '2026-09-23T09:00:00']);
        Http::assertSentCount($sent = Http::recorded()->count());
        $this->artisan('cars:sync')->assertSuccessful(); // niets veranderd (of fotonummer onbekend): alleen de lijst opgehaald
        Http::assertSentCount($sent + 1);
        $this->assertSame($after->pluck('path')->all(), $car->fresh()->images->pluck('path')->all());
    }

    /**
     * De hoofdfoto met de balk "Wij zijn geopend" gebruiken we niet: snijden kost de wielen. Foto 6 is bij
     * de dealer een hele auto zonder balk en wordt dan de hoofdfoto. Zonder balk blijft alles zoals het was.
     */
    public function test_cover_with_dealer_banner_is_replaced_by_a_whole_photo(): void
    {
        $shown = fn (Car $car) => $car->fresh()->images->map(fn ($image) => (int) round((imagecolorat(
            imagecreatefromstring(Storage::disk('public')->get($image->path)), 20, 20) & 255) / 8))->all();

        $this->photosHaveBanner = true;
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'photos' => 8]);
        $this->artisan('cars:sync')->assertSuccessful();
        $car = Car::firstWhere('dealer_slug', 'volkswagen-polo');
        $this->assertSame([6, 2, 3, 4, 5, 7, 8], $shown($car));
        $this->assertTrue($car->images[0]->is_primary);
        $this->assertSame([400, 300], [$car->images[0]->width, $car->images[0]->height]); // niets afgesneden

        // De dealer haalt de balk weg: zijn eigen hoofdfoto komt terug.
        $this->photosHaveBanner = false;
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'photos' => 8, 'media' => 8, 'modified' => '2026-09-23T09:00:00']);
        $this->artisan('cars:sync')->assertSuccessful();
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8], $shown($car));

        // Weinig foto's: de tweede; en met één foto is die met balk beter dan geen.
        $this->photosHaveBanner = true;
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'photos' => 3, 'media' => 9, 'modified' => '2026-09-24T09:00:00']);
        $this->artisan('cars:sync')->assertSuccessful();
        $this->assertSame([2, 3], $shown($car));
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'photos' => 1, 'media' => 10, 'modified' => '2026-09-25T09:00:00']);
        $this->artisan('cars:sync')->assertSuccessful();
        $this->assertSame([1], $shown($car));
    }

    /** Ook met een maximum aantal foto's (de demo) staat de vervangende hoofdfoto voorop. */
    public function test_banner_replacement_survives_the_photo_limit(): void
    {
        $this->photosHaveBanner = true;
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'photos' => 12]);
        $this->artisan('cars:sync', ['--max-photos' => 3])->assertSuccessful();
        $images = Car::firstWhere('dealer_slug', 'volkswagen-polo')->images;
        $this->assertCount(3, $images);
        $this->assertSame(6, (int) round((imagecolorat(imagecreatefromstring(Storage::disk('public')->get($images[0]->path)), 20, 20) & 255) / 8));
    }

    /** Auto's van vóór deze controle: bij de eerstvolgende wijziging op de dealersite foto's vernieuwen. */
    public function test_car_without_a_known_media_number_gets_fresh_photos_when_it_changes(): void
    {
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'photos' => 1, 'modified' => '2026-09-01T00:00:00']);
        $car = $this->carWithOnePhoto('volkswagen-polo', '2026-09-01 00:00:00');
        $this->artisan('cars:sync')->assertSuccessful();
        $this->assertSame(['cars/volkswagen-polo/oud.webp'], $car->fresh()->images->pluck('path')->all());

        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'photos' => 1, 'modified' => '2026-09-22T09:00:00']);
        $this->artisan('cars:sync')->assertSuccessful();
        $this->assertCount(1, $car->fresh()->images);
        Storage::disk('public')->assertMissing('cars/volkswagen-polo/oud.webp');
    }

    public function test_failed_photo_downloads_keep_the_old_gallery(): void
    {
        $this->photosFail = true;
        $this->vehicle('volkswagen-polo', ['title' => 'Volkswagen Polo 1.0 TSI', 'modified' => '2026-09-22T09:00:00']);
        $car = $this->carWithOnePhoto('volkswagen-polo', '2026-09-01 00:00:00');

        $this->artisan('cars:sync')->assertSuccessful();

        $this->assertSame(['cars/volkswagen-polo/oud.webp'], $car->fresh()->images->pluck('path')->all());
        Storage::disk('public')->assertExists('cars/volkswagen-polo/oud.webp');
    }

    /** Andere slug (Marktplaats vs. dealer), zelfde auto: koppelen, niet dubbel aanmaken. */
    public function test_existing_car_is_linked_by_identity_instead_of_duplicated(): void
    {
        $this->vehicle('mercedes-benz-glc-300e-4matic', ['title' => 'Mercedes-Benz GLC 300e 4MATIC', 'km' => 34956, 'year' => 2025, 'price' => 69950]);
        $ours = $this->car(['slug' => 'mercedes-benz-glc-klasse-300e-4matic-amg-pano', 'brand' => 'Mercedes-Benz', 'year' => 2025, 'mileage' => 34800]);

        $this->artisan('cars:sync')->assertSuccessful();

        $this->assertSame(1, Car::count());
        $this->assertSame('mercedes-benz-glc-300e-4matic', $ours->fresh()->dealer_slug);
    }

    public function test_stops_before_any_change_when_most_linked_cars_seem_gone(): void
    {
        $this->vehicle('iets-anders', ['title' => 'Kia Picanto 1.0', 'km' => 5]);
        $cars = collect(['a', 'b', 'c', 'd'])->map(fn ($s) => $this->car(['slug' => "auto-{$s}", 'dealer_slug' => "auto-{$s}"]));

        $this->artisan('cars:sync')->assertFailed();

        $cars->each(fn ($c) => $this->assertSame('available', $c->fresh()->status->value));
        $this->assertSame(4, Car::count()); // ook niets nieuws aangemaakt
    }

    public function test_stops_when_dealer_site_is_unreachable(): void
    {
        $this->listFails = true;
        $car = $this->car(['slug' => 'auto-x', 'dealer_slug' => 'auto-x']);

        $this->artisan('cars:sync')->assertFailed();

        $this->assertSame('available', $car->fresh()->status->value);
    }

    public function test_unreadable_vehicle_is_skipped_not_half_created(): void
    {
        $this->vehicle('zonder-prijs', ['title' => 'Opel Corsa 1.2', 'price' => 0]);

        $this->artisan('cars:sync')->assertSuccessful();

        $this->assertSame(0, Car::count());
    }

    public function test_dry_run_changes_nothing(): void
    {
        $this->vehicle('volkswagen-golf-nieuw');

        $this->artisan('cars:sync', ['--dry-run' => true])
            ->expectsOutputToContain('SYNC DRY-RUN OK')
            ->assertSuccessful();

        $this->assertSame(0, Car::count());
    }

    public function test_sell_unmatched_marks_old_unlinkable_stock_sold(): void
    {
        $this->vehicle('volkswagen-golf-nieuw');
        $old = $this->car(['slug' => 'oude-seed-auto', 'brand' => 'Renault', 'mileage' => 123]);

        $this->artisan('cars:sync', ['--sell-unmatched' => true])->assertSuccessful();

        $this->assertSame('sold', $old->fresh()->status->value);
    }
}
