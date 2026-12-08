<?php

namespace Tests\Feature;

use App\Models\CurrencyRate;
use App\Models\ErrandCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F3: automatic cost calculation in BDT and the client's currency.
 */
class CostEstimateTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private ErrandCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        CurrencyRate::factory()->create(['code' => 'USD', 'rate_to_bdt' => 122]);
        $this->client = User::factory()->client()->create(['preferred_currency' => 'USD']);
        $this->category = ErrandCategory::factory()->create(['name' => 'Medicine delivery', 'base_service_fee' => 300]);
    }

    public function test_conversion_divides_by_the_rate_and_rounds_to_two_decimals(): void
    {
        $rate = CurrencyRate::find('USD');

        $this->assertSame(10.0, $rate->convertFromBdt(1220));
        $this->assertSame(2.46, $rate->convertFromBdt(300));
        $this->assertSame(10.02, $rate->convertFromBdt('1222.00'));
    }

    public function test_page_opens_empty_with_only_active_categories(): void
    {
        ErrandCategory::factory()->inactive()->create(['name' => 'Old category']);

        $this->actingAs($this->client)
            ->get(route('errands.cost'))
            ->assertOk()
            ->assertSee('Medicine delivery')
            ->assertDontSee('Old category')
            ->assertDontSee('Total (BDT)');
    }

    /**
     * SRS test case T3.
     */
    public function test_total_is_service_fee_plus_item_cost_and_usd_is_total_divided_by_the_rate(): void
    {
        $this->actingAs($this->client)
            ->get(route('errands.cost', ['errand_category_id' => $this->category->id, 'item_cost' => 922]))
            ->assertOk()
            ->assertSee('Total (BDT)')
            ->assertSee('BDT 300.00')
            ->assertSee('BDT 922.00')
            ->assertSee('BDT 1,222.00')
            ->assertSee('USD 10.02');
    }

    public function test_missing_item_cost_counts_as_zero(): void
    {
        $this->actingAs($this->client)
            ->get(route('errands.cost', ['errand_category_id' => $this->category->id]))
            ->assertOk()
            ->assertSee('BDT 300.00')
            ->assertSee('USD 2.46');
    }

    public function test_only_bdt_is_shown_when_the_clients_currency_has_no_rate(): void
    {
        $client = User::factory()->client()->create(['preferred_currency' => 'JPY']);

        $this->actingAs($client)
            ->get(route('errands.cost', ['errand_category_id' => $this->category->id]))
            ->assertOk()
            ->assertSee('BDT 300.00')
            ->assertSee('No exchange rate for JPY yet')
            ->assertDontSee('JPY 2');
    }

    public function test_an_inactive_category_is_rejected(): void
    {
        $inactive = ErrandCategory::factory()->inactive()->create();

        $this->actingAs($this->client)
            ->get(route('errands.cost', ['errand_category_id' => $inactive->id]))
            ->assertSessionHasErrors('errand_category_id');
    }

    public function test_a_negative_or_non_numeric_item_cost_is_rejected(): void
    {
        $this->actingAs($this->client)
            ->get(route('errands.cost', ['errand_category_id' => $this->category->id, 'item_cost' => -5]))
            ->assertSessionHasErrors('item_cost');

        $this->actingAs($this->client)
            ->get(route('errands.cost', ['errand_category_id' => $this->category->id, 'item_cost' => 'abc']))
            ->assertSessionHasErrors('item_cost');
    }

    public function test_runner_and_admin_cannot_open_the_page(): void
    {
        $this->actingAs(User::factory()->runner()->create())->get(route('errands.cost'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('errands.cost'))->assertForbidden();
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('errands.cost'))->assertRedirect(route('login'));
    }
}
