<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function admin(): User
    {
        return User::query()->where('email', config('qasah.demo.admin_email'))->firstOrFail();
    }

    protected function editor(): User
    {
        return User::query()->where('email', config('qasah.demo.editor_email'))->firstOrFail();
    }

    protected function actingAsAdmin(): static
    {
        return $this->actingAs($this->admin(), 'sanctum');
    }

    protected function actingAsEditor(): static
    {
        return $this->actingAs($this->editor(), 'sanctum');
    }

    /** Freeze "now" to a business-timezone wall-clock time. */
    protected function freezeLocal(string $localDateTime): void
    {
        $utc = CarbonImmutable::parse($localDateTime, 'Asia/Hebron')->utc();
        $this->travelTo($utc);
    }
}
