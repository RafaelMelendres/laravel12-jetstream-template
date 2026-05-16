<?php

namespace Tests\Support;

use App\Concerns\BelongsToCurrentTeam;
use Illuminate\Database\Eloquent\Model;

/**
 * Test fixture — minimum viable Eloquent model that uses the
 * BelongsToCurrentTeam trait. Backed by a per-test fixture table
 * (see BelongsToCurrentTeamTest::setUp).
 */
class TestScopedItem extends Model
{
    use BelongsToCurrentTeam;

    protected $table = 'test_scoped_items';

    protected $guarded = [];
}
