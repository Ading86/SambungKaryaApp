<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    protected $hidden = ['account_number'];

    protected function casts(): array
    {
        return ['account_number' => 'encrypted', 'is_default' => 'boolean'];
    }

    public function talentProfile() { return $this->belongsTo(TalentProfile::class); }

    public function safeAccountNumber(): string
    {
        try {
            return (string) $this->account_number;
        } catch (DecryptException) {
            return '(Perlu simpan ulang rekening)';
        }
    }

    public function getMaskedNumberAttribute(): string
    {
        $n = $this->safeAccountNumber();
        if ($n === '(Perlu simpan ulang rekening)') {
            return $n;
        }

        return str_repeat('•', max(strlen($n) - 4, 0)).substr($n, -4);
    }

}
