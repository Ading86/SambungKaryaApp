<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';
    protected $guarded = ['id'];

    private const CACHE_KEY = 'app.settings';

    public static function all_(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->get()
            ->mapWithKeys(fn ($s) => [$s->key => [$s->value, $s->type]])->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::all_();
        if (! isset($all[$key])) {
            return $default;
        }
        [$value, $type] = $all[$key];

        return match ($type) {
            'int' => (int) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default => $value,
        };
    }

    public static function int(string $key, int $default = 0): int { return (int) static::get($key, $default); }
    public static function bool(string $key, bool $default = false): bool { return (bool) static::get($key, $default); }

    public static function put(string $key, mixed $value): void
    {
        static::where('key', $key)->update(['value' => is_bool($value) ? (int) $value : (string) $value]);
        Cache::forget(self::CACHE_KEY);
    }
}
