<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CenterDevice extends Model
{
    /** @use HasFactory<\Database\Factories\CenterDeviceFactory> */
    use HasFactory;

    protected $fillable = ['medical_center_id', 'medical_device_id', 'status', 'notes'];

    public function medicalCenter(): BelongsTo { return $this->belongsTo(MedicalCenter::class); }
    public function medicalDevice(): BelongsTo { return $this->belongsTo(MedicalDevice::class); }
    public function appointmentSlots(): HasMany { return $this->hasMany(AppointmentSlot::class); }
}
