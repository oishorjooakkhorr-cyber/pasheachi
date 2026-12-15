<?php

namespace App\Services;

use App\Enums\ErrandStatus;
use App\Enums\TrustLevel;
use App\Models\Errand;
use App\Models\User;

/**
 * F12/F18: shared workload and high-value eligibility rules.
 */
class RunnerEligibilityService
{
    public const MAX_ACTIVE_ERRANDS = 3;

    /** @return array<string> */
    public static function activeStatuses(): array
    {
        return [
            ErrandStatus::Accepted->value,
            ErrandStatus::OnTheWay->value,
            ErrandStatus::InProgress->value,
        ];
    }

    public function activeCount(User $runner): int
    {
        return $runner->assignedErrands()->whereIn('status', self::activeStatuses())->count();
    }

    public function isHighValue(Errand $errand): bool
    {
        $threshold = config('trust.high_value_threshold_bdt');

        return is_numeric($threshold) && $errand->total_cost > (float) $threshold;
    }

    public function meetsTrustRequirement(User $runner, Errand $errand): bool
    {
        return ! $this->isHighValue($errand) || $runner->trust_level === TrustLevel::Gold;
    }
}
