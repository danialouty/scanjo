<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_centers', fn (Blueprint $table) => $table->string('google_place_id')->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('medical_centers', fn (Blueprint $table) => $table->dropUnique(['google_place_id']));
        Schema::table('medical_centers', fn (Blueprint $table) => $table->dropColumn('google_place_id'));
    }
};
