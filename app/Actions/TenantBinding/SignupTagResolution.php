<?php

namespace App\Actions\TenantBinding;

/**
 * Immutable result of resolving a signup tag.
 *
 *  - team_id              : the Team a new user should be attached to.
 *  - affiliate_referrer_id: the Afiliado who referred the new user, if any.
 *  - source               : how the binding was decided —
 *      'gestor'            : valid Gestor tag bound the user to that Team.
 *      'affiliate'         : valid Afiliado tag — user goes to Matriz,
 *                            affiliate attribution recorded.
 *      'matriz'            : no tag was supplied.
 *      'matriz_fallback'   : tag was unknown / expired / pointed at a
 *                            blocked Gestor — silently fell back to Matriz.
 *
 * The `source` field is consumed by the audit log so the SuperAdmin can
 * see why every user ended up where they did.
 */
final readonly class SignupTagResolution
{
    public function __construct(
        public int $team_id,
        public ?int $affiliate_referrer_id,
        public string $source,
        public ?int $original_tag_id = null,
    ) {}
}
