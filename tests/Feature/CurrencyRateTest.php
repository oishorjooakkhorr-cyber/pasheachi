<?php

namespace Tests\Feature;

use App\Models\CurrencyRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F3: the admin keeps the exchange rates up to date.
 */
class CurrencyRateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_sees_the_rates(): void
    {
        CurrencyRate::factory()->create(['code' => 'USD', 'rate_to_bdt' => 122]);
        CurrencyRate::factory()->create(['code' => 'SAR', 'rate_to_bdt' => 32.5]);

        $this->actingAs($this->admin)
            ->get(route('admin.rates.index'))
            ->assertOk()
            ->assertSee('USD')
            ->assertSee('SAR')
            ->assertSee('122.0000', false);
    }

    public function test_admin_can_add_a_rate_and_the_code_is_stored_in_capitals(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.rates.store'), ['code' => 'usd', 'rate_to_bdt' => 122.5])
            ->assertRedirect(route('admin.rates.index'))
            ->assertSessionHas('status', 'Rate added.');

        $this->assertDatabaseHas('currency_rates', ['code' => 'USD', 'rate_to_bdt' => 122.5]);
    }

    public function test_admin_can_update_a_rate(): void
    {
        CurrencyRate::factory()->create(['code' => 'USD', 'rate_to_bdt' => 122]);

        $this->actingAs($this->admin)
            ->patch(route('admin.rates.update', 'USD'), ['rate_to_bdt' => 125.25])
            ->assertRedirect(route('admin.rates.index'))
            ->assertSessionHas('status', 'USD rate updated.');

        $this->assertSame('125.2500', CurrencyRate::find('USD')->rate_to_bdt);
    }

    public function test_admin_can_remove_a_rate(): void
    {
        CurrencyRate::factory()->create(['code' => 'USD']);

        $this->actingAs($this->admin)
            ->delete(route('admin.rates.destroy', 'USD'))
            ->assertRedirect(route('admin.rates.index'));

        $this->assertDatabaseMissing('currency_rates', ['code' => 'USD']);
    }

    public function test_a_currency_cannot_be_added_twice(): void
    {
        CurrencyRate::factory()->create(['code' => 'USD']);

        $this->actingAs($this->admin)
            ->post(route('admin.rates.store'), ['code' => 'USD', 'rate_to_bdt' => 123])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('currency_rates', 1);
    }

    public function test_invalid_codes_and_rates_are_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.rates.store'), ['code' => 'US', 'rate_to_bdt' => 122])
            ->assertSessionHasErrors('code');
        $this->actingAs($this->admin)->post(route('admin.rates.store'), ['code' => 'U5D', 'rate_to_bdt' => 122])
            ->assertSessionHasErrors('code');
        $this->actingAs($this->admin)->post(route('admin.rates.store'), ['code' => 'USD', 'rate_to_bdt' => 0])
            ->assertSessionHasErrors('rate_to_bdt');
        $this->actingAs($this->admin)->post(route('admin.rates.store'), ['code' => 'USD', 'rate_to_bdt' => -3])
            ->assertSessionHasErrors('rate_to_bdt');
        $this->actingAs($this->admin)->post(route('admin.rates.store'), ['code' => 'USD'])
            ->assertSessionHasErrors('rate_to_bdt');

        $this->assertDatabaseCount('currency_rates', 0);
    }

    public function test_update_rejects_a_zero_rate(): void
    {
        CurrencyRate::factory()->create(['code' => 'USD', 'rate_to_bdt' => 122]);

        $this->actingAs($this->admin)
            ->patch(route('admin.rates.update', 'USD'), ['rate_to_bdt' => 0])
            ->assertSessionHasErrors('rate_to_bdt');

        $this->assertSame('122.0000', CurrencyRate::find('USD')->rate_to_bdt);
    }

    public function test_clients_and_runners_cannot_manage_rates(): void
    {
        CurrencyRate::factory()->create(['code' => 'USD', 'rate_to_bdt' => 122]);

        foreach ([User::factory()->client()->create(), User::factory()->runner()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.rates.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.rates.store'), ['code' => 'GBP', 'rate_to_bdt' => 155])->assertForbidden();
            $this->actingAs($user)->patch(route('admin.rates.update', 'USD'), ['rate_to_bdt' => 1])->assertForbidden();
            $this->actingAs($user)->delete(route('admin.rates.destroy', 'USD'))->assertForbidden();
        }

        $this->assertSame('122.0000', CurrencyRate::find('USD')->rate_to_bdt);
        $this->assertDatabaseCount('currency_rates', 1);
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('admin.rates.index'))->assertRedirect(route('login'));
    }
}
