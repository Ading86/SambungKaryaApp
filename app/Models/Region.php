<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_umkm_area' => 'boolean', 'is_active' => 'boolean'];
    }

    public function scopeUmkmArea($q) { return $q->where('is_umkm_area', true)->where('is_active', true); }
    public function scopeActive($q) { return $q->where('is_active', true); }

    public function umkmProfiles() { return $this->hasMany(UmkmProfile::class); }
    public function talentProfiles() { return $this->hasMany(TalentProfile::class); }
}
