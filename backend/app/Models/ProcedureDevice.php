<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcedureDevice extends Model
{
    /** @use HasFactory<\Database\Factories\ProcedureDeviceFactory> */
    use HasFactory;

    protected $fillable = ['medical_procedure_id', 'medical_device_id'];

    public function medicalProcedure(): BelongsTo { return $this->belongsTo(MedicalProcedure::class); }
    public function medicalDevice(): BelongsTo { return $this->belongsTo(MedicalDevice::class); }
}
