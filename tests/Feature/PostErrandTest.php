<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Models\ErrandCategory;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F2: post an errand.
 */
class PostErrandTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private FamilyMember $mother;

    private ErrandCategory $medicineDelivery;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->client()->create();
        $this->mother = FamilyMember::factory()->for($this->client, 'client')->create(['name' => 'Ayesha Begum']);
        $this->medicineDelivery = ErrandCategory::factory()->create([
            'name' => 'Medicine delivery',
            'base_service_fee' => 300,
        ]);
    }

    /**
     * A valid form for the client's mother, two days from now.
     *
     * @return array<string, mixed>
     */
    private function validForm(): array
    {
        return [
            'errand_category_id' => $this->medicineDelivery->id,
            'family_member_id' => $this->mother->id,
            'scheduled_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'description' => 'Pick up the monthly insulin and deliver it home.',
        ];
    }

    public function test_form_lists_only_active_categories_and_the_clients_own_family_members(): void
    {
        ErrandCategory::factory()->inactive()->create(['name' => 'Old category']);
        FamilyMember::factory()->create(['name' => 'Someone Else']);

        $this->actingAs($this->client)
            ->get(route('errands.create'))
            ->assertOk()
            ->assertSee('Medicine delivery')
            ->assertSee('Ayesha Begum')
            ->assertDontSee('Old category')
            ->assertDontSee('Someone Else');
    }

    public function test_client_without_family_members_is_asked_to_add_one_first(): void
    {
        $this->actingAs(User::factory()->client()->create())
            ->get(route('errands.create'))
            ->assertOk()
            ->assertSee('Add a family member first');
    }

    public function test_runner_and_admin_cannot_post_errands(): void
    {
        $this->actingAs(User::factory()->runner()->create())
            ->post(route('errands.store'), $this->validForm())
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('errands.create'))
            ->assertForbidden();

        $this->assertDatabaseCount('errands', 0);
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('errands.create'))->assertRedirect(route('login'));
    }

    public function test_client_can_post_an_errand(): void
    {
        $this->actingAs($this->client)
            ->post(route('errands.store'), $this->validForm())
            ->assertRedirect(route('client.errands.index'))
            ->assertSessionHas('status', 'Errand posted.');

        $this->assertDatabaseHas('errands', [
            'client_id' => $this->client->id,
            'family_member_id' => $this->mother->id,
            'errand_category_id' => $this->medicineDelivery->id,
            'description' => 'Pick up the monthly insulin and deliver it home.',
            'status' => ErrandStatus::Posted->value,
            'service_fee' => 300,
            'runner_id' => null,
        ]);
    }

    /**
     * SRS test case T2.
     */
    public function test_errand_with_a_past_date_is_rejected(): void
    {
        $this->actingAs($this->client)
            ->from(route('errands.create'))
            ->post(route('errands.store'), [
                ...$this->validForm(),
                'scheduled_at' => now()->subDay()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('errands.create'))
            ->assertSessionHasErrors(['scheduled_at' => 'The date and time must be in the future.']);

        $this->assertDatabaseCount('errands', 0);
    }

    public function test_inactive_category_is_rejected(): void
    {
        $inactiveCategory = ErrandCategory::factory()->inactive()->create();

        $this->actingAs($this->client)
            ->post(route('errands.store'), [...$this->validForm(), 'errand_category_id' => $inactiveCategory->id])
            ->assertSessionHasErrors('errand_category_id');

        $this->assertDatabaseCount('errands', 0);
    }

    public function test_client_cannot_post_an_errand_for_another_clients_family_member(): void
    {
        $someoneElsesMother = FamilyMember::factory()->create();

        $this->actingAs($this->client)
            ->post(route('errands.store'), [...$this->validForm(), 'family_member_id' => $someoneElsesMother->id])
            ->assertSessionHasErrors('family_member_id');

        $this->assertDatabaseCount('errands', 0);
    }

    public function test_all_fields_are_required(): void
    {
        $this->actingAs($this->client)
            ->post(route('errands.store'), [])
            ->assertSessionHasErrors(['errand_category_id', 'family_member_id', 'scheduled_at', 'description']);

        $this->assertDatabaseCount('errands', 0);
    }
}
