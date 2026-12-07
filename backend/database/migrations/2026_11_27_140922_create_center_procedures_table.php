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
        Schema::create('center_procedures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_center_id')
            ->constrained('medical_centers');

            $table->foreignId('medical_procedure_id')
            ->constrained('medical_procedures');

            $table->unique(['medical_center_id', 'medical_procedure_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('center_procedures');
    }
};
