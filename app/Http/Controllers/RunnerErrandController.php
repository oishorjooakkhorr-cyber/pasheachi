<?php

namespace App\Http\Controllers;

use App\Enums\ErrandStatus;
use App\Enums\VerificationStatus;
use App\Models\Errand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RunnerErrandController extends Controller
{
    public function index(Request $request): View
    {
        $runner = $request->user();

        abort_unless(
            $runner->verification_status === VerificationStatus::Approved,
            403,
            'Your account must be approved before viewing errands.'
        );

        $errands = Errand::query()
            ->with(['familyMember', 'category'])
            ->where('status', ErrandStatus::Posted)
            ->whereHas('familyMember', function ($query) use ($runner) {
                $query->where('district', $runner->district);
            })
            ->orderByDesc('is_urgent')
            ->orderBy('scheduled_at')
            ->get();

        return view('runner.errands.index', compact('errands'));
    }

    public function accept(Request $request, Errand $errand): RedirectResponse
    {
        $runner = $request->user();

        abort_unless(
            $runner->verification_status === VerificationStatus::Approved,
            403,
            'Your account must be approved before accepting errands.'
        );

        $accepted = DB::transaction(function () use ($runner, $errand) {
            $lockedErrand = Errand::query()
                ->whereKey($errand->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedErrand->status !== ErrandStatus::Posted ||
                $lockedErrand->runner_id !== null
            ) {
                return false;
            }

            $lockedErrand->load('familyMember');

            abort_unless(
                $lockedErrand->familyMember->district === $runner->district,
                403,
                'You can only accept errands from your own district.'
            );

            // Generate a unique six-digit OTP for this errand.
            do {
                $otp = (string) random_int(100000, 999999);
            } while (
                Errand::query()
                    ->where('otp_code', $otp)
                    ->exists()
            );

            $lockedErrand->runner()->associate($runner);
            $lockedErrand->status = ErrandStatus::Accepted;
            $lockedErrand->otp_code = $otp;
            $lockedErrand->save();

            return true;
        });

        if (! $accepted) {
            return redirect()
                ->route('runner.errands.index')
                ->with('error', 'This errand has already been accepted or is no longer available.');
        }

        return redirect()
            ->route('runner.errands.index')
            ->with('success', 'Errand accepted successfully!');
    }
}
