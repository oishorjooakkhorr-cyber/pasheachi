<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Errand;
use App\Models\Payment;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F15: a runner sees their earnings and withdraws to bKash (simulated).
 */
class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    private User $runner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->runner = User::factory()->runner('Dhaka')->create(['balance' => 1000]);
    }

    private function withdraw(mixed $amount, string $number = '01712345678')
    {
        return $this->actingAs($this->runner)->post(route('runner.withdraw'), [
            'amount' => $amount,
            'bkash_number' => $number,
        ]);
    }

    public function test_the_earnings_page_shows_the_balance_and_the_earnings_history(): void
    {
        $errand = Errand::factory()->completed()->create(['runner_id' => $this->runner->id]);
        Payment::factory()->create([
            'errand_id' => $errand->id,
            'amount_bdt' => 1300,
            'commission' => 130,
            'status' => PaymentStatus::Released,
        ]);

        $this->actingAs($this->runner)
            ->get(route('runner.earnings'))
            ->assertOk()
            ->assertSee('1,000.00')
            ->assertSee('1,170.00');
    }

    public function test_another_runners_earnings_are_not_shown(): void
    {
        $other = User::factory()->runner('Dhaka')->create();
        $errand = Errand::factory()->completed()->create(['runner_id' => $other->id]);
        Payment::factory()->create([
            'errand_id' => $errand->id,
            'amount_bdt' => 7777,
            'commission' => 0,
            'status' => PaymentStatus::Released,
        ]);

        $this->actingAs($this->runner)
            ->get(route('runner.earnings'))
            ->assertOk()
            ->assertDontSee('7,777.00');
    }

    public function test_withdrawing_more_than_the_balance_is_rejected(): void
    {
        $this->withdraw(1000.01)->assertSessionHasErrors('amount');

        $this->assertSame(0, Withdrawal::count());
        $this->assertEqualsWithDelta(1000.0, (float) $this->runner->fresh()->balance, 0.001);
    }

    public function test_withdrawing_exactly_the_balance_is_accepted_and_empties_it(): void
    {
        $this->withdraw(1000)->assertRedirect(route('runner.earnings'))->assertSessionHas('status');

        $this->assertEqualsWithDelta(0.0, (float) $this->runner->fresh()->balance, 0.001);

        $withdrawal = Withdrawal::firstOrFail();

        $this->assertSame($this->runner->id, $withdrawal->runner_id);
        $this->assertSame('01712345678', $withdrawal->bkash_number);
        $this->assertEqualsWithDelta(1000.0, (float) $withdrawal->amount, 0.001);
        $this->assertSame(WithdrawalStatus::Paid, $withdrawal->status);
    }

    public function test_a_second_withdrawal_cannot_overdraw_the_balance(): void
    {
        $this->withdraw(700)->assertSessionHasNoErrors();
        $this->withdraw(400)->assertSessionHasErrors('amount');

        $this->assertSame(1, Withdrawal::count());
        $this->assertEqualsWithDelta(300.0, (float) $this->runner->fresh()->balance, 0.001);
    }

    public function test_the_amount_must_be_a_positive_number_with_at_most_two_decimals(): void
    {
        $this->withdraw(0)->assertSessionHasErrors('amount');
        $this->withdraw(-5)->assertSessionHasErrors('amount');
        $this->withdraw('abc')->assertSessionHasErrors('amount');
        $this->withdraw(10.555)->assertSessionHasErrors('amount');
        $this->withdraw('')->assertSessionHasErrors('amount');

        $this->assertSame(0, Withdrawal::count());
    }

    public function test_the_bkash_number_must_be_a_bangladeshi_mobile_number(): void
    {
        $this->withdraw(100, '12345')->assertSessionHasErrors('bkash_number');
        $this->withdraw(100, '02712345678')->assertSessionHasErrors('bkash_number');
        $this->withdraw(100, '')->assertSessionHasErrors('bkash_number');

        $this->assertSame(0, Withdrawal::count());
    }

    public function test_the_withdrawal_history_is_listed(): void
    {
        $this->withdraw(250);

        $this->actingAs($this->runner)
            ->get(route('runner.earnings'))
            ->assertOk()
            ->assertSee('01712345678')
            ->assertSee('Paid');
    }

    public function test_only_runners_can_use_the_earnings_pages(): void
    {
        $this->actingAs(User::factory()->client()->create())->get(route('runner.earnings'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('runner.earnings'))->assertForbidden();
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('runner.earnings'))->assertRedirect(route('login'));
    }
}
