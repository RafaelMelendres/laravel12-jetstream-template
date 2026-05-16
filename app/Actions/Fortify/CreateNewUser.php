<?php

namespace App\Actions\Fortify;

use App\Actions\Audit\RecordAuditEntry;
use App\Actions\TenantBinding\ResolveSignupTag;
use App\Actions\TenantBinding\SignupTagResolution;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Create a newly registered user.
     *
     * Honors the multi-tenant onboarding decision (US1 / FR-003):
     *   - reads the signup_tag cookie set by SignupTagController.
     *   - resolves it to a SignupTagResolution.
     *   - attaches the user to the resolved Team (Gestor or Matriz).
     *   - records affiliate_referrer_id when the tag was Affiliate-bound.
     *   - writes the personal team Jetstream expects (separate row).
     *   - sets `current_team_id` to the resolved team (not personal_team)
     *     so the user lands directly inside the Gestor's tenant scope.
     *   - emits an audit entry tying the new User to the original tag id.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ])->validate();

        $resolution = $this->resolveTag();

        return DB::transaction(function () use ($input, $resolution) {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
                'affiliate_referrer_id' => $resolution->affiliate_referrer_id,
            ]);

            $this->createPersonalTeam($user);
            $this->attachToResolvedTeam($user, $resolution);

            RecordAuditEntry::run(
                event: 'user.signup_tag_resolved',
                subject: $user,
                causer: $user,
                properties: [
                    'tag_source' => $resolution->source,
                    'original_tag_id' => $resolution->original_tag_id,
                    'bound_team_id' => $resolution->team_id,
                    'affiliate_referrer_id' => $resolution->affiliate_referrer_id,
                ],
            );

            return $user;
        });
    }

    /**
     * Resolve the signup tag from the request cookie set by
     * SignupTagController. Falls back gracefully when no request context
     * exists (e.g., programmatic user creation in tests).
     */
    protected function resolveTag(): SignupTagResolution
    {
        $code = null;
        $request = request();
        if ($request instanceof Request) {
            $code = $request->cookie('signup_tag') ?: null;
        }

        return ResolveSignupTag::run($code);
    }

    /**
     * Create a personal team for the user (Jetstream convention).
     */
    protected function createPersonalTeam(User $user): void
    {
        $user->ownedTeams()->save(Team::forceCreate([
            'user_id' => $user->id,
            'name' => explode(' ', $user->name, 2)[0]."'s Team",
            'personal_team' => true,
        ]));
    }

    /**
     * Attach the user to the resolved tenant (Gestor or Matriz) and set
     * current_team_id so they land inside that scope on first login.
     */
    protected function attachToResolvedTeam(User $user, SignupTagResolution $resolution): void
    {
        $team = Team::withoutGlobalScope('current_team')->findOrFail($resolution->team_id);

        // If the resolved team is the user's own personal team (rare —
        // would only happen if the personal-team row was created with the
        // same id as Matriz, which is impossible because Matriz pre-exists),
        // skip the pivot insert.
        if ($team->user_id !== $user->id && ! $user->belongsToTeam($team)) {
            $user->teams()->attach($team, ['role' => 'end_user']);
        }

        $user->forceFill(['current_team_id' => $team->id])->save();
    }
}
