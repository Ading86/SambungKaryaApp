<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    protected $hidden = ['snap_token', 'raw_notification'];

    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'paid_at' => 'datetime', 'raw_notification' => 'array'];
    }

    public function collaboration() { return $this->belongsTo(Collaboration::class); }

}
