<?php

namespace App\Portal\Services;

use App\Portal\Models\PortalSetting;
use Illuminate\Support\Facades\Cache;

class PortalSettingsService
{
    protected const CACHE_KEY = 'portal_settings_all';

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function getString(string $key, string $default = ''): string
    {
        $value = $this->get($key, $default);

        return is_string($value) ? $value : (string) $value;
    }

    public function getBool(string $key, bool $default = false): bool
    {
        return (bool) $this->get($key, $default);
    }

    public function getInt(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function () {
            return PortalSetting::query()
                ->pluck('value', 'key')
                ->map(fn ($value) => is_array($value) && array_key_exists('v', $value) ? $value['v'] : $value)
                ->all();
        });
    }

    public function set(string $key, mixed $value): void
    {
        PortalSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => ['v' => $value]]
        );

        Cache::forget(self::CACHE_KEY);
    }

    /** @param  array<string, mixed>  $settings */
    public function setMany(array $settings): void
    {
        foreach ($settings as $key => $value) {
            $this->set($key, $value);
        }
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return [
            'portal_name' => config('cbt_portal.name'),
            'registration_enabled' => true,
            'support_email' => '',
            'announcement' => '',
            'jamb_timed_minutes' => config('cbt_portal.jamb.timed_duration_minutes'),
            'post_utme_timed_minutes' => config('cbt_portal.post_utme.timed_duration_minutes'),
            'group_max_members' => config('cbt_portal.study_groups.default_max_members'),
        ];
    }

    /** @return array<string, mixed> */
    public function merged(): array
    {
        return array_merge($this->defaults(), $this->all());
    }
}
