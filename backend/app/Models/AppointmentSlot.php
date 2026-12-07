<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppointmentSlot extends Model
{
    /** @use HasFactory<\Database\Factories\AppointmentSlotFactory> */
    use HasFactory;

    protected $fillable = ['center_device_id', 'starts_at', 'ends_at', 'status'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function centerDevice(): BelongsTo { return $this->belongsTo(CenterDevice::class); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
}
