<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortfolioMedia extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    public function item() { return $this->belongsTo(PortfolioItem::class, 'portfolio_item_id'); }


    /** Path berawalan images/ = aset bawaan seeder; selain itu berada di disk public. */
    public function getUrlAttribute(): string
    {
        if ($this->type === 'video_link') {
            return $this->path_or_url;
        }
        if (str_starts_with($this->path_or_url, 'images/')) {
            return asset($this->path_or_url);
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->path_or_url);
    }

    public function getThumbUrlAttribute(): string
    {
        if ($this->thumb_path) {
            return \Illuminate\Support\Facades\Storage::disk('public')->url($this->thumb_path);
        }

        return $this->url;
    }

    /** Embed aman untuk YouTube/Vimeo (Drive hanya tautan). */
    public function getEmbedUrlAttribute(): ?string
    {
        if ($this->type !== 'video_link') {
            return null;
        }
        $u = $this->path_or_url;
        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]{6,})~', $u, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (preg_match('~vimeo\.com/(\d+)~', $u, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return null;
    }
}
