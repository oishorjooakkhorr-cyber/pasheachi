<?php

namespace App\Http\Controllers;

use App\Enums\ErrandStatus;
use App\Http\Requests\PayErrandRequest;
use App\Models\CurrencyRate;
use App\Models\Errand;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * F8: the client pays for an errand (simulated). The money is held in escrow
 * until the family OTP is confirmed (F14), then released to the runner.
 */
class PaymentController extends Controller
{
    /**
     * The checkout page: the full cost, then a Pay button.
     */
    public function checkout(Request $request, Errand $errand): View|RedirectResponse
    {
        $this->authorizeOwner($request, $errand);

        if ($errand->payment()->exists()) {
            return redirect()->route('payments.receipt', $errand);
        }

        if ($errand->status === ErrandStatus::Completed) {
            return redirect()->route('client.errands.index')
                ->with('error', 'This errand is already completed, so it can no longer be paid for.');
        }

        $errand->load(['category', 'familyMember']);
        $rate = CurrencyRate::forUser($request->user());

        return view('payments.checkout', [
            'errand' => $errand,
            'rate' => $rate,
            'foreignTotal' => $rate?->convertFromBdt($errand->total_cost),
        ]);
    }

    /**
     * Take the payment and hold it in escrow.
     */
    public function store(PayErrandRequest $request, Errand $errand): RedirectResponse
    {
        $payment = Payment::holdInEscrow($errand, CurrencyRate::forUser($request->user()));

        if ($payment === null) {
            return redirect()->route('client.errands.index')
                ->with('error', 'This errand has already been paid for or is completed.');
        }

        return redirect()->route('payments.receipt', $errand)
            ->with('status', 'Payment received. The money is held safely until your family member confirms the handover.');
    }

    /**
     * The receipt page, with a button to download the PDF.
     */
    public function receipt(Request $request, Errand $errand): View|RedirectResponse
    {
        $this->authorizeOwner($request, $errand);

        $payment = $errand->payment;

        if ($payment === null) {
            return redirect()->route('payments.checkout', $errand);
        }

        $errand->load(['category', 'familyMember']);

        return view('payments.receipt', [
            'errand' => $errand,
            'payment' => $payment,
        ]);
    }

    /**
     * Download the receipt as a PDF.
     */
    public function receiptPdf(Request $request, Errand $errand): Response|RedirectResponse
    {
        $this->authorizeOwner($request, $errand);

        $payment = $errand->payment;

        if ($payment === null) {
            return redirect()->route('payments.checkout', $errand);
        }

        return response($payment->generateReceiptPdf(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="receipt-'.$payment->receiptNumber().'.pdf"',
        ]);
    }

    private function authorizeOwner(Request $request, Errand $errand): void
    {
        abort_unless((int) $errand->client_id === (int) $request->user()->id, 403);
    }
}
