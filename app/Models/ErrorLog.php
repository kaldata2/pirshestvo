<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErrorLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_seen_at' => 'datetime'];

    /** Записва грешка; същата грешка само увеличава брояча. Никога не хвърля. */
    public static function record(\Throwable $e): void
    {
        try {
            $file = str_replace(base_path().'/', '', $e->getFile());
            $hash = sha1(get_class($e).'|'.$file.'|'.$e->getLine().'|'.mb_substr($e->getMessage(), 0, 200));
            $request = app()->runningInConsole() ? null : request();
            $data = [
                'type' => get_class($e), 'message' => mb_substr($e->getMessage(), 0, 2000), 'file' => mb_substr($file, 0, 250), 'line' => $e->getLine(),
                'url' => $request ? mb_substr($request->fullUrl(), 0, 500) : 'artisan '.implode(' ', array_slice($_SERVER['argv'] ?? [], 1, 3)),
                'method' => $request?->method(),
                'trace' => mb_substr(str_replace(base_path().'/', '', $e->getTraceAsString()), 0, 6000),
                'last_seen_at' => now(),
            ];
            $row = static::where('hash', $hash)->first();
            if ($row) {
                // Поправена грешка, която се появи пак, се отваря отново.
                $row->update($data + ['count' => $row->count + 1, 'status' => 'open']);
            } else {
                static::create($data + ['hash' => $hash]);
            }
            // Старите записи се чистят сами: поправените след 30 дни, останалите след 90.
            if (random_int(1, 50) === 1) {
                static::where('status', 'fixed')->where('last_seen_at', '<', now()->subDays(30))->delete();
                static::where('last_seen_at', '<', now()->subDays(90))->delete();
            }
        } catch (\Throwable) {
        }
    }
}
