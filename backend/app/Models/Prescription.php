<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prescription extends Model
{
    /** @use HasFactory<\Database\Factories\PrescriptionFactory> */
    use HasFactory;

    protected $fillable = ['patient_id', 'image_path', 'ai_result', 'analysis_status'];

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
}
