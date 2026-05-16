<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Multi-tenant isolation trait — Principle I (NON-NEGOTIABLE).
 *
 * Applies a global scope that restricts every query to records whose
 * `team_id` matches the authenticated user's `current_team_id` (Jetstream).
 *
 * Guarantees:
 *   - Authenticated user: only sees rows of the team they currently belong to.
 *   - No authenticated user (queue worker, console, seeder, public route):
 *     returns NOTHING by default. Callers must explicitly bypass the scope
 *     via `Model::withoutGlobalScope('current_team')` and document why.
 *   - On `create()`, the `team_id` is auto-stamped from the current user's
 *     `current_team_id`. Override by passing `team_id` explicitly.
 *
 * Bypass pattern for SuperAdmin / system code:
 *
 *     // Read across all teams — MUST log an audit entry.
 *     $rows = Model::withoutGlobalScope('current_team')->get();
 *     RecordAuditEntry::run('cross_tenant_read', ['model' => $rows]);
 */
trait BelongsToCurrentTeam
{
    public static function bootBelongsToCurrentTeam(): void
    {
        static::addGlobalScope('current_team', function (Builder $query): void {
            $teamId = static::resolveCurrentTeamId();

            if ($teamId === null) {
                // No user context → deny by default (return empty set).
                // Use Postgres-safe sentinel that never matches a bigint id.
                $query->whereRaw('1 = 0');

                return;
            }

            $query->where($query->getModel()->getTable().'.team_id', $teamId);
        });

        static::creating(function ($model): void {
            if ($model->team_id === null) {
                $teamId = static::resolveCurrentTeamId();
                if ($teamId !== null) {
                    $model->team_id = $teamId;
                }
            }
        });
    }

    /**
     * The Team this record belongs to.
     *
     * @return BelongsTo<\App\Models\Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Team::class);
    }

    /**
     * Resolve the team id for scoping. Centralized to make
     * SuperAdmin impersonation and testing easier.
     */
    protected static function resolveCurrentTeamId(): ?int
    {
        $user = auth()->user();

        return $user?->current_team_id;
    }
}
