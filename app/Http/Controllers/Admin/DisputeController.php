<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectDisputeRequest;
use App\Http\Requests\Admin\ResolveDisputeRequest;
use App\Models\Dispute;
use App\Services\RunnerTrustLevelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * F10 (admin side): review a dispute and the runner's proof, then refund the
 * client (fully or partly) or reject the dispute.
 */
class DisputeController extends Controller
{
    /**
     * Open disputes first, then the closed ones.
     */
    public function index(): View
    {
        $disputes = Dispute::query()
            ->with(['errand.category', 'errand.client', 'errand.runner'])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15);

        return view('admin.disputes.index', compact('disputes'));
    }

    public function show(Dispute $dispute): View
    {
        $dispute->load([
            'errand.category', 'errand.familyMember', 'errand.client',
            'errand.runner', 'errand.proofs', 'errand.payment', 'resolvedBy',
        ]);

        return view('admin.disputes.show', compact('dispute'));
    }

    public function resolve(ResolveDisputeRequest $request, Dispute $dispute, RunnerTrustLevelService $trustLevels): RedirectResponse
    {
        $resolved = $dispute->resolve(
            (float) $request->validated('refund_amount'),
            $request->validated('resolution_note'),
            $request->user(),
        );

        if (! $resolved) {
            return back()->with('error', 'This dispute is already closed or cannot be refunded.');
        }

        // An upheld dispute counts against the runner's trust level (F18).
        if ($runner = $dispute->errand->runner) {
            $trustLevels->recalculate($runner);
        }

        return redirect()->route('admin.disputes.show', $dispute)
            ->with('status', 'Dispute resolved. BDT '.number_format((float) $dispute->refund_amount, 2).' was refunded.');
    }

    public function reject(RejectDisputeRequest $request, Dispute $dispute): RedirectResponse
    {
        $rejected = $dispute->reject($request->validated('resolution_note'), $request->user());

        if (! $rejected) {
            return back()->with('error', 'This dispute is already closed.');
        }

        return redirect()->route('admin.disputes.show', $dispute)
            ->with('status', 'Dispute rejected. No refund was made.');
    }
}
