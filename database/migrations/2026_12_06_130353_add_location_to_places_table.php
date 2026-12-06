<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->decimal('place_lat', 10, 7)->nullable()->after('place_address');
            $table->decimal('place_lng', 10, 7)->nullable()->after('place_lat');
        });
    }

    public function down(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->dropColumn(['place_lat', 'place_lng']);
        });
    }
};