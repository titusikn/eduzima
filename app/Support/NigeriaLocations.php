<?php

namespace App\Support;

use Illuminate\Support\Collection;

class NigeriaLocations
{
    protected static ?Collection $data = null;

    public static function isNigeria(?string $country): bool
    {
        return in_array($country, ['Nigeria', 'Federal Republic of Nigeria'], true);
    }

    public static function states(): array
    {
        return self::dataset()
            ->keys()
            ->sort()
            ->values()
            ->all();
    }

    public static function lgas(?string $state): array
    {
        if (! $state) {
            return [];
        }

        $lgas = self::dataset()->get($state)['lgas'] ?? [];

        return collect($lgas)->sort()->values()->all();
    }

    protected static function dataset(): Collection
    {
        if (self::$data !== null) {
            return self::$data;
        }

        $path = database_path('data/nigeria_states_lgas.json');

        if (! file_exists($path)) {
            return self::$data = collect();
        }

        $items = json_decode(file_get_contents($path), true) ?? [];

        return self::$data = collect($items)->keyBy('state');
    }
}
