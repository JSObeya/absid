<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemSetting extends Model
{
    protected $fillable = ['group', 'key', 'value', 'type', 'is_public', 'updated_by'];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    private const CACHE_KEY = 'absid.system_settings.v2';

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            // Store plain PHP arrays (not Eloquent models/collections) so Laravel 13's
            // serializable_classes=false cache protection never yields __PHP_Incomplete_Class.
            $all = Cache::remember(self::CACHE_KEY, 300, function (): array {
                $rows = [];
                foreach (static::query()->get(['key', 'type', 'value']) as $row) {
                    $rows[$row->key] = [
                        'type' => (string) $row->type,
                        'value' => $row->value,
                    ];
                }

                return $rows;
            });

            if (! is_array($all) || ! array_key_exists($key, $all)) {
                return $default;
            }

            $setting = $all[$key];

            return match ($setting['type']) {
                'boolean' => filter_var($setting['value'], FILTER_VALIDATE_BOOLEAN),
                'integer' => (int) $setting['value'],
                'json' => json_decode((string) $setting['value'], true) ?? $default,
                default => ($setting['value'] === '' || $setting['value'] === null) ? $default : $setting['value'],
            };
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, mixed $value, string $group = 'general', string $type = 'string', bool $isPublic = false, ?int $updatedBy = null): self
    {
        $stored = match ($type) {
            'boolean' => $value ? '1' : '0',
            'json' => json_encode($value),
            default => $value !== null ? (string) $value : '',
        };

        $setting = static::updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $stored,
                'type' => $type,
                'is_public' => $isPublic,
                'updated_by' => $updatedBy,
            ]
        );

        Cache::forget('absid.system_settings');
        Cache::forget(self::CACHE_KEY);

        return $setting;
    }
}
