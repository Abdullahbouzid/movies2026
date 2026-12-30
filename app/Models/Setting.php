<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const TREASURY_OPENING_BALANCE = 'treasury_opening_balance';
    public const CURRENCY = 'currency';
    public const TV_REFRESH_SECONDS = 'tv_refresh_seconds';
    public const TV_ROTATE_SECONDS = 'tv_rotate_seconds';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = Cache::rememberForever('setting.' . $key, fn () => static::where('key', $key)->value('value'));

        return $value ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => is_scalar($value) || $value === null ? $value : json_encode($value)]);
        Cache::forget('setting.' . $key);
    }

    public static function money(float|int|string|null $amount): string
    {
        return number_format((float) $amount, 2) . ' ' . static::get(self::CURRENCY, 'د.ل');
    }
}
