<?php

namespace App\Http\Controllers;

use App\Enums\ErrandStatus;
use App\Enums\VerificationStatus;
use App\Models\Errand;
use App\Services\RunnerTrustLevelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RunnerProgressController extends Controller
{
    public function index(Request $request): View
    {
        $runner = $request->user();

        abort_unless(
            $runner->verification_status === VerificationStatus::Approved,
            403,
            'Your account must be approved before viewing assigned errands.'
        );

        $errands = Errand::query()
            ->with(['familyMember', 'category', 'proofs'])
            ->where('runner_id', $runner->id)
            ->whereIn('status', [
                ErrandStatus::Accepted,
                ErrandStatus::OnTheWay,
                ErrandStatus::InProgress,
            ])
            ->orderBy('scheduled_at')
            ->get();

        return view('runner.errands.my-errands', compact('errands'));
    }

    public function updateStatus(Request $request, Errand $errand): RedirectResponse
    {
        $runner = $request->user();

        abort_unless(
            $runner->verification_status === VerificationStatus::Approved,
            403,
            'Your account must be approved before updating errand status.'
        );

        abort_unless(
            $errand->runner_id === $runner->id,
            403,
            'You can only update your own assigned errands.'
        );

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    ErrandStatus::OnTheWay->value,
                    ErrandStatus::InProgress->value,
                ]),
            ],
        ]);

        $updated = DB::transaction(function () use ($errand, $validated) {
            $lockedErrand = Errand::query()
                ->whereKey($errand->id)
                ->lockForUpdate()
                ->firstOrFail();

            $nextStatus = ErrandStatus::from($validated['status']);

            $allowedNextStatus = match ($lockedErrand->status) {
                ErrandStatus::Accepted => ErrandStatus::OnTheWay,
                ErrandStatus::OnTheWay => ErrandStatus::InProgress,
                default => null,
            };

            if ($nextStatus !== $allowedNextStatus) {
                return false;
            }

            $lockedErrand->status = $nextStatus;
            $lockedErrand->save();

            return true;
        });

        if (! $updated) {
            return back()->with('error', 'Invalid status transition. Please follow the required status order.');
        }

        return back()->with('success', 'Errand status updated successfully.');
    }

    public function uploadProof(Request $request, Errand $errand): RedirectResponse
    {
        $runner = $request->user();

        abort_unless(
            $runner->verification_status === VerificationStatus::Approved,
            403,
            'Your account must be approved before uploading proof.'
        );

        abort_unless(
            $errand->runner_id === $runner->id,
            403,
            'You can only upload proof for your own assigned errands.'
        );

        abort_unless(
            in_array($errand->status, [
                ErrandStatus::Accepted,
                ErrandStatus::OnTheWay,
                ErrandStatus::InProgress,
            ], true),
            403,
            'Proof cannot be uploaded for this errand at its current status.'
        );

        $validated = $request->validate([
            'proof' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
            'note' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $file = $request->file('proof');
        $path = $file->store('proofs/'.$errand->id, 'public');

        $errand->proofs()->create([
            'type' => $file->getMimeType() === 'application/pdf' ? 'receipt' : 'photo',
            'file_path' => $path,
            'note' => $validated['note'] ?? null,
            'uploaded_at' => now(),
        ]);

        return back()->with('success', 'Proof uploaded successfully.');
    }

    /**
     * F14: Confirm errand completion using the family's OTP.
     * F18: Recalculate the runner's trust level after completion.
     */
    public function confirmCompletion(
        Request $request,
        Errand $errand,
        RunnerTrustLevelService $trustLevelService
    ): RedirectResponse {
        $runner = $request->user();

        abort_unless(
            $runner->verification_status === VerificationStatus::Approved,
            403,
            'Your account must be approved before confirming completion.'
        );

        abort_unless(
            $errand->runner_id === $runner->id,
            403,
            'You can only confirm your own assigned errands.'
        );

        $validated = $request->validate([
            'otp_code' => [
                'required',
                'string',
                'digits:6',
            ],
        ]);

        $confirmed = DB::transaction(function () use (
            $errand,
            $validated,
            $runner,
            $trustLevelService
        ) {
            $lockedErrand = Errand::query()
                ->whereKey($errand->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedErrand->status !== ErrandStatus::InProgress ||
                ! $lockedErrand->otp_code
            ) {
                return false;
            }

            if (! hash_equals(
                (string) $lockedErrand->otp_code,
                (string) $validated['otp_code']
            )) {
                return false;
            }

            $lockedErrand->status = ErrandStatus::Completed;
            $lockedErrand->completed_at = now();
            $lockedErrand->otp_code = null;
            $lockedErrand->save();

            $trustLevelService->recalculate($runner);

            return true;
        });

        if (! $confirmed) {
            return back()->with(
                'error',
                'Invalid OTP or errand is not ready for completion.'
            );
        }

        return back()->with(
            'success',
            'OTP verified successfully. Errand completed!'
        );
    }
}