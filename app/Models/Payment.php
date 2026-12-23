<?php

namespace App\Models;

use App\Enums\ErrandStatus;
use App\Enums\PaymentStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * The client's escrow payment for one errand (F8).
 *
 * The money moves in three steps, each one a database transaction so a
 * balance is never half-updated:
 *   holdInEscrow()    the client pays; the payment is HELD
 *   releaseToRunner() the family OTP is confirmed; the runner is credited
 *   refund()          an admin upholds a dispute (F10); the payment is REFUNDED
 */
#[Fillable([
    'errand_id', 'amount_bdt', 'currency', 'amount_foreign',
    'exchange_rate', 'commission', 'status', 'paid_at',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * The platform keeps this share of every errand (the class diagram's
     * static COMMISSION_RATE). The runner receives the rest.
     */
    public const COMMISSION_RATE = 0.10;

    /**
     * F16: tell the people involved about each payment event.
     */
    protected static function booted(): void
    {
        static::created(function (Payment $payment): void {
            $errand = $payment->errand;

            if ($errand === null) {
                return;
            }

            Notification::notify($errand->client, 'payment',
                'Your payment of BDT '.number_format((float) $payment->amount_bdt, 2)
                ." for errand #{$errand->id} is held safely in escrow.");
            Notification::notify($errand->runner, 'payment',
                "The client paid for errand #{$errand->id}. The money is held in escrow.");
        });

        static::updated(function (Payment $payment): void {
            if (! $payment->wasChanged('status')) {
                return;
            }

            $errand = $payment->errand;

            if ($errand === null) {
                return;
            }

            if ($payment->status === PaymentStatus::Released) {
                Notification::notify($errand->runner, 'payment',
                    'BDT '.number_format($payment->runnerShare(), 2)." for errand #{$errand->id} was added to your balance.");
                Notification::notify($errand->client, 'payment',
                    "The payment for errand #{$errand->id} was released to the runner.");
            }

            if ($payment->status === PaymentStatus::Refunded) {
                Notification::notify($errand->client, 'payment',
                    "The payment for errand #{$errand->id} was refunded.");
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_bdt' => 'decimal:2',
            'amount_foreign' => 'decimal:2',
            'exchange_rate' => 'decimal:4',
            'commission' => 'decimal:2',
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Errand, $this>
     */
    public function errand(): BelongsTo
    {
        return $this->belongsTo(Errand::class);
    }

    /**
     * The client pays for the errand and the money is held in escrow.
     *
     * The errand's total (service fee + item cost + priority fee) is
     * converted with the client's currency rate, and that rate is copied
     * into the payment so the receipt stays correct if the admin changes
     * the rate later. Without a rate the payment is in BDT.
     *
     * Returns null, changing nothing, if the errand is already paid or
     * already completed.
     */
    public static function holdInEscrow(Errand $errand, ?CurrencyRate $rate = null): ?self
    {
        return DB::transaction(function () use ($errand, $rate) {
            $locked = Errand::query()->whereKey($errand->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === ErrandStatus::Completed || $locked->payment()->exists()) {
                return null;
            }

            $totalBdt = $locked->total_cost;

            return static::create([
                'errand_id' => $locked->id,
                'amount_bdt' => $totalBdt,
                'currency' => $rate?->code ?? 'BDT',
                'amount_foreign' => $rate ? $rate->convertFromBdt($totalBdt) : $totalBdt,
                'exchange_rate' => $rate ? (float) $rate->rate_to_bdt : 1,
                'commission' => round($totalBdt * self::COMMISSION_RATE, 2),
                'status' => PaymentStatus::Held,
                'paid_at' => now(),
            ]);
        });
    }

    /**
     * What the runner earns from this payment: the amount minus commission.
     */
    public function runnerShare(): float
    {
        return round((float) $this->amount_bdt - (float) $this->commission, 2);
    }

    /**
     * After the family OTP is confirmed (F14): move the runner's share into
     * their balance and mark the payment RELEASED.
     *
     * Returns false, changing nothing, if the payment is not HELD or the
     * errand has no runner.
     */
    public function releaseToRunner(): bool
    {
        return DB::transaction(function () {
            $payment = static::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== PaymentStatus::Held) {
                return false;
            }

            $runnerId = $payment->errand()->value('runner_id');

            if ($runnerId === null) {
                return false;
            }

            $runner = User::query()->whereKey($runnerId)->lockForUpdate()->firstOrFail();
            $runner->balance = round((float) $runner->balance + $payment->runnerShare(), 2);
            $runner->save();

            $payment->status = PaymentStatus::Released;
            $payment->save();

            $this->refresh();

            return true;
        });
    }

    /**
     * An admin upholds a dispute (F10): refund the client and mark the
     * payment REFUNDED.
     *
     * The refund can be partial, but never more than the amount paid. If the
     * runner was already paid, their balance is reduced by their share of the
     * refund (never below zero, because the money may already be withdrawn).
     *
     * Returns false, changing nothing, if the amount is not valid or the
     * payment was already refunded.
     */
    public function refund(float $amount): bool
    {
        return DB::transaction(function () use ($amount) {
            $payment = static::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            $paid = round((float) $payment->amount_bdt, 2);
            $amount = round($amount, 2);

            if (! in_array($payment->status, [PaymentStatus::Held, PaymentStatus::Released], true)) {
                return false;
            }

            if ($amount <= 0 || $amount > $paid) {
                return false;
            }

            if ($payment->status === PaymentStatus::Released) {
                $runnerId = $payment->errand()->value('runner_id');
                $runner = $runnerId === null ? null : User::query()->whereKey($runnerId)->lockForUpdate()->first();

                if ($runner !== null) {
                    $deduction = round($payment->runnerShare() * $amount / $paid, 2);
                    $runner->balance = max(0, round((float) $runner->balance - $deduction, 2));
                    $runner->save();
                }
            }

            $payment->status = PaymentStatus::Refunded;
            $payment->save();

            $this->refresh();

            return true;
        });
    }

    /**
     * A printable receipt number such as PA-000042.
     */
    public function receiptNumber(): string
    {
        return 'PA-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * The receipt as PDF bytes (barryvdh/laravel-dompdf).
     */
    public function generateReceiptPdf(): string
    {
        $this->loadMissing('errand.category', 'errand.familyMember', 'errand.client');

        return Pdf::loadView('payments.receipt-pdf', [
            'payment' => $this,
            'errand' => $this->errand,
        ])->output();
    }
}
