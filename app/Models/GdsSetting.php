<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class GdsSetting extends Model
{
    protected $table = 'gds_settings';

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function verifyPin(string $pin): bool
    {
        $stored = static::getValue('pin_kesiswaan');
        if ($stored === null) {
            return $pin === '1234';
        }
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2b$')) {
            return Hash::check($pin, $stored);
        }
        return hash_equals($stored, $pin);
    }
}
