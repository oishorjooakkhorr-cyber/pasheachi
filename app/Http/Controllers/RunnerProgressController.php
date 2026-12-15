<?php

namespace App\Http\Controllers;

use App\Enums\ErrandStatus;
use App\Enums\VerificationStatus;
use App\Models\Errand;
use App\Models\User;
use App\Services\RunnerEligibilityService;
use App\Services\RunnerPaymentReleaseService;
use App\Services\RunnerTrustLevelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * F13/F14: update assigned errands, upload evidence, confirm handover.
 */
class RunnerProgressController extends Controller
{
    public function index(Request $request): View
    {
        $runner = $request->user();

        $errands = $runner->assignedErrands()
            ->with(['familyMember', 'category', 'proofs'])
            ->whereIn('status', RunnerEligibilityService::activeStatuses())
            ->orderBy('scheduled_at')
            ->get();

        return view('runner.errands.my-errands', [
            'errands' => $errands,
            'proofRequired' => config('runner.require_proof_before_completion', true),
        ]);
    }

    public function updateStatus(Request $request, Errand $errand): RedirectResponse
    {
        $this->ensureOwner($request->user(), $errand);

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                ErrandStatus::OnTheWay->value,
                ErrandStatus::InProgress->value,
            ])],
        ]);

        $updated = DB::transaction(function () use ($request, $errand, $validated) {
            [, $locked] = $this->lockAssignedErrand($request, $errand);

            $nextStatus = ErrandStatus::from($validated['status']);
            $allowedNextStatus = match ($locked->status) {
                ErrandStatus::Accepted => ErrandStatus::OnTheWay,
                ErrandStatus::OnTheWay => ErrandStatus::InProgress,
                default => null,
            };

            if ($nextStatus !== $allowedNextStatus) {
                return false;
            }

            $locked->status = $nextStatus;
            $locked->save();

            return true;
        });

        return $updated
            ? back()->with('success', 'Errand status updated successfully.')
            : back()->with('error', 'Invalid status transition. Please follow the required status order.');
    }

    public function uploadProof(Request $request, Errand $errand): RedirectResponse
    {
        $this->ensureOwner($request->user(), $errand);

        abort_unless(in_array($errand->status->value, RunnerEligibilityService::activeStatuses(), true), 403);

        $validated = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $file = $request->file('proof');
        $path = null;

        try {
            DB::transaction(function () use ($request, $errand, $validated, $file, &$path) {
                [, $locked] = $this->lockAssignedErrand($request, $errand);

                abort_unless(in_array($locked->status->value, RunnerEligibilityService::activeStatuses(), true), 403);

                // Keep the existing F6 care-history storage contract.
                $path = $file->store('proofs/'.$locked->id, 'public');

                if (! $path) {
                    throw ValidationException::withMessages(['proof' => 'Proof could not be stored. Please try again.']);
                }

                $locked->proofs()->create([
                    'type' => $file->getMimeType() === 'application/pdf' ? 'receipt' : 'photo',
                    'file_path' => $path,
                    'note' => $validated['note'] ?? null,
                    'uploaded_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            // Files are not rolled back with SQL; remove an unsuccessful upload.
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        return back()->with('success', 'Proof uploaded successfully.');
    }

    public function confirmCompletion(
        Request $request,
        Errand $errand,
        RunnerTrustLevelService $trustLevelService,
        RunnerPaymentReleaseService $paymentReleaseService
    ): RedirectResponse {
        $this->ensureOwner($request->user(), $errand);

        $validated = $request->validate([
            'otp_code' => ['required', 'string', 'digits:6'],
        ]);

        $key = 'runner-otp:'.$request->user()->id.':'.$errand->id;

        $result = DB::transaction(function () use ($request, $errand, $validated, $trustLevelService, $paymentReleaseService, $key) {
            [$runner, $locked] = $this->lockAssignedErrand($request, $errand);

            if ($locked->status !== ErrandStatus::InProgress || ! $locked->otp_code) {
                return 'not_ready';
            }

            if (config('runner.require_proof_before_completion', true) && ! $locked->proofs()->exists()) {
                return 'proof_required';
            }

            if (RateLimiter::tooManyAttempts($key, (int) config('runner.otp_max_attempts', 5))) {
                return 'rate_limited';
            }

            if (! hash_equals((string) $locked->otp_code, (string) $validated['otp_code'])) {
                RateLimiter::hit($key, (int) config('runner.otp_decay_seconds', 60));

                return 'invalid_otp';
            }

            $locked->status = ErrandStatus::Completed;
            $locked->completed_at = now();
            $locked->otp_code = null;
            $locked->save();

            // Both the payout and trust update belong to the completion transaction.
            $released = $paymentReleaseService->releaseHeldPayment($locked, $runner);

            if (! $released && config('runner.require_held_payment_for_completion', false)) {
                throw ValidationException::withMessages([
                    'otp_code' => 'A held escrow payment is required before completing this errand.',
                ]);
            }

            $trustLevelService->recalculate($runner);

            return $released ? 'completed_and_paid' : 'completed';
        });

        if (in_array($result, ['completed', 'completed_and_paid'], true)) {
            RateLimiter::clear($key);

            return back()->with('success', $result === 'completed_and_paid'
                ? 'OTP verified. Errand completed and escrow payment released!'
                : 'OTP verified successfully. Errand completed!');
        }

        return back()->with('error', match ($result) {
            'proof_required' => 'Upload at least one photo or receipt before verifying the OTP.',
            'rate_limited' => 'Too many incorrect OTP attempts. Please try again in a minute.',
            'invalid_otp' => 'Invalid OTP. Ask the family member to confirm the code.',
            default => 'This errand is not ready for completion or has already been completed.',
        });
    }

    private function ensureOwner(User $runner, Errand $errand): void
    {
        abort_unless(
            $runner->isRunner() && $runner->verification_status === VerificationStatus::Approved
                && (int) $errand->runner_id === (int) $runner->id,
            403,
            'You can only manage your own assigned errands.'
        );
    }

    /** @return array{User, Errand} */
    private function lockAssignedErrand(Request $request, Errand $errand): array
    {
        // The same lock order is used by F12 acceptance and F14 completion.
        $runner = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
        $locked = Errand::query()->whereKey($errand->id)->lockForUpdate()->firstOrFail();

        $this->ensureOwner($runner, $locked);

        return [$runner, $locked];
    }
}
