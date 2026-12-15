<?php

namespace App\Policies;

use App\Models\RecurringErrand;
use App\Models\User;

/**
 * F7: only the client who set up a monthly errand may edit, pause or resume it.
 */
class RecurringErrandPolicy
{
    /**
     * Determine whether the user can edit, pause or resume the monthly errand.
     */
    public function update(User $user, RecurringErrand $recurringErrand): bool
    {
        return $recurringErrand->client_id === $user->id;
    }
}
