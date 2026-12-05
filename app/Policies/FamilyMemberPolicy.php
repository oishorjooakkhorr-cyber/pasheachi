<?php

namespace App\Policies;

use App\Models\FamilyMember;
use App\Models\User;

/**
 * F1: only the client who added a family member may change or remove them.
 * F6: only that client may see the family member's care history.
 */
class FamilyMemberPolicy
{
    /**
     * Determine whether the user can see the family member's care history.
     */
    public function view(User $user, FamilyMember $familyMember): bool
    {
        return $familyMember->client_id === $user->id;
    }

    /**
     * Determine whether the user can edit the family member.
     */
    public function update(User $user, FamilyMember $familyMember): bool
    {
        return $familyMember->client_id === $user->id;
    }

    /**
     * Determine whether the user can remove the family member.
     */
    public function delete(User $user, FamilyMember $familyMember): bool
    {
        return $familyMember->client_id === $user->id;
    }
}
