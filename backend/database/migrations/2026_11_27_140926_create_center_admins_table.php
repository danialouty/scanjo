<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('center_admins', function (Blueprint $table) {
    $table->id();

    $table->foreignId('user_id')
          ->constrained('users');

    $table->foreignId('medical_center_id')
          ->constrained('medical_centers');

    $table->unique(['user_id', 'medical_center_id']);

    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('center_admins');
    }
};
