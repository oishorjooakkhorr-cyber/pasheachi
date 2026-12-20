<?php

namespace App\Models;

use App\Enums\DisputeStatus;
use Database\Factories\DisputeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * A client's complaint about an errand, resolved by an admin (F10).
 */
#[Fillable([
    'errand_id', 'reason', 'description', 'status',
    'refund_amount', 'resolution_note', 'resolved_by',
])]
class Dispute extends Model
{
    /** @use HasFactory<DisputeFactory> */
    use HasFactory;

    /**
     * The reasons a client can choose from when raising a dispute.
     *
     * @var list<string>
     */
    public const REASONS = ['Wrong item', 'Task not done', 'Late arrival', 'Other'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DisputeStatus::class,
            'refund_amount' => 'decimal:2',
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
     * The admin who resolved or rejected the dispute.
     *
     * @return BelongsTo<User, $this>
     */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * The admin upholds the dispute: refund the client (fully or partly) and
     * close the dispute as RESOLVED.
     *
     * Returns false, changing nothing, if the dispute is no longer open, the
     * errand has no payment, or the refund is not a valid amount.
     */
    public function resolve(float $refund, string $note, User $admin): bool
    {
        return DB::transaction(function () use ($refund, $note, $admin) {
            $dispute = static::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($dispute->status !== DisputeStatus::Open) {
                return false;
            }

            $payment = $dispute->errand->payment;

            if ($payment === null || ! $payment->refund($refund)) {
                return false;
            }

            $dispute->status = DisputeStatus::Resolved;
            $dispute->refund_amount = round($refund, 2);
            $dispute->resolution_note = $note;
            $dispute->resolved_by = $admin->id;
            $dispute->save();

            $this->refresh();

            return true;
        });
    }

    /**
     * The admin rejects the dispute: no refund, the dispute is closed.
     */
    public function reject(string $note, User $admin): bool
    {
        return DB::transaction(function () use ($note, $admin) {
            $dispute = static::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($dispute->status !== DisputeStatus::Open) {
                return false;
            }

            $dispute->status = DisputeStatus::Rejected;
            $dispute->resolution_note = $note;
            $dispute->resolved_by = $admin->id;
            $dispute->save();

            $this->refresh();

            return true;
        });
    }
}
