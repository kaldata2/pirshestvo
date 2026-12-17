<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    /** Стойност на настройка (с кеш). */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('settings:all', fn () => static::query()->pluck('value', 'key')->map(fn ($v) => is_string($v) ? json_decode($v, true) : $v)->all());

        return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '' ? $all[$key] : $default;
    }

    /** Тайна стойност (ключ за плащания и др.) - пази се шифрована. */
    public static function secret(string $key): ?string
    {
        $value = static::get($key);
        try {
            return $value ? decrypt($value) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings:all');
    }
}
