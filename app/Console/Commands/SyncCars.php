<?php

namespace App\Console\Commands;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Support\CarDescription;
use App\Support\DealerSite;
use App\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Houdt de voorraad gelijk met de dealersite (dagelijks ingepland):
 *  - nieuwe auto's op de dealersite → aangemaakt (met foto's en opties);
 *  - auto's die van de dealersite verdwijnen → op "verkocht" (niet gewist, zodat
 *    ze in "met trots verkocht" blijven staan);
 *  - gewijzigde auto's → prijs/kilometerstand bijgewerkt.
 *
 * Koppelen gebeurt op slug en — als die verschilt — op identiteit (merk +
 * bouwjaar + kilometerstand), zodat er geen dubbele auto's ontstaan.
 * Ongekoppelde auto's (bv. handmatig in het beheer aangemaakt) blijven met rust;
 * alleen met --sell-unmatched worden ze bewust op verkocht gezet.
 *
 * Eerst wordt berekend wat er verdwijnt; lijkt dat verdacht veel (bron veranderd
 * of storing), dan stopt het vóór de eerste wijziging.
 */
// Isolatable: met --isolated deelt elke aanroep (opstart-sync én planning) één slot,
// anders maken twee gelijktijdige runs dezelfde nieuwe auto twee keer aan.
class SyncCars extends Command implements Isolatable
{
    protected $signature = "cars:sync
        {--dry-run : Toon wat er zou veranderen, maar wijzig niets}
        {--force : Ook doorgaan als verdacht veel auto's verdwenen lijken}
        {--limit=0 : Maximaal zoveel nieuwe auto's aanmaken (0 = alle)}
        {--sell-unmatched : Zet niet-verkochte auto's die nergens aan te koppelen zijn op verkocht (eenmalig, na controle)}
        {--require-parse-ratio= : Faal als minder dan dit deel van de nieuwe auto's leesbaar is (0-1)}
        {--refresh-photos : Alle gekoppelde auto's opnieuw lezen en onvolledige fotogalerijen aanvullen}
        {--max-photos=0 : Hoogstens zoveel foto's per auto (0 = alle; de demo gebruikt dit om de schijf klein te houden)}";

    protected $description = 'Synchroniseert de voorraad met de dealersite (nieuw, verkocht, prijswijzigingen).';

    private const MAX_GONE_RATIO = 0.5;

    /** Kilometerstand mag iets verschillen (proefritten, afronding). */
    private const MILEAGE_TOLERANCE = 500;

    private bool $dry = false;

    public function handle(): int
    {
        $this->dry = (bool) $this->option('dry-run');

        try {
            $vehicles = collect(DealerSite::vehicles())->keyBy('slug');
        } catch (\Throwable $e) {
            $this->error('Voorraadlijst van de dealersite niet op te halen — niets gewijzigd. '.$e->getMessage());

            return self::FAILURE;
        }
        if ($vehicles->isEmpty()) {
            $this->error('De dealersite gaf een lege voorraadlijst — niets gewijzigd.');

            return self::FAILURE;
        }

        // 1. Koppelen op slug: niet-verkochte, ongekoppelde auto's aan vrije dealer-slugs.
        $linkedSlugs = Car::whereNotNull('dealer_slug')->pluck('dealer_slug')->all();
        $unlinked = Car::whereNull('dealer_slug')->where('status', '!=', CarStatus::Sold->value)->get();
        $slugLinks = DealerSite::match($unlinked, array_values(array_diff($vehicles->keys()->all(), $linkedSlugs)));
        foreach ($unlinked->whereIn('id', array_keys($slugLinks)) as $car) {
            $car->dealer_slug = $slugLinks[$car->id];
        }

        $managed = Car::whereNotNull('dealer_slug')->get()->merge($unlinked->whereIn('id', array_keys($slugLinks)));

        // Weer op de dealersite én daar na ons "verkocht" nog bewerkt: de dealer had de
        // advertentie even offline (bv. foto's wisselen) tijdens een sync. Zonder dit bleef
        // zo'n auto voorgoed verkocht. Zette de beheerder hem zelf op verkocht en haalde de
        // dealer de (ongewijzigde) advertentie nog niet weg, dan blijft hij verkocht.
        $revived = $managed->filter(fn (Car $c) => $c->status === CarStatus::Sold
            && $vehicles->has($c->dealer_slug)
            && Carbon::parse($vehicles[$c->dealer_slug]['modified'])->gt($c->sold_at ?? $c->updated_at));
        $active = $managed->filter(fn (Car $c) => $c->status !== CarStatus::Sold || $revived->contains($c));
        $pool = $unlinked->whereNotIn('id', array_keys($slugLinks))->values();

        // 2. Verdwenen van de dealersite — veiligheidscheck vóór enige wijziging.
        $gone = $active->reject(fn (Car $c) => $vehicles->has($c->dealer_slug));
        if ($active->count() > 2 && $gone->count() / $active->count() > self::MAX_GONE_RATIO && ! $this->option('force')) {
            $this->error(sprintf(
                "Gestopt vóór enige wijziging: %d van de %d gekoppelde auto's lijkt verdwenen. Dat wijst eerder op een "
                .'veranderde of haperende dealersite dan op een lege voorraad. Controleer de site; weet je het zeker, gebruik --force.',
                $gone->count(), $active->count()
            ));

            return self::FAILURE;
        }

        $managedSlugs = $managed->pluck('dealer_slug')->all();
        $new = $vehicles->reject(fn ($v) => in_array($v['slug'], $managedSlugs, true));
        $knownModels = Car::query()->distinct()->pluck('model')->filter()->all();

        $this->line(sprintf(
            "%s — dealersite: %d auto's · op slug gekoppeld: %d · verdwenen → verkocht: %d · te verwerken: %d",
            $this->dry ? 'DRY-RUN' : 'SYNC', $vehicles->count(), $managed->count(), $gone->count(), $new->count()
        ));

        if (! $this->dry) {
            foreach ($managed as $car) {
                if ($car->isDirty('dealer_slug')) {
                    $car->save();
                }
            }
            foreach ($gone as $car) {
                $car->update(['status' => CarStatus::Sold]);
                $this->line("  verkocht: {$car->title()}");
            }
            foreach ($revived as $car) {
                $car->update(['status' => CarStatus::Available]);
                $this->line("  weer te koop: {$car->title()}");
            }
        } else {
            $gone->each(fn (Car $c) => $this->line("  zou op verkocht gaan: {$c->title()}"));
            $revived->each(fn (Car $c) => $this->line("  zou weer te koop staan: {$c->title()}"));
        }

        [$updated, $updateFailed, $updateRead] = $this->dry ? [0, 0, 0] : $this->updateChanged($active->diff($gone), $vehicles, $knownModels);

        // 3. Nieuw of op identiteit te koppelen.
        [$created, $twinned, $failed] = [0, 0, 0];
        $limit = (int) $this->option('limit');
        foreach ($new as $v) {
            // Limiet bereikt en niets meer te koppelen: verder lezen kost alleen tijd (2,5 s per aanvraag).
            if ($limit > 0 && $created >= $limit && $pool->isEmpty()) {
                break;
            }
            $data = $this->read($v, $knownModels);
            if (is_string($data)) {
                $this->warn("  niet leesbaar ({$data}): {$v['title']}");
                $failed++;

                continue;
            }

            if ($twin = $this->findTwin($pool, $data)) {
                $pool = $pool->reject(fn (Car $c) => $c->id === $twin->id)->values();
                $this->line('  '.($this->dry ? 'zou koppelen' : 'gekoppeld').": {$twin->title()} ↔ {$v['title']}");
                if (! $this->dry) {
                    // Zijn eigen foto's blijven staan, tenzij de dealer er een ander aantal heeft.
                    $this->applyUpdate($twin->fill(['dealer_slug' => $v['slug'], 'dealer_media_id' => $v['media'] ?: null]), $data, $v);
                }
                $twinned++;

                continue;
            }

            if ($limit > 0 && $created >= $limit) {
                continue;
            }
            if ($this->dry) {
                $this->line(sprintf("  zou nieuw worden: %s %s — %s · € %s · %d foto's",
                    $data['brand'], $data['model'], $data['variant'] ?? '', number_format($data['price'], 0, ',', '.'), count($data['photos'])));
                $created++;
            } elseif ($this->createFromDealer($v, $data)) {
                $created++;
            } else {
                $failed++;
            }
        }

        // 4. Wat nergens aan te koppelen is (handmatige auto's, of oude voorraad).
        foreach ($pool as $car) {
            if ($this->option('sell-unmatched') && ! $this->dry) {
                $car->update(['status' => CarStatus::Sold]);
                $this->line("  niet op de dealersite → verkocht: {$car->title()}");
            } else {
                $this->line("  niet gekoppeld (blijft staan): {$car->title()}");
            }
        }

        // Over alles wat gelezen werd (nieuw én bijgewerkt): breekt de dealer zijn template,
        // dan faalt ook het bijwerken van prijzen, en dat moet de foutmail opleveren.
        $read = $new->count() + $updateRead;
        $readable = $read === 0 ? 1.0 : ($read - $failed - $updateFailed) / $read;
        $this->info(sprintf(
            '%s: %d nieuw, %d op identiteit gekoppeld, %d verkocht, %d bijgewerkt, %d niet leesbaar/overgeslagen, %d niet gekoppeld. Leesbaar: %d%%.',
            $this->dry ? 'Dry-run (niets gewijzigd)' : 'Klaar',
            $created, $twinned, $gone->count(), $updated, $failed + $updateFailed, $pool->count(), round($readable * 100)
        ));

        $required = $this->option('require-parse-ratio');
        if ($required !== null && $readable < (float) $required) {
            $this->error('Te weinig leesbaar voor een betrouwbare sync.');

            return self::FAILURE;
        }
        if ($this->dry) {
            $this->info('SYNC DRY-RUN OK');
        }

        return self::SUCCESS;
    }

    /** Dezelfde fysieke auto: zelfde merk en bouwjaar, kilometerstand vrijwel gelijk. */
    private function findTwin(Collection $pool, array $data): ?Car
    {
        return $pool
            ->filter(fn (Car $c) => mb_strtolower($c->brand) === mb_strtolower($data['brand'])
                && (int) $c->year === $data['year']
                && abs((int) $c->mileage - $data['mileage']) <= self::MILEAGE_TOLERANCE)
            ->sortBy(fn (Car $c) => abs((int) $c->mileage - $data['mileage']))
            ->first();
    }

    /**
     * Prijs/kilometerstand bijwerken van gekoppelde auto's die op de dealersite gewijzigd zijn.
     *
     * @return array{0:int,1:int,2:int} [bijgewerkt, niet leesbaar, gelezen]
     */
    private function updateChanged(Collection $cars, Collection $vehicles, array $knownModels): array
    {
        [$updated, $failed, $read] = [0, 0, 0];
        foreach ($cars as $car) {
            $v = $vehicles[$car->dealer_slug];
            // Nieuw medianummer = foto's vervangen. Ook als de auto zelf al bijgewerkt is: dan mislukte het ophalen eerder.
            $unchanged = $car->dealer_modified_at && Carbon::parse($v['modified'])->lte($car->dealer_modified_at)
                && (! $v['media'] || $car->dealer_media_id === null || $car->dealer_media_id === $v['media']);
            if (! $this->option('refresh-photos') && $unchanged) {
                continue;
            }

            $read++;
            $data = $this->read($v, $knownModels);
            if (is_string($data)) {
                $this->warn("  niet bijgewerkt ({$data}): {$car->title()}");
                $failed++;

                continue;
            }
            $updated += $this->applyUpdate($car, $data, $v) ? 1 : 0;
        }

        return [$updated, $failed, $read];
    }

    /** @return bool of er inhoudelijk iets veranderde */
    private function applyUpdate(Car $car, array $data, array $v): bool
    {
        $changed = false;
        if ((int) $car->price !== $data['price']) {
            $this->line(sprintf('  prijs %s: € %s → € %s', $car->title(), number_format((float) $car->price, 0, ',', '.'), number_format($data['price'], 0, ',', '.')));
            $car->price = $data['price'];
            $changed = true;
        }
        if ((int) $car->mileage !== $data['mileage']) {
            $car->mileage = $data['mileage'];
            $changed = true;
        }
        // Alleen aanzetten: wat de beheerder als BTW-auto markeerde, zet de sync nooit uit.
        if (($data['vat_deductible'] ?? false) && ! $car->vat_deductible) {
            $car->vat_deductible = true;
            $changed = true;
        }
        if (empty($car->options) && $data['options'] !== []) {
            $car->options = $data['options'];
            $changed = true;
        }
        if (CarDescription::isReplaceable($car->description)) {
            $car->description = CarDescription::for($car);
        }
        $car->dealer_modified_at = Carbon::parse($v['modified']);
        $car->save();

        $photosChanged = $v['media'] > 0 && $car->dealer_media_id !== $v['media'];
        if (($photosChanged || count($data['photos']) !== $car->images()->count()) && $this->replacePhotos($car, $data['photos'])) {
            $car->update(['dealer_media_id' => $v['media'] ?: null]); // pas onthouden als het gelukt is
            $changed = true;
        }

        return $changed;
    }

    /**
     * Galerij gelijk trekken met de dealersite (bv. 5 of 10 foto's terwijl de dealer
     * er 30 heeft, met het interieur achteraan). Eerst alles downloaden; pas als dat
     * compleet is (of in elk geval méér oplevert) worden de oude foto's in één keer
     * vervangen. Mislukt het, dan blijft de oude galerij staan.
     */
    private function replacePhotos(Car $car, array $urls): bool
    {
        $old = $car->images()->get();
        $new = $this->storePhotos($urls, "cars/{$car->slug}");

        if (count($new) !== count($urls) && count($new) <= $old->count()) {
            foreach ($new as $stored) {
                Storage::disk('public')->delete(array_filter(Arr::only($stored, ['path', ...array_keys(ImageOptimizer::VARIANTS)])));
            }
            $this->warn("  foto's niet vervangen (download onvolledig): {$car->title()}");

            return false;
        }

        DB::transaction(function () use ($car, $old, $new) {
            $car->images()->whereKey($old->modelKeys())->delete();
            foreach ($new as $i => $stored) {
                $car->images()->create($stored + ['is_primary' => $i === 0, 'sort_order' => $i]);
            }
        });
        $old->each->deleteFiles();

        $this->line("  foto's: {$car->title()} {$old->count()} → ".count($new));

        return true;
    }

    /**
     * Crash-bestendig: eerst alle foto's als bestanden binnenhalen, pas daarna
     * de auto + fotoregels in één transactie. Valt het proces halverwege om
     * (bv. geheugen), dan staat er géén halve auto in de database; de volgende
     * run ruimt de losse bestanden op en probeert het opnieuw.
     */
    private function createFromDealer(array $v, array $data): bool
    {
        $slug = Car::makeUniqueSlug(trim("{$data['brand']} {$data['model']} {$data['variant']}"));
        $dir = "cars/{$slug}";

        try {
            Storage::disk('public')->deleteDirectory($dir); // resten van een eerdere mislukte poging
            $paths = $this->storePhotos($data['photos'], $dir);
            if ($paths === []) {
                throw new \RuntimeException('geen enkele foto te downloaden');
            }

            $car = DB::transaction(function () use ($v, $data, $slug, $paths) {
                $car = Car::create([
                    'slug' => $slug,
                    'brand' => $data['brand'], 'model' => $data['model'], 'variant' => $data['variant'],
                    'year' => $data['year'], 'price' => $data['price'], 'mileage' => $data['mileage'],
                    'fuel_type' => $data['fuel_type'], 'transmission' => $data['transmission'],
                    'color' => $data['color'], 'body_type' => $data['body_type'],
                    'specs' => $data['specs'] ?: null, 'options' => $data['options'] ?: null,
                    'status' => CarStatus::Available, 'is_featured' => false,
                    'vat_deductible' => $data['vat_deductible'] ?? false,
                    'dealer_slug' => $v['slug'], 'dealer_modified_at' => Carbon::parse($v['modified']),
                    'dealer_media_id' => $v['media'] ?: null,
                ]);
                $car->description = CarDescription::for($car);
                $car->save();

                foreach ($paths as $i => $stored) {
                    $car->images()->create($stored + ['is_primary' => $i === 0, 'sort_order' => $i]);
                }

                return $car;
            });

            $this->line("  nieuw: {$car->title()} (".count($paths)." foto's)");

            return true;
        } catch (\Throwable $e) {
            Storage::disk('public')->deleteDirectory($dir);
            $this->warn("  overgeslagen ({$e->getMessage()}): {$v['title']}");

            return false;
        }
    }

    /** @return list<array{path:string,thumb_path:?string,width:?int,height:?int}> in galerijvolgorde */
    private function storePhotos(array $urls, string $dir): array
    {
        $paths = [];
        $urls = array_values($urls);
        // Tegelijk downloaden (±3,7 s → <1 s per auto); verkleinen blijft na elkaar.
        foreach (DealerSite::downloadAll($urls) as $i => $binary) {
            $url = $urls[$i];
            if ($binary === null) {
                continue;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'dealer');
            file_put_contents($tmp, $binary);
            try {
                $paths[] = ImageOptimizer::store(new UploadedFile($tmp, basename(parse_url($url, PHP_URL_PATH)), null, null, true), $dir);
            } finally {
                @unlink($tmp);
                // De HTTP-client houdt elk antwoord (±1 MB foto) vast in kringverwijzingen;
                // zonder dit loopt het geheugen per auto ±25 MB op tot de limiet.
                gc_collect_cycles();
            }
        }

        return $paths;
    }

    /** Voertuigpagina ophalen + uitlezen. Array = gegevens, string = reden. */
    private function read(array $v, array $knownModels): array|string
    {
        try {
            $html = DealerSite::page($v['link']);
            if ($html === null) {
                return 'pagina niet bereikbaar';
            }

            $data = DealerSite::parse($html, $v['title'], $v['cover'] ?? DealerSite::mediaUrl($v['media']), $knownModels);
            if (is_array($data)) {
                $data['photos'] = DealerSite::replaceBannerCover($data['photos']);
            }
            // Gelijk verdeeld over de galerij: de buitenkant staat voorop, het interieur achteraan.
            if (is_array($data) && ($max = (int) $this->option('max-photos')) > 0 && count($data['photos']) > $max) {
                $last = count($data['photos']) - 1;
                $data['photos'] = array_map(fn ($i) => $data['photos'][$max > 1 ? (int) round($i * $last / ($max - 1)) : 0], range(0, $max - 1));
            }

            return $data;
        } catch (\Throwable $e) {
            return 'fout bij ophalen: '.$e->getMessage();
        }
    }
}
