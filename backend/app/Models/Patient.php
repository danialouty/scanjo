<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    /** @use HasFactory<\Database\Factories\PatientFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'national_number', 'phone', 'date_of_birth', 'sex', 'address', 'medical_conditions', 'surgeries', 'medications'];

    protected function casts(): array { return ['date_of_birth' => 'date', 'medical_conditions' => 'array', 'surgeries' => 'array', 'medications' => 'array']; }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function allergies(): HasMany { return $this->hasMany(PatientAllergy::class); }
    public function prescriptions(): HasMany { return $this->hasMany(Prescription::class); }
}
