<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Jetstream\Events\TeamCreated;
use Laravel\Jetstream\Events\TeamDeleted;
use Laravel\Jetstream\Events\TeamUpdated;
use Laravel\Jetstream\Team as JetstreamTeam;

class Team extends JetstreamTeam
{
    /** @use HasFactory<\Database\Factories\TeamFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'personal_team',
        'is_matriz',
        'is_blocked',
        'blocked_at',
        'blocked_reason',
        'brand_primary_color',
        'brand_secondary_color',
        'brand_logo_path',
        'support_whatsapp',
        'default_split_super_admin_pct',
        'default_split_gestor_pct',
        'default_split_affiliate_pct',
    ];

    /**
     * The event map for the model.
     *
     * @var array<string, class-string>
     */
    protected $dispatchesEvents = [
        'created' => TeamCreated::class,
        'updated' => TeamUpdated::class,
        'deleted' => TeamDeleted::class,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'personal_team' => 'boolean',
            'is_matriz' => 'boolean',
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
            'default_split_super_admin_pct' => 'integer',
            'default_split_gestor_pct' => 'integer',
            'default_split_affiliate_pct' => 'integer',
        ];
    }

    /**
     * True when this team carries a complete per-Gestor default split
     * (FR-025 precedence level 2). The tri-state DB constraint guarantees
     * either all three columns are set OR none are.
     */
    public function hasCustomDefaultSplit(): bool
    {
        return ! is_null($this->default_split_super_admin_pct);
    }
}
