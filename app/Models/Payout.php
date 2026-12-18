<?php

namespace App\Models;

use App\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payout extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => PayoutStatus::class, 'processed_at' => 'datetime'];
    }

    public function collaboration() { return $this->belongsTo(Collaboration::class); }
    public function talentProfile() { return $this->belongsTo(TalentProfile::class); }
    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function processor() { return $this->belongsTo(User::class, 'processed_by'); }

}
