<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicalProcedure extends Model
{
    /** @use HasFactory<\Database\Factories\MedicalProcedureFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description', 'preparation_instructions'];

    public function centerProcedures(): HasMany { return $this->hasMany(CenterProcedure::class); }
    public function centers(): BelongsToMany
    {
        return $this->belongsToMany(MedicalCenter::class, 'center_procedures')->withPivot('id')->withTimestamps();
    }
    public function procedureDevices(): HasMany { return $this->hasMany(ProcedureDevice::class); }
    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(MedicalDevice::class, 'procedure_devices')->withPivot('id')->withTimestamps();
    }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
}
