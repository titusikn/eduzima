<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()->find($key);

        if (! $row || $row->value === null) {
            return $default;
        }

        $value = $row->value;

        if (! is_array($value)) {
            return $value;
        }

        if (array_key_exists('enabled', $value) && count($value) === 1) {
            return $value['enabled'];
        }

        if (array_key_exists('value', $value) && count($value) === 1) {
            return $value['value'];
        }

        return $value;
    }

    public static function setValue(string $key, mixed $value): void
    {
        $stored = match (true) {
            is_bool($value) => ['enabled' => $value],
            is_array($value) => $value,
            default => ['value' => $value],
        };

        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $stored],
        );
    }
}
