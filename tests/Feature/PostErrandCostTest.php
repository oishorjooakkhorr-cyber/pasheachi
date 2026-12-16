<?php

namespace Tests\Feature;

use App\Models\CurrencyRate;
use App\Models\Errand;
use App\Models\ErrandCategory;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F3 on the Post-an-errand page: the item cost, the cost preview, and the
 * preferred currency on the profile page.
 */
class PostErrandCostTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private FamilyMember $mother;

    private ErrandCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        CurrencyRate::create(['code' => 'USD', 'rate_to_bdt' => 122]);

        $this->client = User::factory()->client()->create(['preferred_currency' => 'USD']);
        $this->mother = FamilyMember::factory()->for($this->client, 'client')->create(['district' => 'Dhaka']);
        $this->category = ErrandCategory::factory()->create(['base_service_fee' => 300, 'is_active' => true]);
    }

    private function postErrand(array $data = [])
    {
        return $this->actingAs($this->client)->post(route('errands.store'), $data + [
            'errand_category_id' => $this->category->id,
            'family_member_id' => $this->mother->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'description' => 'Buy the medicine and deliver it.',
        ]);
    }

    public function test_the_post_page_has_the_item_cost_field_and_the_cost_preview(): void
    {
        $this->actingAs($this->client)
            ->get(route('errands.create'))
            ->assertOk()
            ->assertSee('item_cost')
            ->assertSee('cost-estimate')
            ->assertSee('data-fee="300', false);
    }

    public function test_the_item_cost_is_saved_with_the_errand(): void
    {
        $this->postErrand(['item_cost' => '922.50'])->assertSessionHasNoErrors();

        $errand = Errand::firstOrFail();

        $this->assertEqualsWithDelta(922.5, (float) $errand->item_cost, 0.001);
        $this->assertEqualsWithDelta(1222.5, $errand->total_cost, 0.001);
    }

    public function test_a_blank_item_cost_is_saved_as_zero(): void
    {
        $this->postErrand(['item_cost' => ''])->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(0.0, (float) Errand::firstOrFail()->item_cost, 0.001);
    }

    public function test_a_negative_or_text_item_cost_is_rejected(): void
    {
        $this->postErrand(['item_cost' => '-5'])->assertSessionHasErrors('item_cost');
        $this->postErrand(['item_cost' => 'lots'])->assertSessionHasErrors('item_cost');

        $this->assertSame(0, Errand::count());
    }

    public function test_a_client_can_choose_a_preferred_currency_on_the_profile(): void
    {
        CurrencyRate::create(['code' => 'AED', 'rate_to_bdt' => 33.2]);

        $this->actingAs($this->client)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Preferred currency');

        $this->actingAs($this->client)
            ->patch('/profile', [
                'name' => $this->client->name,
                'email' => $this->client->email,
                'preferred_currency' => 'AED',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('AED', $this->client->fresh()->preferred_currency);
    }

    public function test_a_currency_without_a_rate_is_rejected(): void
    {
        $this->actingAs($this->client)
            ->patch('/profile', [
                'name' => $this->client->name,
                'email' => $this->client->email,
                'preferred_currency' => 'XYZ',
            ])
            ->assertSessionHasErrors('preferred_currency');

        $this->assertSame('USD', $this->client->fresh()->preferred_currency);
    }

    public function test_the_currency_can_be_cleared_to_bdt_only(): void
    {
        $this->actingAs($this->client)
            ->patch('/profile', [
                'name' => $this->client->name,
                'email' => $this->client->email,
                'preferred_currency' => '',
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->client->fresh()->preferred_currency);
    }
}
