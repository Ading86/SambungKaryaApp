<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TalentProfile extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['skills' => 'array', 'social_links' => 'array', 'onboarded_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function region() { return $this->belongsTo(Region::class); }
    public function portfolioItems() { return $this->hasMany(PortfolioItem::class)->orderBy('sort_order'); }
    public function applications() { return $this->hasMany(Application::class); }
    public function payouts() { return $this->hasMany(Payout::class); }
    public function collaborations() { return $this->hasMany(Collaboration::class); }
    public function bankAccounts() { return $this->hasMany(BankAccount::class); }
    public function defaultBankAccount() { return $this->hasOne(BankAccount::class)->where('is_default', true); }

    /** Ulasan yang diterima talenta (lewat kolaborasi). */
    public function reviewsReceived() { return $this->hasManyThrough(Review::class, User::class, 'id', 'reviewee_id', 'user_id', 'id'); }
}
