<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Models\Errand;
use App\Models\ErrandCategory;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F17 (SRS test T17): an emergency errand gets the fixed priority fee
 * and appears first in the runner feed.
 */
class EmergencyErrandTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private FamilyMember $mother;

    private ErrandCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->client()->create();
        $this->mother = FamilyMember::factory()->for($this->client, 'client')->create(['district' => 'Dhaka']);
        $this->category = ErrandCategory::factory()->create(['base_service_fee' => 300, 'is_active' => true]);
    }

    private function postErrand(array $extra = []): void
    {
        $this->actingAs($this->client)
            ->post(route('errands.store'), array_merge([
                'errand_category_id' => $this->category->id,
                'family_member_id' => $this->mother->id,
                'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
                'description' => 'Regular errand',
                'item_cost' => 1000,
            ], $extra))
            ->assertRedirect(route('client.errands.index'));
    }

    public function test_urgent_errand_gets_the_priority_fee_added_to_the_total(): void
    {
        $this->postErrand(['is_urgent' => 1, 'description' => 'Urgent medicine']);

        $errand = Errand::firstOrFail();

        $this->assertTrue($errand->is_urgent);
        $this->assertEquals(Errand::PRIORITY_FEE, (float) $errand->priority_fee);
        $this->assertSame(300.0 + 1000.0 + Errand::PRIORITY_FEE, $errand->total_cost);
    }

    public function test_regular_errand_has_no_priority_fee(): void
    {
        $this->postErrand();

        $errand = Errand::firstOrFail();

        $this->assertFalse($errand->is_urgent);
        $this->assertEquals(0, (float) $errand->priority_fee);
        $this->assertSame(1300.0, $errand->total_cost);
    }

    public function test_the_client_cannot_choose_the_priority_fee(): void
    {
        $this->postErrand(['is_urgent' => 1, 'priority_fee' => 1]);

        $this->assertEquals(Errand::PRIORITY_FEE, (float) Errand::firstOrFail()->priority_fee);
    }

    public function test_urgent_errand_appears_first_in_the_runner_feed(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        // The regular errand is posted first, the urgent one afterwards.
        $this->postErrand(['description' => 'Regular errand one']);
        $this->postErrand(['is_urgent' => 1, 'description' => 'Urgent errand two']);

        $this->actingAs($runner)
            ->get(route('runner.errands.index'))
            ->assertOk()
            ->assertSeeInOrder(['Urgent errand two', 'Regular errand one']);
    }

    public function test_runners_in_the_district_are_notified_of_an_urgent_errand(): void
    {
        $dhakaRunner = User::factory()->runner('Dhaka')->create();
        $sylhetRunner = User::factory()->runner('Sylhet')->create();

        $this->postErrand(['is_urgent' => 1, 'description' => 'Urgent medicine']);

        $this->assertSame(1, $dhakaRunner->notifications()->where('type', 'urgent_errand')->count());
        $this->assertSame(0, $sylhetRunner->notifications()->count());
    }

    public function test_the_cost_estimate_shows_the_priority_fee_when_urgent(): void
    {
        $this->actingAs($this->client)
            ->get(route('errands.cost', ['errand_category_id' => $this->category->id, 'item_cost' => 1000, 'urgent' => 1]))
            ->assertOk()
            ->assertSee('1,500.00');
    }

    public function test_posted_errands_start_as_posted(): void
    {
        $this->postErrand(['is_urgent' => 1]);

        $this->assertSame(ErrandStatus::Posted, Errand::firstOrFail()->status);
    }
}
