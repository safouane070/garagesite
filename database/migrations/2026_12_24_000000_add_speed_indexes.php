<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexen voor de zoekopdrachten van bijna elke pagina. Alleen toevoegen: er verandert
 * geen data. SQLite en Postgres maken bij een foreign key niet zelf een index (MySQL wel).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_images', function (Blueprint $table) {
            $table->index(['car_id', 'is_primary', 'sort_order']); // omslagfoto + galerij
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->index('car_id'); // aantal aanvragen per auto in het beheer
        });
    }

    public function down(): void
    {
        // MySQL eist een index op elke foreign key. Zet daarom eerst de oorspronkelijke terug.
        foreach (['car_images', 'leads'] as $name) {
            if (! Schema::hasIndex($name, "{$name}_car_id_foreign")) {
                Schema::table($name, fn (Blueprint $table) => $table->index('car_id', "{$name}_car_id_foreign"));
            }
        }

        Schema::table('car_images', fn (Blueprint $table) => $table->dropIndex(['car_id', 'is_primary', 'sort_order']));
        Schema::table('leads', fn (Blueprint $table) => $table->dropIndex(['car_id']));
    }
};
