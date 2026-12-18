<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UmkmProfile extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function region() { return $this->belongsTo(Region::class); }
    public function businessType() { return $this->belongsTo(BusinessType::class); }
    public function projects() { return $this->hasMany(Project::class); }

    /** Syarat lengkap profil UMKM sebelum verifikasi admin: nama usaha, deskripsi, jenis, wilayah, WA, alamat, koordinat Maps, dan foto toko. */
    public function isComplete(): bool
    {
        return filled($this->business_name)
            && filled($this->description)
            && (bool) $this->business_type_id
            && (bool) $this->region_id
            && filled($this->phone)
            && filled($this->address)
            && $this->latitude !== null
            && $this->longitude !== null
            && filled($this->store_photo_path);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function googleMapsUrl(): ?string
    {
        return $this->hasCoordinates()
            ? 'https://www.google.com/maps?q='.$this->latitude.','.$this->longitude
            : null;
    }
}
