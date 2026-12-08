<?php

namespace App\Services;

use App\Enums\DisputeStatus;
use App\Enums\ErrandStatus;
use App\Enums\TrustLevel;
use App\Models\Dispute;
use App\Models\Review;
use App\Models\User;

class RunnerTrustLevelService
{
    public function recalculate(User $runner): TrustLevel
    {
        $completedErrands = $runner->assignedErrands()
            ->where('status', ErrandStatus::Completed->value);

        $completedCount = (clone $completedErrands)->count();

        $averageRating = Review::query()
            ->whereHas('errand', function ($query) use ($runner) {
                $query->where('runner_id', $runner->id)
                    ->where('status', ErrandStatus::Completed->value);
            })
            ->avg('rating');

        $upheldDisputeCount = Dispute::query()
            ->whereIn('status', [
                DisputeStatus::Resolved->value,
            ])
            ->whereHas('errand', function ($query) use ($runner) {
                $query->where('runner_id', $runner->id);
            })
            ->count();

        $levels = config('trust.levels', []);

        foreach (['gold', 'silver'] as $level) {
            $rules = $levels[$level] ?? [];

            if (
                ! is_numeric($rules['minimum_completed_errands'] ?? null) ||
                ! is_numeric($rules['minimum_average_rating'] ?? null) ||
                $averageRating === null
            ) {
                continue;
            }

            $maximumDisputes = $rules['maximum_upheld_disputes'] ?? null;

            if (
                is_numeric($maximumDisputes) &&
                $upheldDisputeCount > $maximumDisputes
            ) {
                continue;
            }

            if (
                $completedCount >= $rules['minimum_completed_errands'] &&
                $averageRating >= $rules['minimum_average_rating']
            ) {
                $newLevel = TrustLevel::from($level);

                $runner->trust_level = $newLevel;
                $runner->save();

                return $newLevel;
            }
        }

        $bronzeRules = $levels['bronze'] ?? [];

        if (
            is_numeric($bronzeRules['minimum_completed_errands'] ?? null) &&
            is_numeric($bronzeRules['minimum_average_rating'] ?? null) &&
            $averageRating !== null
        ) {
            $maximumDisputes = $bronzeRules['maximum_upheld_disputes'] ?? null;

            if (
                (
                    ! is_numeric($maximumDisputes) ||
                    $upheldDisputeCount <= $maximumDisputes
                ) &&
                $completedCount >= $bronzeRules['minimum_completed_errands'] &&
                $averageRating >= $bronzeRules['minimum_average_rating']
            ) {
                $runner->trust_level = TrustLevel::Bronze;
                $runner->save();

                return TrustLevel::Bronze;
            }
        }

        return $runner->trust_level ?? TrustLevel::Bronze;
    }
}
