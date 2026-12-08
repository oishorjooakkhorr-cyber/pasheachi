<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectRunnerRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * F19: admin reviews runners' documents and approves or rejects them.
 */
class RunnerApprovalController extends Controller
{
    public function index(Request $request)
    {
        $status = VerificationStatus::tryFrom((string) $request->query('status', 'pending'))
            ?? VerificationStatus::Pending;

        $runners = User::runners()
            ->where('verification_status', $status->value)
            ->latest()
            ->get();

        $counts = [];
        foreach (VerificationStatus::cases() as $case) {
            $counts[$case->value] = User::runners()
                ->where('verification_status', $case->value)
                ->count();
        }

        return view('admin.runners.index', compact('runners', 'status', 'counts'));
    }

    public function show(User $runner)
    {
        abort_unless($runner->isRunner(), 404);

        return view('admin.runners.show', compact('runner'));
    }

    public function approve(Request $request, User $runner)
    {
        abort_unless($runner->isRunner(), 404);

        $runner->update([
            'verification_status' => VerificationStatus::Approved,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'rejection_reason' => null,
        ]);

        return redirect()->route('admin.runners.index')
            ->with('success', $runner->name.' approved.');
    }

    public function reject(RejectRunnerRequest $request, User $runner)
    {
        abort_unless($runner->isRunner(), 404);

        $runner->update([
            'verification_status' => VerificationStatus::Rejected,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'rejection_reason' => $request->validated('rejection_reason'),
        ]);

        return redirect()->route('admin.runners.index')
            ->with('success', $runner->name.' rejected.');
    }

    // NID and police clearance are on the private disk, so only this
    // admin-only route can show them.
    public function document(User $runner, string $type)
    {
        abort_unless($runner->isRunner(), 404);

        $path = match ($type) {
            'nid' => $runner->nid_document,
            'police' => $runner->police_clearance,
            default => null,
        };

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
