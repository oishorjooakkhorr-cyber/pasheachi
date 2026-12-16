<?php

namespace App\Services;

use App\Enums\DisputeStatus;
use App\Enums\ErrandStatus;
use App\Enums\TrustLevel;
use App\Models\Dispute;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * F18: one source for the statistics used in the profile and trust calculation.
 */
class RunnerTrustLevelService
{
    public const MIN_RATING = 1;

    public const MAX_RATING = 5;

    /** @return array{completedErrandsCount: int, averageRating: float|null, upheldDisputesCount: int} */
    public function statistics(User $runner): array
    {
        $completedErrandsCount = $runner->assignedErrands()
            ->where('status', ErrandStatus::Completed->value)
            ->count();

        // F18: review stars are 1–5; invalid legacy/imported ratings must
        // not inflate or depress the runner's calculated score.
        $averageRating = Review::query()
            ->whereBetween('rating', [self::MIN_RATING, self::MAX_RATING])
            ->whereHas('errand', fn ($query) => $query->where('runner_id', $runner->id)
                ->where('status', ErrandStatus::Completed->value))
            ->avg('rating');

        $upheldDisputesCount = Dispute::query()
            ->where('status', DisputeStatus::Resolved->value)
            ->whereHas('errand', fn ($query) => $query->where('runner_id', $runner->id))
            ->count();

        return [
            'completedErrandsCount' => $completedErrandsCount,
            'averageRating' => $averageRating !== null ? (float) $averageRating : null,
            'upheldDisputesCount' => $upheldDisputesCount,
        ];
    }

    public function recalculate(User $runner): TrustLevel
    {
        return DB::transaction(function () use ($runner) {
            $locked = User::query()->whereKey($runner->id)->lockForUpdate()->firstOrFail();
            $stats = $this->statistics($locked);
            $anyConfigured = false;
            $newLevel = null;

            // Check highest level first. If no higher rule is met, Bronze is
            // the fallback, including demotion after a bad rating/dispute.
            foreach ([TrustLevel::Gold, TrustLevel::Silver] as $level) {
                $rules = config('trust.levels.'.$level->value, []);

                if (! is_numeric($rules['minimum_completed_errands'] ?? null)
                    || ! is_numeric($rules['minimum_average_rating'] ?? null)) {
                    continue;
                }

                $anyConfigured = true;
                $maxDisputes = $rules['maximum_upheld_disputes'] ?? null;

                if ($stats['averageRating'] !== null
                    && $stats['completedErrandsCount'] >= $rules['minimum_completed_errands']
                    && $stats['averageRating'] >= $rules['minimum_average_rating']
                    && (! is_numeric($maxDisputes) || $stats['upheldDisputesCount'] <= $maxDisputes)) {
                    $newLevel = $level;
                    break;
                }
            }

            // Preserve existing levels only when all promotion rules are disabled.
            $newLevel ??= $anyConfigured ? TrustLevel::Bronze : ($locked->trust_level ?? TrustLevel::Bronze);

            if ($locked->trust_level !== $newLevel) {
                $locked->trust_level = $newLevel;
                $locked->save();
            }

            return $newLevel;
        });
    }
}
