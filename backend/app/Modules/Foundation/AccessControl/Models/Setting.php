<?php

namespace App\Modules\Foundation\AccessControl\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'label', 'group'];

    protected $casts = [
        'value' => 'string',
    ];

    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        if (!$setting) {
            return $default;
        }

        return match ($setting->type) {
            'number' => is_numeric($setting->value) ? (float) $setting->value : $default,
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($setting->value, true),
            default => $setting->value,
        };
    }

    public static function set(string $key, $value): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => is_array($value) ? json_encode($value) : (string) $value]
        );
    }

    public static function getGroup(string $group): array
    {
        return static::where('group', $group)
            ->get()
            ->mapWithKeys(fn($s) => [$s->key => match ($s->type) {
                'number' => is_numeric($s->value) ? (float) $s->value : $s->value,
                'boolean' => filter_var($s->value, FILTER_VALIDATE_BOOLEAN),
                default => $s->value,
            }])
            ->toArray();
    }

    public static function getAll(): array
    {
        return static::all()
            ->mapWithKeys(fn($s) => [$s->key => match ($s->type) {
                'number' => is_numeric($s->value) ? (float) $s->value : $s->value,
                'boolean' => filter_var($s->value, FILTER_VALIDATE_BOOLEAN),
                default => $s->value,
            }])
            ->toArray();
    }
}