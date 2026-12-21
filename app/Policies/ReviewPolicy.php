<?php

namespace App\Policies;

use App\Enums\ErrandStatus;
use App\Models\Errand;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * F9: a client may rate the runner only for their own completed errand,
 * and only once.
 */
class ReviewPolicy
{
    /**
     * Determine whether the user can rate the runner of this errand.
     */
    public function create(User $user, Errand $errand): Response
    {
        if ($errand->client_id !== $user->id) {
            return Response::deny('You can only rate the runner of your own errands.');
        }

        if ($errand->status !== ErrandStatus::Completed || $errand->runner_id === null) {
            return Response::deny('You can rate the runner only after the errand is completed.');
        }

        if ($errand->review()->exists()) {
            return Response::deny('You have already rated this errand.');
        }

        return Response::allow();
    }
}
