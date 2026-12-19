<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CenterProcedure extends Model
{
    /** @use HasFactory<\Database\Factories\CenterProcedureFactory> */
    use HasFactory;

    protected $fillable = ['medical_center_id', 'medical_procedure_id', 'full_price', 'deposit_percentage'];

    protected function casts(): array
    {
        return ['full_price' => 'decimal:3', 'deposit_percentage' => 'decimal:2'];
    }

    public function medicalCenter(): BelongsTo { return $this->belongsTo(MedicalCenter::class); }
    public function medicalProcedure(): BelongsTo { return $this->belongsTo(MedicalProcedure::class); }
}
