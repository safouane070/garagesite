<?php

namespace App\Console\Commands;

use App\Models\CarImage;
use App\Support\ImageOptimizer;
use Illuminate\Console\Command;

/**
 * Geeft bestaande foto's alsnog hun verkleinde varianten (zie ImageOptimizer::VARIANTS) en
 * afmetingen. Idempotent: foto's die al compleet zijn worden overgeslagen.
 */
class GenerateThumbnails extends Command
{
    protected $signature = 'images:thumbs';

    protected $description = "Maakt miniaturen + afmetingen voor bestaande autofoto's.";

    public function handle(): int
    {
        [$done, $skipped] = [0, 0];

        // Eén groep: anders geldt "verder na het laatste id" van chunkById maar voor een deel van de
        // voorwaarden en blijven onleesbare foto's eindeloos terugkomen.
        CarImage::where(function ($query) {
            $query->whereNull('width');
            foreach (ImageOptimizer::VARIANTS as $column => [$width]) {
                // Zelfde grens als ImageOptimizer: smallere foto's krijgen deze maat bewust niet.
                $query->orWhere(fn ($q) => $q->whereNull($column)->where('width', '>', (int) ($width * 1.2)));
            }
        })
            ->chunkById(100, function ($images) use (&$done, &$skipped) {
                foreach ($images as $image) {
                    $info = ImageOptimizer::describeStored($image->path);
                    if ($info === null) {
                        $skipped++;

                        continue;
                    }
                    $image->update($info);
                    $done++;
                }
            });

        $this->info("Klaar: {$done} foto's voorzien van miniatuur/afmetingen, {$skipped} overgeslagen (extern of onleesbaar).");

        return self::SUCCESS;
    }
}
