<?php

namespace App\Services;

use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SettingsService
{
    /** @return array<string, array<string, mixed>> */
    public function schema(): array
    {
        return config('qasah.settings.groups', []);
    }

    /** @return list<string> */
    public function groupNames(): array
    {
        return array_keys($this->schema());
    }

    /** @return array<string, array<string, mixed>>|null */
    public function groupSchema(string $group): ?array
    {
        return $this->schema()[$group] ?? null;
    }

    public function get(string $key, mixed $fallback = null): mixed
    {
        $row = SiteSetting::query()->where('key', $key)->first();

        if ($row) {
            return $row->value;
        }

        $schema = $this->schema();
        [$group, $field] = array_pad(explode('.', $key, 2), 2, null);

        if ($field !== null && isset($schema[$group][$field])) {
            return $schema[$group][$field]['default'] ?? $fallback;
        }

        return $fallback;
    }

    /** @return array<string, mixed> */
    public function groupValues(string $group): array
    {
        $fields = $this->groupSchema($group);
        if ($fields === null) {
            return [];
        }

        $values = [];
        foreach ($fields as $field => $definition) {
            $values[$field] = $this->get($group.'.'.$field, $definition['default'] ?? null);
        }

        return $values;
    }

    /** @return array<string, array<string, mixed>> */
    public function allForAdmin(): array
    {
        $groups = [];
        foreach ($this->groupNames() as $group) {
            $groups[$group] = $this->groupValues($group);
        }

        return $groups;
    }

    /** @param array<string, mixed> $values */
    public function updateGroup(string $group, array $values, ?User $user = null): array
    {
        $schema = $this->groupSchema($group);
        if ($schema === null) {
            return [];
        }

        DB::transaction(function () use ($group, $schema, $values, $user) {
            foreach ($schema as $field => $definition) {
                if (! array_key_exists($field, $values)) {
                    continue;
                }

                SiteSetting::query()->updateOrCreate(
                    ['key' => $group.'.'.$field],
                    [
                        'group' => $group,
                        'value' => $values[$field],
                        'updated_by' => $user?->id,
                    ]
                );
            }
        });

        return $this->groupValues($group);
    }

    /** @return array<string, mixed> */
    public function publicSiteSettings(): array
    {
        $result = [];

        foreach ($this->schema() as $group => $fields) {
            if ($group === 'home_hero') {
                continue;
            }

            $result[$group] = $this->publicGroup($group, $fields);
        }

        return $result;
    }

    /** @return array<string, mixed> */
    public function publicHero(): array
    {
        $fields = $this->groupSchema('home_hero') ?? [];

        return $this->publicGroup('home_hero', $fields);
    }

    /** @param array<string, array<string, mixed>> $fields
     *  @return array<string, mixed>
     */
    private function publicGroup(string $group, array $fields): array
    {
        $out = [];

        foreach ($fields as $field => $definition) {
            if (! ($definition['public'] ?? false)) {
                continue;
            }

            $value = $this->get($group.'.'.$field, $definition['default'] ?? null);
            $publicKey = $definition['public_key'] ?? $field;

            if (($definition['type'] ?? null) === 'media') {
                $media = is_numeric($value) ? Media::query()->find((int) $value) : null;
                $out[$publicKey] = $media ? $media->toPublicArray() : null;
                continue;
            }

            if (($definition['type'] ?? null) === 'boolean') {
                $value = (bool) $value;
            } elseif (($definition['type'] ?? null) === 'integer') {
                $value = (int) $value;
            }

            $out[$publicKey] = $value;
        }

        return $out;
    }

    /** @return array<int, list<string>> media_id => setting keys */
    public function mediaUsageMap(): array
    {
        $mediaKeys = [];
        foreach ($this->schema() as $group => $fields) {
            foreach ($fields as $field => $definition) {
                if (($definition['type'] ?? null) === 'media') {
                    $mediaKeys[$group.'.'.$field] = true;
                }
            }
        }

        $map = [];
        foreach (SiteSetting::query()->get() as $row) {
            if (! isset($mediaKeys[$row->key])) {
                continue;
            }

            if (is_numeric($row->value)) {
                $map[(int) $row->value][] = $row->key;
            }
        }

        return $map;
    }
}
