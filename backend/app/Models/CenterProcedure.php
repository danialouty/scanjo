<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CenterProcedure extends Model
{
    /** @use HasFactory<\Database\Factories\CenterProcedureFactory> */
    use HasFactory;

    protected $fillable = ['medical_center_id', 'medical_procedure_id'];

    public function medicalCenter(): BelongsTo { return $this->belongsTo(MedicalCenter::class); }
    public function medicalProcedure(): BelongsTo { return $this->belongsTo(MedicalProcedure::class); }
}
