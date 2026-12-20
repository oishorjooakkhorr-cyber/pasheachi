<?php

namespace Tests\Feature;

use App\Enums\DisputeStatus;
use App\Enums\ErrandStatus;
use App\Enums\PaymentStatus;
use App\Models\Dispute;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\Payment;
use App\Models\Proof;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F10: a client reports a problem, an admin refunds or rejects.
 *
 * The errand was paid BDT 1,300 with BDT 130 commission, so the runner
 * received BDT 1,170 (the balance they start with here).
 */
class DisputeTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private User $runner;

    private User $admin;

    private Errand $errand;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->client()->create();
        $this->runner = User::factory()->runner('Dhaka')->create(['balance' => 1170]);
        $this->admin = User::factory()->admin()->create();

        $mother = FamilyMember::factory()->for($this->client, 'client')->create(['district' => 'Dhaka']);

        $this->errand = Errand::factory()->completed()->for($mother)->create([
            'runner_id' => $this->runner->id,
            'service_fee' => 300,
            'item_cost' => 1000,
        ]);

        $this->payment = Payment::factory()->create([
            'errand_id' => $this->errand->id,
            'amount_bdt' => 1300,
            'commission' => 130,
            'status' => PaymentStatus::Released,
        ]);
    }

    private function raise(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->client)->post(route('disputes.store', $this->errand), $data + [
            'reason' => 'Wrong item',
            'description' => 'The runner brought the wrong medicine.',
        ]);
    }

    private function dispute(): Dispute
    {
        return Dispute::factory()->create(['errand_id' => $this->errand->id]);
    }

    private function resolve(Dispute $dispute, mixed $amount, string $note = 'Refund approved.')
    {
        return $this->actingAs($this->admin)->patch(route('admin.disputes.resolve', $dispute), [
            'refund_amount' => $amount,
            'resolution_note' => $note,
        ]);
    }

    // ---- client side ----------------------------------------------------

    public function test_the_client_can_open_the_form_for_a_completed_paid_errand(): void
    {
        $this->actingAs($this->client)
            ->get(route('disputes.create', $this->errand))
            ->assertOk()
            ->assertSee('Report a problem');
    }

    public function test_the_client_can_raise_a_dispute(): void
    {
        $this->raise()->assertRedirect(route('client.errands.index'))->assertSessionHas('status');

        $dispute = Dispute::firstOrFail();

        $this->assertSame($this->errand->id, $dispute->errand_id);
        $this->assertSame(DisputeStatus::Open, $dispute->status);
        $this->assertSame('Wrong item', $dispute->reason);
    }

    public function test_a_dispute_can_only_be_raised_once(): void
    {
        $this->raise();
        $this->raise()->assertSessionHas('error');

        $this->assertSame(1, Dispute::count());
    }

    public function test_an_unpaid_errand_cannot_be_disputed(): void
    {
        $this->payment->delete();

        $this->raise()->assertSessionHas('error');

        $this->assertSame(0, Dispute::count());
    }

    public function test_an_errand_that_is_not_completed_cannot_be_disputed(): void
    {
        $this->errand->update(['status' => ErrandStatus::InProgress]);

        $this->raise()->assertSessionHas('error');

        $this->assertSame(0, Dispute::count());
    }

    public function test_another_client_cannot_raise_a_dispute(): void
    {
        $this->actingAs(User::factory()->client()->create())
            ->post(route('disputes.store', $this->errand), [
                'reason' => 'Wrong item',
                'description' => 'This is not my errand at all.',
            ])
            ->assertForbidden();

        $this->assertSame(0, Dispute::count());
    }

    public function test_the_reason_and_description_are_validated(): void
    {
        $this->raise(['reason' => 'Because'])->assertSessionHasErrors('reason');
        $this->raise(['description' => 'short'])->assertSessionHasErrors('description');
        $this->raise(['description' => ''])->assertSessionHasErrors('description');

        $this->assertSame(0, Dispute::count());
    }

    public function test_the_client_list_shows_the_report_button_then_its_status(): void
    {
        $this->actingAs($this->client)
            ->get(route('client.errands.index'))
            ->assertSee('Report a problem');

        $this->raise();

        $this->actingAs($this->client)
            ->get(route('client.errands.index'))
            ->assertDontSee('Report a problem')
            ->assertSee('Problem report')
            ->assertSee('Open');
    }

    // ---- admin side -----------------------------------------------------

    public function test_the_admin_sees_the_dispute_list_and_the_proof(): void
    {
        $dispute = $this->dispute();
        Proof::factory()->create(['errand_id' => $this->errand->id, 'note' => 'Handed over at the door.']);

        $this->actingAs($this->admin)
            ->get(route('admin.disputes.index'))
            ->assertOk()
            ->assertSee($dispute->reason);

        $this->actingAs($this->admin)
            ->get(route('admin.disputes.show', $dispute))
            ->assertOk()
            ->assertSee('Handed over at the door.')
            ->assertSee('1,300.00');
    }

    public function test_a_full_refund_refunds_the_payment_and_takes_the_runners_share_back(): void
    {
        $dispute = $this->dispute();

        $this->resolve($dispute, 1300)->assertSessionHas('status');

        $dispute->refresh();

        $this->assertSame(DisputeStatus::Resolved, $dispute->status);
        $this->assertEqualsWithDelta(1300.0, (float) $dispute->refund_amount, 0.001);
        $this->assertSame($this->admin->id, $dispute->resolved_by);
        $this->assertSame('Refund approved.', $dispute->resolution_note);

        $this->assertSame(PaymentStatus::Refunded, $this->payment->fresh()->status);
        $this->assertEqualsWithDelta(0.0, (float) $this->runner->fresh()->balance, 0.001);
    }

    public function test_a_partial_refund_takes_back_the_matching_part_of_the_runners_share(): void
    {
        $dispute = $this->dispute();

        $this->resolve($dispute, 650);

        // Half of BDT 1,300 refunded, so half of the runner's BDT 1,170 is taken back.
        $this->assertSame(PaymentStatus::Refunded, $this->payment->fresh()->status);
        $this->assertEqualsWithDelta(585.0, (float) $this->runner->fresh()->balance, 0.001);
    }

    public function test_a_refund_larger_than_the_amount_paid_is_rejected(): void
    {
        $dispute = $this->dispute();

        $this->resolve($dispute, 1300.01)->assertSessionHasErrors('refund_amount');

        $this->assertSame(DisputeStatus::Open, $dispute->fresh()->status);
        $this->assertSame(PaymentStatus::Released, $this->payment->fresh()->status);
        $this->assertEqualsWithDelta(1170.0, (float) $this->runner->fresh()->balance, 0.001);
    }

    public function test_a_zero_or_missing_refund_is_rejected(): void
    {
        $dispute = $this->dispute();

        $this->resolve($dispute, 0)->assertSessionHasErrors('refund_amount');
        $this->resolve($dispute, '')->assertSessionHasErrors('refund_amount');

        $this->assertSame(DisputeStatus::Open, $dispute->fresh()->status);
    }

    public function test_the_runners_balance_never_goes_below_zero(): void
    {
        $this->runner->update(['balance' => 100]);

        $this->resolve($this->dispute(), 1300);

        $this->assertEqualsWithDelta(0.0, (float) $this->runner->fresh()->balance, 0.001);
    }

    public function test_a_closed_dispute_cannot_be_resolved_again(): void
    {
        $dispute = $this->dispute();

        $this->resolve($dispute, 650);
        $this->resolve($dispute, 650)->assertSessionHas('error');

        $this->assertEqualsWithDelta(585.0, (float) $this->runner->fresh()->balance, 0.001);
    }

    public function test_rejecting_a_dispute_refunds_nothing(): void
    {
        $dispute = $this->dispute();

        $this->actingAs($this->admin)
            ->patch(route('admin.disputes.reject', $dispute), ['resolution_note' => 'The proof shows the right item.'])
            ->assertSessionHas('status');

        $dispute->refresh();

        $this->assertSame(DisputeStatus::Rejected, $dispute->status);
        $this->assertSame($this->admin->id, $dispute->resolved_by);
        $this->assertSame(PaymentStatus::Released, $this->payment->fresh()->status);
        $this->assertEqualsWithDelta(1170.0, (float) $this->runner->fresh()->balance, 0.001);
    }

    public function test_rejecting_needs_a_reason(): void
    {
        $dispute = $this->dispute();

        $this->actingAs($this->admin)
            ->patch(route('admin.disputes.reject', $dispute), ['resolution_note' => ''])
            ->assertSessionHasErrors('resolution_note');

        $this->assertSame(DisputeStatus::Open, $dispute->fresh()->status);
    }

    public function test_only_admins_can_use_the_dispute_pages(): void
    {
        $dispute = $this->dispute();

        $this->actingAs($this->client)->get(route('admin.disputes.index'))->assertForbidden();
        $this->actingAs($this->runner)->get(route('admin.disputes.show', $dispute))->assertForbidden();
        $this->actingAs($this->client)
            ->patch(route('admin.disputes.resolve', $dispute), ['refund_amount' => 100, 'resolution_note' => 'x'])
            ->assertForbidden();

        $this->assertSame(DisputeStatus::Open, $dispute->fresh()->status);
    }

    // ---- model rules ----------------------------------------------------

    public function test_the_payment_model_refuses_invalid_refunds(): void
    {
        $this->assertFalse($this->payment->refund(0));
        $this->assertFalse($this->payment->refund(-1));
        $this->assertFalse($this->payment->refund(1300.01));
        $this->assertSame(PaymentStatus::Released, $this->payment->fresh()->status);

        $this->assertTrue($this->payment->refund(1300));
        $this->assertFalse($this->payment->refund(100));
    }
}
