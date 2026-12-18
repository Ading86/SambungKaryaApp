<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => ApplicationStatus::class, 'shortlisted_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    public function project() { return $this->belongsTo(Project::class); }
    public function talentProfile() { return $this->belongsTo(TalentProfile::class); }
    public function portfolioItems() { return $this->belongsToMany(PortfolioItem::class, 'application_portfolio_items')->using(ApplicationPortfolioItem::class); }
    public function collaboration() { return $this->hasOne(Collaboration::class); }

}
