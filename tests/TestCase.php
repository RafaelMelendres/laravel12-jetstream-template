<?php

namespace Tests;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Multi-tenant invariant: Matriz must exist before any signup flow can
     * resolve a tenant binding (US1 / ResolveSignupTag). In production
     * MatrizTeamSeeder guarantees this; in test environments with
     * RefreshDatabase we ensure it via this hook so existing Jetstream
     * tests (RegistrationTest etc.) continue to pass without modification.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if ($this->shouldEnsureMatriz()) {
            $this->ensureMatrizExists();
        }
    }

    protected function shouldEnsureMatriz(): bool
    {
        // RefreshDatabase replaces the DB before each test; we re-seed the
        // Matriz here unconditionally to match production reality.
        return in_array(
            \Illuminate\Foundation\Testing\RefreshDatabase::class,
            class_uses_recursive(static::class),
            true
        );
    }

    protected function ensureMatrizExists(): void
    {
        $existing = Team::query()->withoutGlobalScope('current_team')
            ->where('is_matriz', true)
            ->first();
        if ($existing !== null) {
            return;
        }

        $superAdmin = User::factory()->create([
            'name' => 'Matriz SuperAdmin (test invariant)',
            'is_super_admin' => true,
        ]);
        Team::factory()->create([
            'user_id' => $superAdmin->id,
            'name' => 'Matriz',
            'personal_team' => false,
            'is_matriz' => true,
        ]);
    }
}
