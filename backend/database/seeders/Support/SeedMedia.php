<?php

namespace Database\Seeders\Support;

/**
 * In-process registry of seeded media IDs so later seeders can reference images
 * without hard-coding auto-increment IDs.
 */
class SeedMedia
{
    /** @var array<string, int> */
    private static array $map = [];

    public static function set(string $key, int $id): void
    {
        self::$map[$key] = $id;
    }

    public static function id(string $key): ?int
    {
        return self::$map[$key] ?? null;
    }

    /** @return array<string, int> */
    public static function all(): array
    {
        return self::$map;
    }

    public static function flush(): void
    {
        self::$map = [];
    }
}
