<?php

namespace App\Models;

use App\Concerns\BelongsToCurrentTeam;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Custom transaction category owned by a Team (system) or a User
 * (personal). `is_system=true` flags categories planted by seeders
 * and never deleted from the UI. The PlatformLimit
 * `custom_categories_cap` (FR-043) is enforced in the create action.
 */
class Category extends Model
{
    use BelongsToCurrentTeam;

    /** @use HasFactory<\Database\Factories\CategoryFactory> */
    use HasFactory;

    protected $fillable = [
        'team_id',
        'user_id',
        'name',
        'kind',
        'icon_slug',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
