<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = ['patient_id', 'appointment_slot_id', 'medical_procedure_id', 'status', 'notes'];

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function slot(): BelongsTo { return $this->belongsTo(AppointmentSlot::class, 'appointment_slot_id'); }
    public function procedure(): BelongsTo { return $this->belongsTo(MedicalProcedure::class, 'medical_procedure_id'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
}
