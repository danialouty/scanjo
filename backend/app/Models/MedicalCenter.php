<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicalCenter extends Model
{
    /** @use HasFactory<\Database\Factories\MedicalCenterFactory> */
    use HasFactory;

    protected $fillable = ['name', 'city', 'address', 'phone', 'email', 'latitude', 'longitude', 'description', 'image_url', 'website_url'];

    public function centerDevices(): HasMany { return $this->hasMany(CenterDevice::class); }
    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(MedicalDevice::class, 'center_devices')->withPivot(['id', 'status', 'notes'])->withTimestamps();
    }
    public function centerProcedures(): HasMany { return $this->hasMany(CenterProcedure::class); }
    public function procedures(): BelongsToMany
    {
        return $this->belongsToMany(MedicalProcedure::class, 'center_procedures')->withPivot(['id', 'full_price', 'deposit_percentage'])->withTimestamps();
    }
    public function admins(): HasMany { return $this->hasMany(CenterAdmin::class); }
    public function adminUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'center_admins')
            ->withPivot('id')
            ->withTimestamps();
    }
}
