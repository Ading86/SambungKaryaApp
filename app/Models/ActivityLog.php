<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'datetime'];
    }

    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
    public function subject() { return $this->morphTo(); }

    public static function record(string $action, ?Model $subject = null, int|string|null $actorId = null, ?string $from = null, ?string $to = null, array $meta = []): self
    {
        return static::create([
            'actor_id' => $actorId ?? auth()->id(),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'meta' => $meta ?: null,
        ]);
    }
}
