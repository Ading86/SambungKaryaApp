<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortfolioItem extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    public function talentProfile() { return $this->belongsTo(TalentProfile::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function media() { return $this->hasMany(PortfolioMedia::class)->orderBy('sort_order'); }

}
