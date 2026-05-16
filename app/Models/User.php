<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Jetstream\HasTeams;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;

    use HasProfilePhoto;

    /*
     * Trait collision: Laravel\Jetstream\HasTeams and Spatie\Permission\HasRoles
     * both define teams(). Jetstream's teams() is the canonical Eloquent
     * relation we use everywhere ($user->teams, $user->currentTeam) — keep
     * that one and alias Spatie's helper to spatieTeams() for the rare cases
     * where we need to introspect the spatie/permission internals.
     */
    use HasRoles, HasTeams {
        HasTeams::teams insteadof HasRoles;
        HasRoles::teams as spatieTeams;
    }
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'pronouns',
        'preferred_name',
        'email',
        'password',
        'social_provider',
        'social_subject_id',
        'is_super_admin',
        'is_affiliate',
        'affiliate_approved_dual_role',
        'affiliate_referrer_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
        'social_subject_id',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'is_affiliate' => 'boolean',
            'affiliate_approved_dual_role' => 'boolean',
            'anonymized_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
        ];
    }

    /**
     * The Afiliado who referred this user, if any (FR-003, US1).
     *
     * @return BelongsTo<User, $this>
     */
    public function affiliateReferrer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'affiliate_referrer_id');
    }

    /**
     * SuperAdmin role check (Principle II canonical role).
     */
    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    /**
     * Afiliado capability check (research D-01 — capability, not a 4th role).
     */
    public function isAffiliate(): bool
    {
        return (bool) $this->is_affiliate;
    }

    /**
     * Has 2FA been confirmed? Required by FR-005 for any wallet-affecting
     * action and gated at the middleware layer (EnsureTwoFactorActive, T199).
     */
    public function hasTwoFactorEnabled(): bool
    {
        return ! is_null($this->two_factor_confirmed_at);
    }

    /**
     * Filament 5 gate. Returning true here delegates the panel-specific
     * authorization to our middleware chain (EnsureSuperAdmin /
     * EnsureGestorRole + RejectBlockedGestor), which is the canonical
     * Principle II enforcement layer. Filament's own check would otherwise
     * 403 in non-local environments before our middleware runs.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}
