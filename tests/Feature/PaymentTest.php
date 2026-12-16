<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Enums\PaymentStatus;
use App\Models\CurrencyRate;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\Payment;
use App\Models\Proof;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F8: pay for an errand (escrow), get a receipt, release on OTP.
 *
 * The errand costs 300 + 922 = BDT 1,222, which is USD 10.02 at 122.
 */
class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private Errand $errand;

    protected function setUp(): void
    {
        parent::setUp();

        CurrencyRate::create(['code' => 'USD', 'rate_to_bdt' => 122]);

        $this->client = User::factory()->client()->create(['preferred_currency' => 'USD']);
        $mother = FamilyMember::factory()->for($this->client, 'client')->create(['district' => 'Dhaka']);

        $this->errand = Errand::factory()->for($mother)->create([
            'service_fee' => 300,
            'item_cost' => 922,
            'priority_fee' => 0,
        ]);
    }

    private function pay(?User $user = null, array $data = ['agree' => 1])
    {
        return $this->actingAs($user ?? $this->client)
            ->post(route('payments.store', $this->errand), $data);
    }

    public function test_checkout_shows_the_cost_in_bdt_and_the_clients_currency(): void
    {
        $this->actingAs($this->client)
            ->get(route('payments.checkout', $this->errand))
            ->assertOk()
            ->assertSee('1,222.00')
            ->assertSee('USD 10.02');
    }

    public function test_paying_holds_the_money_in_escrow(): void
    {
        $this->pay()->assertRedirect(route('payments.receipt', $this->errand));

        $payment = Payment::firstOrFail();

        $this->assertSame($this->errand->id, $payment->errand_id);
        $this->assertSame(PaymentStatus::Held, $payment->status);
        $this->assertSame('USD', $payment->currency);
        $this->assertEqualsWithDelta(1222.0, (float) $payment->amount_bdt, 0.001);
        $this->assertEqualsWithDelta(10.02, (float) $payment->amount_foreign, 0.001);
        $this->assertEqualsWithDelta(122.0, (float) $payment->exchange_rate, 0.001);
        $this->assertEqualsWithDelta(122.2, (float) $payment->commission, 0.001);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_the_checkbox_must_be_ticked(): void
    {
        $this->pay(data: [])->assertSessionHasErrors('agree');

        $this->assertSame(0, Payment::count());
    }

    public function test_a_client_without_a_currency_pays_in_bdt(): void
    {
        $this->client->update(['preferred_currency' => null]);

        $this->pay();

        $payment = Payment::firstOrFail();

        $this->assertSame('BDT', $payment->currency);
        $this->assertEqualsWithDelta(1.0, (float) $payment->exchange_rate, 0.001);
        $this->assertEqualsWithDelta(1222.0, (float) $payment->amount_foreign, 0.001);
    }

    public function test_the_exchange_rate_is_copied_so_a_later_rate_change_does_not_alter_the_payment(): void
    {
        $this->pay();

        CurrencyRate::find('USD')->update(['rate_to_bdt' => 150]);

        $this->assertEqualsWithDelta(122.0, (float) Payment::firstOrFail()->exchange_rate, 0.001);
    }

    public function test_an_errand_cannot_be_paid_twice(): void
    {
        $this->pay();
        $this->pay()->assertSessionHas('error');

        $this->assertSame(1, Payment::count());
    }

    public function test_a_completed_errand_cannot_be_paid(): void
    {
        $this->errand->update(['status' => ErrandStatus::Completed]);

        $this->pay()->assertSessionHas('error');

        $this->assertSame(0, Payment::count());
    }

    public function test_another_client_cannot_pay_or_view_the_checkout(): void
    {
        $stranger = User::factory()->client()->create();

        $this->actingAs($stranger)->get(route('payments.checkout', $this->errand))->assertForbidden();
        $this->pay($stranger)->assertForbidden();

        $this->assertSame(0, Payment::count());
    }

    public function test_runner_and_admin_cannot_use_checkout(): void
    {
        $this->actingAs(User::factory()->runner('Dhaka')->create())
            ->get(route('payments.checkout', $this->errand))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('payments.checkout', $this->errand))->assertForbidden();
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('payments.checkout', $this->errand))->assertRedirect(route('login'));
    }

    public function test_an_already_paid_errand_sends_the_client_to_the_receipt(): void
    {
        $this->pay();

        $this->actingAs($this->client)
            ->get(route('payments.checkout', $this->errand))
            ->assertRedirect(route('payments.receipt', $this->errand));
    }

    public function test_the_receipt_page_shows_the_amounts_and_status(): void
    {
        $this->pay();

        $payment = Payment::firstOrFail();

        $this->actingAs($this->client)
            ->get(route('payments.receipt', $this->errand))
            ->assertOk()
            ->assertSee($payment->receiptNumber())
            ->assertSee('1,222.00')
            ->assertSee('USD 10.02')
            ->assertSee('Held');
    }

    public function test_the_receipt_can_be_downloaded_as_a_pdf(): void
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->markTestSkipped('Run "composer require barryvdh/laravel-dompdf" first.');
        }

        $this->pay();

        $response = $this->actingAs($this->client)->get(route('payments.receipt.pdf', $this->errand));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_the_receipt_is_private_to_the_client(): void
    {
        $this->pay();

        $this->actingAs(User::factory()->client()->create())
            ->get(route('payments.receipt', $this->errand))->assertForbidden();
    }

    public function test_confirming_the_otp_releases_the_runners_share(): void
    {
        $runner = User::factory()->runner('Dhaka')->create(['balance' => 0]);

        $this->errand->update([
            'runner_id' => $runner->id,
            'status' => ErrandStatus::InProgress,
            'otp_code' => '482615',
        ]);

        Proof::factory()->for($this->errand)->create();

        $this->pay();

        $this->actingAs($runner)
            ->post(route('runner.errands.confirm', $this->errand), ['otp_code' => '482615'])
            ->assertSessionHas('success');

        $payment = Payment::firstOrFail();

        $this->assertSame(PaymentStatus::Released, $payment->status);
        $this->assertEqualsWithDelta(1099.8, (float) $runner->fresh()->balance, 0.001);
        $this->assertSame(ErrandStatus::Completed, $this->errand->fresh()->status);
    }

    public function test_a_wrong_otp_keeps_the_money_held(): void
    {
        $runner = User::factory()->runner('Dhaka')->create(['balance' => 0]);

        $this->errand->update([
            'runner_id' => $runner->id,
            'status' => ErrandStatus::InProgress,
            'otp_code' => '482615',
        ]);

        Proof::factory()->for($this->errand)->create();

        $this->pay();

        $this->actingAs($runner)
            ->post(route('runner.errands.confirm', $this->errand), ['otp_code' => '111111'])
            ->assertSessionHas('error');

        $this->assertSame(PaymentStatus::Held, Payment::firstOrFail()->status);
        $this->assertEqualsWithDelta(0.0, (float) $runner->fresh()->balance, 0.001);
    }

    public function test_completing_an_unpaid_errand_still_works_and_pays_nothing(): void
    {
        $runner = User::factory()->runner('Dhaka')->create(['balance' => 0]);

        $this->errand->update([
            'runner_id' => $runner->id,
            'status' => ErrandStatus::InProgress,
            'otp_code' => '482615',
        ]);

        Proof::factory()->for($this->errand)->create();

        $this->actingAs($runner)
            ->post(route('runner.errands.confirm', $this->errand), ['otp_code' => '482615'])
            ->assertSessionHas('success');

        $this->assertEqualsWithDelta(0.0, (float) $runner->fresh()->balance, 0.001);
    }

    public function test_a_payment_can_only_be_released_once(): void
    {
        $runner = User::factory()->runner('Dhaka')->create(['balance' => 0]);
        $this->errand->update(['runner_id' => $runner->id, 'status' => ErrandStatus::InProgress]);

        $this->pay();
        $payment = Payment::firstOrFail();

        $this->assertTrue($payment->releaseToRunner());
        $this->assertFalse($payment->releaseToRunner());

        $this->assertEqualsWithDelta(1099.8, (float) $runner->fresh()->balance, 0.001);
    }

    public function test_the_client_list_offers_pay_now_then_the_receipt(): void
    {
        $this->actingAs($this->client)
            ->get(route('client.errands.index'))
            ->assertOk()
            ->assertSee('Pay now');

        $this->pay();

        $this->actingAs($this->client)
            ->get(route('client.errands.index'))
            ->assertOk()
            ->assertDontSee('Pay now')
            ->assertSee('Receipt');
    }
}
