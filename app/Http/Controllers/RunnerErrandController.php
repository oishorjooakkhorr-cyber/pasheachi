<?php

namespace App\Http\Controllers;

use App\Enums\ErrandStatus;
use App\Enums\TrustLevel;
use App\Enums\VerificationStatus;
use App\Models\Errand;
use App\Models\User;
use App\Services\RunnerEligibilityService;
use App\Services\RunnerTrustLevelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * F12: browse and accept open errands in the runner's own district.
 */
class RunnerErrandController extends Controller
{
    public function __construct(
        private RunnerEligibilityService $eligibility,
        private RunnerTrustLevelService $trustService
    ) {}

    public function index(Request $request): View
    {
        $runner = $request->user();
        $trustLevel = $this->trustService->recalculate($runner);

        $errands = Errand::query()
            ->with(['familyMember', 'category'])
            ->where('status', ErrandStatus::Posted)
            ->whereNull('runner_id')
            ->whereHas('familyMember', fn ($query) => $query->where('district', $runner->district))
            ->orderByDesc('is_urgent')
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->paginate(15);

        return view('runner.errands.index', [
            'errands' => $errands,
            'activeCount' => $this->eligibility->activeCount($runner),
            'activeLimit' => RunnerEligibilityService::MAX_ACTIVE_ERRANDS,
            'isGold' => $trustLevel === TrustLevel::Gold,
            'highValueIds' => $errands->getCollection()
                ->filter(fn (Errand $errand) => $this->eligibility->isHighValue($errand))
                ->pluck('id')->all(),
        ]);
    }

    public function accept(Request $request, Errand $errand): RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $errand) {
            // Lock the runner as well as the errand: two different errands
            // cannot simultaneously take the same runner past the workload limit.
            $runner = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($runner->isRunner() && $runner->verification_status === VerificationStatus::Approved, 403);

            $locked = Errand::query()->whereKey($errand->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ErrandStatus::Posted || $locked->runner_id !== null) {
                return 'unavailable';
            }

            abort_unless(
                $locked->familyMember->district === $runner->district,
                403,
                'You can only accept errands from your own district.'
            );

            // Recheck current ratings/disputes before considering a high-value
            // errand, even if the runner has not opened their profile.
            $runner->trust_level = $this->trustService->recalculate($runner);

            if (! $this->eligibility->meetsTrustRequirement($runner, $locked)) {
                return 'trust_required';
            }

            if ($this->eligibility->activeCount($runner) >= RunnerEligibilityService::MAX_ACTIVE_ERRANDS) {
                return 'at_capacity';
            }

            // An OTP belongs to this errand and is consumed on completion.
            do {
                $otp = (string) random_int(100000, 999999);
            } while (Errand::query()->where('otp_code', $otp)->exists());

            $locked->runner()->associate($runner);
            $locked->status = ErrandStatus::Accepted;
            $locked->otp_code = $otp;
            $locked->save();

            return 'accepted';
        }, 3);

        return match ($result) {
            'accepted' => redirect()->route('runner.errands.index')
                ->with('success', 'Errand accepted successfully!'),
            'trust_required' => redirect()->route('runner.errands.index')->with('error', 'Only Gold runners can accept high-value errands.'),
            'at_capacity' => redirect()->route('runner.errands.index')->with('error', 'You already have three active errands. Complete one before accepting another.'),
            default => redirect()->route('runner.errands.index')->with('error', 'This errand has already been accepted or is no longer available.'),
        };
    }
}
