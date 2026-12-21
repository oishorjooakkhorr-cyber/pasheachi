<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Requests\WithdrawalRequest;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * F15: a runner sees their balance and earnings and asks for a payout to
 * bKash (simulated).
 */
class WithdrawalController extends Controller
{
    public function index(Request $request): View
    {
        $runner = $request->user();

        $ownPayments = fn () => Payment::query()
            ->whereHas('errand', fn ($query) => $query->where('runner_id', $runner->id));

        $earnings = $ownPayments()
            ->with(['errand.category', 'errand.familyMember'])
            ->whereIn('status', [PaymentStatus::Released->value, PaymentStatus::Refunded->value])
            ->latest('updated_at')
            ->paginate(10, ['*'], 'earnings_page');

        $totalEarned = (float) $ownPayments()
            ->where('status', PaymentStatus::Released->value)
            ->selectRaw('COALESCE(SUM(amount_bdt - commission), 0) as total')
            ->value('total');

        return view('runner.earnings', [
            'balance' => (float) $runner->balance,
            'totalEarned' => $totalEarned,
            'totalWithdrawn' => (float) $runner->withdrawals()->sum('amount'),
            'earnings' => $earnings,
            'withdrawals' => $runner->withdrawals()->latest('requested_at')->latest('id')->paginate(10, ['*'], 'withdrawals_page'),
        ]);
    }

    /**
     * Take the money out of the balance and record the payout. The balance
     * is checked again under a row lock so it can never go below zero.
     */
    public function store(WithdrawalRequest $request): RedirectResponse
    {
        $amount = round((float) $request->validated('amount'), 2);

        $done = DB::transaction(function () use ($request, $amount) {
            $runner = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            if ($amount > (float) $runner->balance) {
                return false;
            }

            $runner->balance = round((float) $runner->balance - $amount, 2);
            $runner->save();

            $withdrawal = $runner->withdrawals()->create([
                'amount' => $amount,
                'bkash_number' => $request->validated('bkash_number'),
                'status' => WithdrawalStatus::Requested,
                'requested_at' => now(),
            ]);

            // bKash is simulated, so the payout is marked as paid straight away.
            $withdrawal->process();

            return true;
        });

        if (! $done) {
            return back()->withInput()->withErrors(['amount' => 'You cannot withdraw more than your balance.']);
        }

        return redirect()->route('runner.earnings')
            ->with('status', 'BDT '.number_format($amount, 2).' was sent to '.$request->validated('bkash_number').' (simulated).');
    }
}
