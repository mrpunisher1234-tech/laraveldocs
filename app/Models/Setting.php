<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * مقدار یک تنظیم را برمی‌گرداند. مقدار خالی همان نداشتن مقدار است.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value === null || $value === '' ? $default : (string) $value;
    }

    public static function put(string $key, ?string $value): void
    {
        $value = $value === null || $value === '' ? null : $value;

        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}