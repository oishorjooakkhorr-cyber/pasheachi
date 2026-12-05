<?php

namespace Tests\Feature;

use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\Proof;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F6: care history of one family member.
 */
class CareHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private FamilyMember $mother;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->client()->create();
        $this->mother = FamilyMember::factory()->for($this->client, 'client')->create(['name' => 'Ayesha Begum']);
    }

    /**
     * SRS test case T6.
     */
    public function test_history_shows_only_that_members_errands_newest_first_with_proofs(): void
    {
        $olderErrand = Errand::factory()->completed()->for($this->mother)->create([
            'description' => 'Older errand: insulin delivery',
            'scheduled_at' => now()->subDays(10),
        ]);
        Proof::factory()->for($olderErrand)->create(['type' => 'photo', 'note' => 'Insulin handed over at home']);

        Errand::factory()->for($this->mother)->create([
            'description' => 'Newer errand: grocery shopping',
            'scheduled_at' => now()->addDays(3),
        ]);

        $father = FamilyMember::factory()->for($this->client, 'client')->create();
        Errand::factory()->for($father)->create(['description' => 'Father errand: doctor visit']);

        $this->actingAs($this->client)
            ->get(route('family.history', $this->mother))
            ->assertOk()
            ->assertSeeInOrder(['Newer errand: grocery shopping', 'Older errand: insulin delivery'])
            ->assertSee('Insulin handed over at home')
            ->assertDontSee('Father errand: doctor visit');
    }

    public function test_history_shows_each_errands_total_cost(): void
    {
        Errand::factory()->for($this->mother)->create([
            'service_fee' => 300,
            'item_cost' => 200,
            'priority_fee' => 150,
        ]);

        $this->actingAs($this->client)
            ->get(route('family.history', $this->mother))
            ->assertSee('৳650.00');
    }

    public function test_history_shows_15_errands_per_page(): void
    {
        Errand::factory()->count(16)->for($this->mother)->create();

        $this->actingAs($this->client)
            ->get(route('family.history', $this->mother))
            ->assertViewHas('errands', fn ($errands) => $errands->count() === 15 && $errands->total() === 16);

        $this->actingAs($this->client)
            ->get(route('family.history', ['familyMember' => $this->mother, 'page' => 2]))
            ->assertViewHas('errands', fn ($errands) => $errands->count() === 1);
    }

    public function test_family_member_without_errands_shows_a_message(): void
    {
        $this->actingAs($this->client)
            ->get(route('family.history', $this->mother))
            ->assertOk()
            ->assertSee('No errands for Ayesha Begum yet.');
    }

    public function test_client_cannot_see_another_clients_family_history(): void
    {
        $someoneElsesMother = FamilyMember::factory()->create();
        Errand::factory()->for($someoneElsesMother)->create(['description' => 'Private errand']);

        $this->actingAs($this->client)
            ->get(route('family.history', $someoneElsesMother))
            ->assertForbidden()
            ->assertDontSee('Private errand');
    }

    public function test_runner_and_admin_cannot_open_a_care_history(): void
    {
        $this->actingAs(User::factory()->runner()->create())
            ->get(route('family.history', $this->mother))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('family.history', $this->mother))
            ->assertForbidden();
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('family.history', $this->mother))->assertRedirect(route('login'));
    }
}
