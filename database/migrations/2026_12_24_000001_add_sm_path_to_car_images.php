<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Extra fotomaat van 400 px voor de kaartjes. Bestaande foto's: php artisan images:thumbs. */
    public function up(): void
    {
        Schema::table('car_images', function (Blueprint $table) {
            $table->string('sm_path')->nullable()->after('xs_path');
        });
    }

    public function down(): void
    {
        Schema::table('car_images', function (Blueprint $table) {
            $table->dropColumn('sm_path');
        });
    }
};
