<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Services\SettingsService;
use Database\Seeders\Support\SeedMedia;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $schema = config('qasah.settings.groups', []);
        $adminId = \App\Models\User::query()->where('role', 'admin')->orderBy('id')->value('id');

        $mediaOverrides = [
            'brand.logo_media_id' => SeedMedia::id('logo'),
            'home_hero.media_id' => SeedMedia::id('hero'),
            'seo.og_media_id' => SeedMedia::id('hero'),
        ];

        foreach ($schema as $group => $fields) {
            foreach ($fields as $field => $definition) {
                $key = $group.'.'.$field;
                $value = $definition['default'] ?? null;

                if (array_key_exists($key, $mediaOverrides) && $mediaOverrides[$key] !== null) {
                    $value = $mediaOverrides[$key];
                }

                SiteSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'group' => $group,
                        'value' => $value,
                        'updated_by' => $adminId,
                    ]
                );
            }
        }

        // Sanity: schema accessor exists for later admin reads.
        app(SettingsService::class)->allForAdmin();
    }
}
