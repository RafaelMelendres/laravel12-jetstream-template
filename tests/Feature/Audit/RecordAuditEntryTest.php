<?php

namespace Tests\Feature\Audit;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\MultiTenantTestCase;

/**
 * FR-019, FR-053, FR-059 + EC06/EC07/EC08 — every commercially-relevant
 * mutation MUST leave a traceable audit row with a correlation_id.
 *
 * The Action is the single entrypoint. These tests pin its contract:
 *  - correlation_id ALWAYS present (auto-generated when omitted).
 *  - causer auto-resolved from auth() when null.
 *  - actor_role correctly derived from user state.
 *  - target_team_id correctly derived from subject.
 *  - 'system' role used when no authenticated causer.
 */
class RecordAuditEntryTest extends MultiTenantTestCase
{
    use RefreshDatabase;

    public function test_records_entry_with_auto_correlation_id_and_resolved_causer(): void
    {
        ['user' => $user, 'team' => $team] = $this->actingInFreshTenant();

        $subject = $team; // any model works
        $activity = RecordAuditEntry::run(
            event: 'test.event',
            subject: $subject,
            properties: ['notes' => 'hello'],
        );

        $this->assertInstanceOf(Activity::class, $activity);
        $this->assertSame('test.event', $activity->event);
        $this->assertSame($user->id, $activity->causer_id);
        $this->assertSame(User::class, $activity->causer_type);
        $this->assertSame(Team::class, $activity->subject_type);
        $this->assertSame($team->id, $activity->subject_id);

        $props = $activity->properties;
        $this->assertNotEmpty($props['correlation_id']);
        $this->assertSame('hello', $props['notes']);
        $this->assertSame($team->id, $props['target_team_id']);
    }

    public function test_honors_explicit_correlation_id(): void
    {
        $this->actingInFreshTenant();
        $cid = 'cid-1234-abcd';

        $activity = RecordAuditEntry::run(
            event: 'test.with_cid',
            correlationId: $cid,
        );

        $this->assertSame($cid, $activity->properties['correlation_id']);
    }

    public function test_actor_role_is_super_admin_when_user_has_flag(): void
    {
        ['user' => $user] = $this->actingInFreshTenant();
        $user->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($user->fresh());

        $activity = RecordAuditEntry::run(event: 'test.role_check');

        $this->assertSame('super_admin', $activity->properties['actor_role']);
    }

    public function test_actor_role_is_gestor_when_user_owns_non_matriz_team(): void
    {
        ['user' => $user, 'team' => $team] = $this->actingInFreshTenant();
        $this->assertSame($user->id, $team->user_id);
        $this->assertFalse((bool) $team->is_matriz);

        $activity = RecordAuditEntry::run(event: 'test.role_check');

        $this->assertSame('gestor', $activity->properties['actor_role']);
    }

    public function test_actor_role_is_affiliate_when_user_has_capability_but_is_not_gestor(): void
    {
        $user = User::factory()->withPersonalTeam()->create(['is_affiliate' => true]);
        // Personal team is owned by the user; we need the current team to be
        // NOT owned by them so the "gestor" check fails. Use a team they're
        // attached to but don't own.
        $hostUser = User::factory()->withPersonalTeam()->create();
        $hostTeam = Team::factory()->create(['user_id' => $hostUser->id, 'personal_team' => false]);
        $user->teams()->attach($hostTeam, ['role' => 'editor']);
        $user->forceFill(['current_team_id' => $hostTeam->id])->save();
        $this->actingAs($user->fresh());

        $activity = RecordAuditEntry::run(event: 'test.role_check');

        $this->assertSame('affiliate', $activity->properties['actor_role']);
    }

    public function test_actor_role_is_system_when_unauthenticated(): void
    {
        $this->assertNull(auth()->user());

        $activity = RecordAuditEntry::run(event: 'test.system');

        $this->assertSame('system', $activity->properties['actor_role']);
        $this->assertNull($activity->causer_id);
    }

    public function test_target_team_id_resolved_from_subject_with_team_id_column(): void
    {
        ['user' => $user, 'team' => $team] = $this->actingInFreshTenant();

        // Fake subject with team_id attribute.
        $subject = new class extends \Illuminate\Database\Eloquent\Model
        {
            protected $table = 'no_such_table';

            protected $guarded = [];

            public $incrementing = false;

            protected $keyType = 'string';
        };
        $subject->forceFill(['id' => 'fake-1', 'team_id' => $team->id]);

        $activity = RecordAuditEntry::run(event: 'test.team_id', subject: $subject);

        $this->assertSame($team->id, $activity->properties['target_team_id']);
    }

    public function test_target_team_id_is_null_when_no_subject(): void
    {
        $this->actingInFreshTenant();

        $activity = RecordAuditEntry::run(event: 'test.no_subject');

        $this->assertNull($activity->properties['target_team_id']);
    }

    public function test_explicit_causer_overrides_auth(): void
    {
        ['user' => $sessionUser] = $this->actingInFreshTenant();
        $otherUser = User::factory()->withPersonalTeam()->create();

        $activity = RecordAuditEntry::run(event: 'test.explicit_causer', causer: $otherUser);

        $this->assertSame($otherUser->id, $activity->causer_id);
        $this->assertNotSame($sessionUser->id, $activity->causer_id);
    }
}
