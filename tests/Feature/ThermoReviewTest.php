<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Regressies uit de grondige review van 29 december 2026. */
class ThermoReviewTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $extra = []): array
    {
        return $extra + [
            'brand' => 'Audi', 'model' => 'A3', 'year' => 2022, 'price' => 20000, 'mileage' => 1000,
            'fuel_type' => 'Benzine', 'transmission' => 'Automaat', 'color' => 'Zwart', 'status' => 'available',
        ];
    }

    public function test_malformed_campaign_link_does_not_crash_the_site(): void
    {
        $this->get('/?utm_source[]=x')->assertOk()->assertSessionHas('lead_source.source', 'Direct');
    }

    /** PNG met een kleurenpalet (schermafbeelding, Paint): GD kan die niet rechtstreeks naar WebP schrijven. */
    public function test_palette_png_can_be_uploaded(): void
    {
        Storage::fake('public');
        $img = imagecreatetruecolor(800, 600);
        imagefilledrectangle($img, 0, 0, 400, 600, imagecolorallocate($img, 200, 30, 40));
        imagetruecolortopalette($img, false, 64);
        $path = tempnam(sys_get_temp_dir(), 'car').'.png';
        imagepng($img, $path);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.cars.store'), $this->form(['images' => [new UploadedFile($path, 'foto.png', 'image/png', null, true)]]))
            ->assertSessionHasNoErrors()->assertRedirect();

        $stored = Storage::disk('public')->get(Car::sole()->images()->sole()->path);
        $this->assertSame([800, 600], array_slice(getimagesizefromstring($stored), 0, 2));
    }

    /** De sync neemt modeljaar +1 aan; dan moet de beheerder zo'n auto ook kunnen opslaan. */
    public function test_next_model_year_can_be_saved_like_the_sync_does(): void
    {
        $car = Car::factory()->create(['year' => now()->year + 1]);

        $this->actingAs(User::factory()->create())->get(route('admin.cars.edit', $car))
            ->assertSee('max="'.(now()->year + 1).'"', false);
        $this->patch(route('admin.cars.update', $car), $this->form(['year' => $car->year]))->assertSessionHasNoErrors();
        $this->patch(route('admin.cars.update', $car), $this->form(['year' => $car->year + 1]))->assertSessionHasErrors('year');
    }

    public function test_search_text_has_no_accents(): void
    {
        $car = Car::factory()->create(['brand' => 'Škoda', 'model' => 'Octavia', 'body_type' => 'Coupé', 'status' => 'available']);

        $this->assertStringStartsWith('skoda octavia', $car->searchText());
        $this->get(route('cars.index'))->assertSee('data-name="'.$car->searchText().'"', false);
    }
}
