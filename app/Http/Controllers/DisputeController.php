<?php

namespace App\Http\Controllers;

use App\Enums\DisputeStatus;
use App\Enums\ErrandStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\StoreDisputeRequest;
use App\Models\Dispute;
use App\Models\Errand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F10 (client side): report a problem with a completed, paid errand.
 */
class DisputeController extends Controller
{
    public function create(Request $request, Errand $errand): View|RedirectResponse
    {
        abort_unless((int) $errand->client_id === (int) $request->user()->id, 403);

        if (! $this->canDispute($errand)) {
            return redirect()->route('client.errands.index')
                ->with('error', 'A problem can only be reported once, for a completed errand that you paid for.');
        }

        $errand->load(['category', 'familyMember', 'runner', 'payment']);

        return view('disputes.create', [
            'errand' => $errand,
            'reasons' => Dispute::REASONS,
        ]);
    }

    public function store(StoreDisputeRequest $request, Errand $errand): RedirectResponse
    {
        if (! $this->canDispute($errand)) {
            return redirect()->route('client.errands.index')
                ->with('error', 'A problem can only be reported once, for a completed errand that you paid for.');
        }

        $errand->dispute()->create([
            ...$request->validated(),
            'status' => DisputeStatus::Open,
        ]);

        return redirect()->route('client.errands.index')
            ->with('status', 'Your report was sent to the admin, who will review the proof and get back to you.');
    }

    /**
     * Only a completed errand whose money was released to the runner can be
     * disputed, and only once.
     */
    private function canDispute(Errand $errand): bool
    {
        return $errand->status === ErrandStatus::Completed
            && $errand->payment?->status === PaymentStatus::Released
            && ! $errand->dispute()->exists();
    }
}
