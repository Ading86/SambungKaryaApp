<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ApplicationPortfolioItem extends Pivot
{
    use HasUuids;

    protected $table = 'application_portfolio_items';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';
}
