<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Nummer van de hoofdfoto op de dealersite: vervangt de dealer zijn foto's, dan verandert dit. */
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->unsignedBigInteger('dealer_media_id')->nullable()->after('dealer_modified_at');
        });
    }

    public function down(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->dropColumn('dealer_media_id');
        });
    }
};
