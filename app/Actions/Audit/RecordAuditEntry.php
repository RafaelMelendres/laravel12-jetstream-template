<?php

namespace App\Actions\Audit;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * Single entrypoint for writing an audit log entry. Wraps
 * spatie/activitylog and enforces:
 *
 *  - every entry carries a correlation_id (so a SuperAdmin can trace a
 *    cross-action lifecycle, e.g. webhook → split → wallet entry → audit);
 *  - causer is auto-resolved from auth() when omitted, with `system` as
 *    fallback for jobs/console;
 *  - target_team_id is captured from the subject when the subject has a
 *    team_id (FR-019 / FR-053 / FR-059 cross-tenant audit visibility);
 *  - actor_role is recorded (`super_admin`, `gestor`, `affiliate`,
 *    `end_user`, or `system`) so SuperAdmin filters work without joining.
 *
 * Conventions for `event`: snake_case lowercase, prefixed by domain.
 * Examples: `monetary_access.granted`, `wallet_entry.promoted`,
 * `webhook.invalid_signature`, `gestor.blocked`, `lgpd.anonymized`.
 *
 * Usage:
 *   RecordAuditEntry::run(
 *       event: 'monetary_access.granted',
 *       subject: $grant,
 *       properties: ['notes' => 'consent confirmed via Livewire'],
 *   );
 */
class RecordAuditEntry
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function run(
        string $event,
        ?Model $subject = null,
        ?User $causer = null,
        array $properties = [],
        ?string $description = null,
        ?string $correlationId = null,
    ): Activity {
        $causer ??= auth()->user();
        $actorRole = static::resolveActorRole($causer);
        $targetTeamId = static::resolveTargetTeamId($subject);

        $properties = array_merge($properties, [
            'correlation_id' => $correlationId ?? (string) Str::uuid(),
            'actor_role' => $actorRole,
            'target_team_id' => $targetTeamId,
        ]);

        $logger = activity('default')->event($event);

        if ($causer instanceof User) {
            $logger = $logger->causedBy($causer);
        }
        if ($subject !== null) {
            $logger = $logger->performedOn($subject);
        }

        $logger->withProperties($properties);

        /** @var Activity $activity */
        $activity = $logger->log($description ?? $event);

        return $activity;
    }

    protected static function resolveActorRole(?User $causer): string
    {
        if (! $causer instanceof User) {
            return 'system';
        }
        if ($causer->is_super_admin) {
            return 'super_admin';
        }
        $currentTeam = $causer->currentTeam;
        if ($currentTeam instanceof Team
            && $currentTeam->user_id === $causer->id
            && ! $currentTeam->is_matriz) {
            return 'gestor';
        }
        if ($causer->is_affiliate) {
            return 'affiliate';
        }

        return 'end_user';
    }

    protected static function resolveTargetTeamId(?Model $subject): ?int
    {
        if ($subject === null) {
            return null;
        }
        if ($subject instanceof Team) {
            return $subject->getKey();
        }
        if (array_key_exists('team_id', $subject->getAttributes())) {
            $value = $subject->getAttribute('team_id');

            return $value !== null ? (int) $value : null;
        }

        return null;
    }
}
