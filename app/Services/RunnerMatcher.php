<?php

namespace App\Services;

use App\Enums\ErrandStatus;
use App\Enums\TrustLevel;
use App\Enums\VerificationStatus;
use App\Models\Errand;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * F4: finds the runners who can take an errand, ranks them, and assigns one.
 *
 * A runner qualifies when approved and in the family member's district.
 * A runner is available when they have fewer than MAX_ACTIVE_ERRANDS
 * errands in progress. The best runner has the highest trust level, then
 * the best average rating, then the most completed errands.
 */
class RunnerMatcher
{
    public const MAX_ACTIVE_ERRANDS = 3;

    /**
     * Approved runners in the errand's district, best first, each with
     * completed_count, active_count and average_rating filled in.
     *
     * @return Collection<int, User>
     */
    public function candidates(Errand $errand): Collection
    {
        $errand->loadMissing('familyMember');

        $runners = User::runners()
            ->where('verification_status', VerificationStatus::Approved)
            ->where('district', $errand->familyMember->district)
            ->withCount([
                'assignedErrands as completed_count' => fn ($query) => $query
                    ->where('status', ErrandStatus::Completed->value),
                'assignedErrands as active_count' => fn ($query) => $query
                    ->whereIn('status', [
                        ErrandStatus::Accepted->value,
                        ErrandStatus::OnTheWay->value,
                        ErrandStatus::InProgress->value,
                    ]),
            ])
            ->get();

        $ratings = Review::query()
            ->join('errands', 'errands.id', '=', 'reviews.errand_id')
            ->whereIn('errands.runner_id', $runners->modelKeys())
            ->groupBy('errands.runner_id')
            ->selectRaw('errands.runner_id as runner_id, AVG(reviews.rating) as average_rating')
            ->pluck('average_rating', 'runner_id');

        foreach ($runners as $runner) {
            $runner->average_rating = isset($ratings[$runner->id]) ? round((float) $ratings[$runner->id], 1) : null;
        }

        return $runners
            ->sort(fn (User $a, User $b) => [$this->rank($b), $b->average_rating ?? 0, $b->completed_count, $a->id]
                <=> [$this->rank($a), $a->average_rating ?? 0, $a->completed_count, $b->id])
            ->values();
    }

    /**
     * Whether the runner can take one more errand.
     */
    public function isAvailable(User $runner): bool
    {
        return $runner->active_count < self::MAX_ACTIVE_ERRANDS;
    }

    /**
     * The best available runner for the errand, or null if there is none.
     */
    public function best(Errand $errand): ?User
    {
        return $this->candidates($errand)
            ->first(fn (User $runner) => $this->isAvailable($runner) && $this->canTake($errand, $runner));
    }

    /**
     * F18's rule, applied to F4 as well: only Gold runners can take a
     * high-value errand. The limit is config('trust.high_value_threshold_bdt');
     * while it is not set, every runner qualifies.
     */
    public function canTake(Errand $errand, User $runner): bool
    {
        $threshold = config('trust.high_value_threshold_bdt');

        if (! is_numeric($threshold)) {
            return true;
        }

        return $errand->total_cost <= (float) $threshold || $runner->trust_level === TrustLevel::Gold;
    }

    /**
     * Give the errand to the runner: it becomes ACCEPTED and gets its family OTP.
     *
     * Returns false, changing nothing, if the errand was already taken or
     * the runner is not an available match for it.
     */
    public function assign(Errand $errand, User $runner): bool
    {
        return DB::transaction(function () use ($errand, $runner) {
            $locked = Errand::query()->whereKey($errand->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ErrandStatus::Posted || $locked->runner_id !== null) {
                return false;
            }

            $match = $this->candidates($locked)->firstWhere('id', $runner->id);

            if (! $match || ! $this->isAvailable($match) || ! $this->canTake($locked, $match)) {
                return false;
            }

            do {
                $otp = (string) random_int(100000, 999999);
            } while (Errand::query()->where('otp_code', $otp)->exists());

            $locked->runner()->associate($runner);
            $locked->status = ErrandStatus::Accepted;
            $locked->otp_code = $otp;
            $locked->save();

            return true;
        });
    }

    private function rank(User $runner): int
    {
        return match ($runner->trust_level) {
            TrustLevel::Gold => 3,
            TrustLevel::Silver => 2,
            default => 1,
        };
    }
}
