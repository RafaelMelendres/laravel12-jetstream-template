<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * Global key/value configuration managed by the SuperAdmin (FR-043).
 *
 * Convention: keys are snake_case lowercase. Values are strings; cast on
 * read with `intVal()`, `boolVal()`, or `jsonVal()` if the caller knows
 * the type. Cached for the lifetime of the request — call `Cache::forget`
 * via the model's `saved` event after writes.
 */
class PlatformLimit extends Model
{
    /** @use HasFactory<\Database\Factories\PlatformLimitFactory> */
    use HasFactory;

    protected $fillable = ['key', 'value', 'description', 'updated_by_user_id'];

    protected static function booted(): void
    {
        static::saved(function (self $row): void {
            Cache::forget(self::cacheKey($row->key));
        });
        static::deleted(function (self $row): void {
            Cache::forget(self::cacheKey($row->key));
        });
    }

    /**
     * Read a limit, cached. Returns $default if the key is unknown.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        return Cache::rememberForever(self::cacheKey($key), function () use ($key, $default) {
            $row = self::query()->where('key', $key)->first();

            return $row?->value ?? $default;
        });
    }

    /**
     * Read a limit and cast to int. Throws if missing or non-numeric.
     */
    public static function intVal(string $key, ?int $default = null): int
    {
        $raw = self::get($key, $default !== null ? (string) $default : null);
        if ($raw === null || ! is_numeric($raw)) {
            throw new \RuntimeException("PlatformLimit '{$key}' is not numeric: ".var_export($raw, true));
        }

        return (int) $raw;
    }

    /**
     * Write a limit. Idempotent: `firstOrCreate` + update.
     */
    public static function set(string $key, string|int|bool|float $value, ?string $description = null, ?int $updatedByUserId = null): self
    {
        $row = self::firstOrNew(['key' => $key]);
        $row->value = (string) (is_bool($value) ? ($value ? '1' : '0') : $value);
        if ($description !== null) {
            $row->description = $description;
        }
        if ($updatedByUserId !== null) {
            $row->updated_by_user_id = $updatedByUserId;
        }
        $row->save();

        return $row;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    protected static function cacheKey(string $key): string
    {
        return 'platform_limit:'.$key;
    }
}
