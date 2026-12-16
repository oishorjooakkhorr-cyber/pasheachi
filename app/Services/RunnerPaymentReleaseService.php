<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Errand;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * F14/F8 integration: release an existing simulated escrow payment exactly once.
 * Call inside the OTP completion transaction, with the runner and errand locked.
 */
class RunnerPaymentReleaseService
{
    public function releaseHeldPayment(Errand $errand, User $runner): bool
    {
        $payment = $errand->payment()->lockForUpdate()->first();

        // F8 checkout may not have been merged yet. Do not create or credit
        // a fictitious payment; a missing or non-held payment is not released.
        if (! $payment || $payment->status !== PaymentStatus::Held) {
            return false;
        }

        // Currency is BDT. Work in minor units to avoid rounding intermediate sums.
        $amount = (int) round((float) $payment->amount_bdt * 100);
        $commission = (int) round((float) $payment->commission * 100);

        if ($amount < 0 || $commission < 0 || $commission > $amount) {
            throw ValidationException::withMessages([
                'otp_code' => 'The held payment is invalid. Contact an administrator before completing this errand.',
            ]);
        }

        $balance = (int) round((float) $runner->balance * 100);
        $runner->balance = number_format(($balance + $amount - $commission) / 100, 2, '.', '');
        $runner->save();

        $payment->status = PaymentStatus::Released;
        $payment->save();

        return true;
    }
}
