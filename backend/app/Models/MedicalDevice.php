<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicalDevice extends Model
{
    /** @use HasFactory<\Database\Factories\MedicalDeviceFactory> */
    use HasFactory;

    protected $fillable = ['name', 'type', 'description', 'preparation_instructions'];

    public function centerDevices(): HasMany { return $this->hasMany(CenterDevice::class); }
    public function centers(): BelongsToMany
    {
        return $this->belongsToMany(MedicalCenter::class, 'center_devices')->withPivot(['id', 'status', 'notes'])->withTimestamps();
    }
    public function procedureDevices(): HasMany { return $this->hasMany(ProcedureDevice::class); }
    public function procedures(): BelongsToMany
    {
        return $this->belongsToMany(MedicalProcedure::class, 'procedure_devices')->withPivot('id')->withTimestamps();
    }
}
