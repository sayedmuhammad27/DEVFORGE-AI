<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class CompanySetting extends Model
{
    protected $fillable = [
        'setting_key',
        'group',
        'value',
        'value_type',
        'is_secret',
        'description',
    ];

    protected $hidden = [
        'value',
    ];

    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()->where('setting_key', $key)->first();
        if (! $row || $row->value === null) {
            return $default;
        }

        return match ($row->value_type) {
            'integer' => (int) $row->value,
            'float' => (float) $row->value,
            'boolean' => filter_var($row->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($row->value, true) ?? $default,
            default => $row->value,
        };
    }

    public static function setValue(string $key, mixed $value, string $group = 'general', string $type = 'string', ?string $description = null): self
    {
        $encoded = $type === 'json' ? json_encode($value) : (string) (is_bool($value) ? ($value ? '1' : '0') : $value);

        return static::query()->updateOrCreate(
            ['setting_key' => $key],
            [
                'group' => $group,
                'value' => $encoded,
                'value_type' => $type,
                'description' => $description,
            ]
        );
    }

    public static function setSecret(string $key, string $plainValue, string $group = 'integrations', ?string $description = null): self
    {
        return static::query()->updateOrCreate(
            ['setting_key' => $key],
            [
                'group' => $group,
                'value' => Crypt::encryptString($plainValue),
                'value_type' => 'string',
                'is_secret' => true,
                'description' => $description,
            ]
        );
    }

    public static function getSecret(string $key): ?string
    {
        $row = static::query()->where('setting_key', $key)->first();
        if (! $row || ! filled($row->value)) {
            return null;
        }

        try {
            return $row->is_secret ? Crypt::decryptString($row->value) : $row->value;
        } catch (Throwable) {
            return null;
        }
    }

    public static function hasSecret(string $key): bool
    {
        return filled(static::getSecret($key));
    }
}
