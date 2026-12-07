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
        Schema::create('procedure_devices', function (Blueprint $table) {
            
            $table->id();
            $table->foreignId('medical_procedure_id')
              ->constrained('medical_procedures');

            $table->foreignId('medical_device_id')
              ->constrained('medical_devices');

            $table->unique([
              'medical_procedure_id',
              'medical_device_id'
             ]);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('procedure_devices');
    }
};
