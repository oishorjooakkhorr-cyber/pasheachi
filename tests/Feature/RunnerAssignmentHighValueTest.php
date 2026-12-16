<?php

namespace Tests\Feature;

use App\Enums\TrustLevel;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F4 with F18's rule: only Gold runners can take a high-value errand.
 * The errand costs 600 + 1,000 = BDT 1,600; the limit is BDT 1,000.
 */
class RunnerAssignmentHighValueTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private Errand $errand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->client()->create();
        $father = FamilyMember::factory()->for($this->client, 'client')->create(['district' => 'Sylhet']);
        $this->errand = Errand::factory()->for($father)->create(['service_fee' => 600, 'item_cost' => 1000]);
    }

    private function runner(TrustLevel $level): User
    {
        return User::factory()->runner('Sylhet')->trustLevel($level)->create();
    }

    private function pick(User $runner)
    {
        return $this->actingAs($this->client)
            ->post(route('errands.assign-runner', $this->errand), ['runner_id' => $runner->id]);
    }

    public function test_a_silver_runner_cannot_be_picked_for_a_high_value_errand(): void
    {
        config(['trust.high_value_threshold_bdt' => 1000]);

        $silver = $this->runner(TrustLevel::Silver);

        $this->pick($silver);

        $this->assertNull($this->errand->fresh()->runner_id);
    }

    public function test_a_gold_runner_can_be_picked_for_a_high_value_errand(): void
    {
        config(['trust.high_value_threshold_bdt' => 1000]);

        $gold = $this->runner(TrustLevel::Gold);

        $this->pick($gold);

        $this->assertSame($gold->id, $this->errand->fresh()->runner_id);
    }

    public function test_auto_assign_skips_runners_who_are_not_gold(): void
    {
        config(['trust.high_value_threshold_bdt' => 1000]);

        $this->runner(TrustLevel::Silver);
        $this->runner(TrustLevel::Bronze);

        $this->actingAs($this->client)->post(route('errands.auto-assign', $this->errand));

        $this->assertNull($this->errand->fresh()->runner_id);
    }

    public function test_auto_assign_picks_the_gold_runner(): void
    {
        config(['trust.high_value_threshold_bdt' => 1000]);

        $this->runner(TrustLevel::Silver);
        $gold = $this->runner(TrustLevel::Gold);

        $this->actingAs($this->client)->post(route('errands.auto-assign', $this->errand));

        $this->assertSame($gold->id, $this->errand->fresh()->runner_id);
    }

    public function test_the_choose_page_marks_the_runner_as_gold_only(): void
    {
        config(['trust.high_value_threshold_bdt' => 1000]);

        $this->runner(TrustLevel::Silver);

        $this->actingAs($this->client)
            ->get(route('errands.choose-runner', $this->errand))
            ->assertOk()
            ->assertSee('Gold runners only');
    }

    public function test_every_runner_qualifies_while_no_limit_is_set(): void
    {
        config(['trust.high_value_threshold_bdt' => null]);

        $bronze = $this->runner(TrustLevel::Bronze);

        $this->pick($bronze);

        $this->assertSame($bronze->id, $this->errand->fresh()->runner_id);
    }

    public function test_a_cheap_errand_can_go_to_any_runner(): void
    {
        config(['trust.high_value_threshold_bdt' => 5000]);

        $bronze = $this->runner(TrustLevel::Bronze);

        $this->pick($bronze);

        $this->assertSame($bronze->id, $this->errand->fresh()->runner_id);
    }
}
