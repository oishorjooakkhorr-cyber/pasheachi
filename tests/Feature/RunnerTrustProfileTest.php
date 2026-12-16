<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Enums\TrustLevel;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RunnerTrustProfileTest extends TestCase
{
    use RefreshDatabase;

    private function createCompletedErrand(User $runner): Errand
    {
        $familyMember = FamilyMember::factory()->create([
            'district' => $runner->district,
        ]);

        return Errand::factory()->create([
            'family_member_id' => $familyMember->id,
            'runner_id' => $runner->id,
            'status' => ErrandStatus::Completed,
            'completed_at' => now(),
        ]);
    }

    public function test_approved_runner_can_view_own_trust_profile(): void
    {
        $runner = User::factory()
            ->runner('Dhaka')
            ->trustLevel(TrustLevel::Silver)
            ->create();

        config([
            'trust.levels.silver.minimum_completed_errands' => 1,
            'trust.levels.silver.minimum_average_rating' => 4.0,
            'trust.levels.gold.minimum_completed_errands' => 5,
        ]);
        Review::factory()->for($this->createCompletedErrand($runner))->create(['rating' => 5]);

        $response = $this->actingAs($runner)
            ->get(route('runner.profile'));

        $response->assertOk();
        $response->assertSee('Runner Trust Profile');
        $response->assertSee('Silver');
        $response->assertSee($runner->name);
        $response->assertSee('Completed Errands');
        $response->assertSee('Average Rating');
    }

    public function test_profile_shows_only_runners_own_completed_errands(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();
        $otherRunner = User::factory()->runner('Dhaka')->create();

        $ownCompletedErrand = $this->createCompletedErrand($runner);
        $this->createCompletedErrand($runner);

        $this->createCompletedErrand($otherRunner);

        $familyMember = FamilyMember::factory()->create([
            'district' => $runner->district,
        ]);

        Errand::factory()->create([
            'family_member_id' => $familyMember->id,
            'runner_id' => $runner->id,
            'status' => ErrandStatus::InProgress,
        ]);

        $response = $this->actingAs($runner)
            ->get(route('runner.profile'));

        $response->assertOk();
        $response->assertSee('2');
    }

    public function test_profile_calculates_average_rating_from_own_completed_errands(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $firstErrand = $this->createCompletedErrand($runner);
        $secondErrand = $this->createCompletedErrand($runner);

        Review::factory()->create([
            'errand_id' => $firstErrand->id,
            'rating' => 5,
        ]);

        Review::factory()->create([
            'errand_id' => $secondErrand->id,
            'rating' => 3,
        ]);

        $response = $this->actingAs($runner)
            ->get(route('runner.profile'));

        $response->assertOk();
        $response->assertSee('4.0');
    }

    public function test_profile_does_not_include_another_runners_reviews(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();
        $otherRunner = User::factory()->runner('Dhaka')->create();

        $ownErrand = $this->createCompletedErrand($runner);
        $otherErrand = $this->createCompletedErrand($otherRunner);

        Review::factory()->create([
            'errand_id' => $ownErrand->id,
            'rating' => 5,
        ]);

        Review::factory()->create([
            'errand_id' => $otherErrand->id,
            'rating' => 1,
        ]);

        $response = $this->actingAs($runner)
            ->get(route('runner.profile'));

        $response->assertOk();
        $response->assertSee('5.0');
        $response->assertDontSee('3.0');
    }

    public function test_client_cannot_access_runner_trust_profile(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)
            ->get(route('runner.profile'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_from_runner_profile(): void
    {
        $this->get(route('runner.profile'))
            ->assertRedirect(route('login'));
    }
}
