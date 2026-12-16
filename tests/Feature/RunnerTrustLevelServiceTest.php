<?php

namespace Tests\Feature;

use App\Enums\DisputeStatus;
use App\Enums\ErrandStatus;
use App\Enums\TrustLevel;
use App\Models\Dispute;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\Review;
use App\Models\User;
use App\Services\RunnerTrustLevelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RunnerTrustLevelServiceTest extends TestCase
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

    private function addReview(Errand $errand, int $rating): void
    {
        Review::factory()->create([
            'errand_id' => $errand->id,
            'rating' => $rating,
        ]);
    }

    public function test_unconfigured_thresholds_preserve_existing_trust_level(): void
    {
        $runner = User::factory()
            ->runner('Dhaka')
            ->trustLevel(TrustLevel::Silver)
            ->create();

        config([
            'trust.levels' => [
                'bronze' => [
                    'minimum_completed_errands' => null,
                    'minimum_average_rating' => null,
                ],
                'silver' => [
                    'minimum_completed_errands' => null,
                    'minimum_average_rating' => null,
                ],
                'gold' => [
                    'minimum_completed_errands' => null,
                    'minimum_average_rating' => null,
                ],
            ],
        ]);

        $result = app(RunnerTrustLevelService::class)->recalculate($runner);

        $this->assertSame(TrustLevel::Silver, $result);
        $this->assertSame(TrustLevel::Silver, $runner->fresh()->trust_level);
    }

    public function test_runner_can_reach_silver_when_configured_requirements_are_met(): void
    {
        $runner = User::factory()
            ->runner('Dhaka')
            ->trustLevel(TrustLevel::Bronze)
            ->create();

        config([
            'trust.levels' => [
                'bronze' => [
                    'minimum_completed_errands' => null,
                    'minimum_average_rating' => null,
                ],
                'silver' => [
                    'minimum_completed_errands' => 2,
                    'minimum_average_rating' => 4.0,
                ],
                'gold' => [
                    'minimum_completed_errands' => 5,
                    'minimum_average_rating' => 4.5,
                ],
            ],
        ]);

        $firstErrand = $this->createCompletedErrand($runner);
        $secondErrand = $this->createCompletedErrand($runner);

        $this->addReview($firstErrand, 4);
        $this->addReview($secondErrand, 4);

        $result = app(RunnerTrustLevelService::class)->recalculate($runner);

        $this->assertSame(TrustLevel::Silver, $result);
        $this->assertSame(TrustLevel::Silver, $runner->fresh()->trust_level);
    }

    public function test_runner_can_reach_gold_when_configured_requirements_are_met(): void
    {
        $runner = User::factory()
            ->runner('Dhaka')
            ->trustLevel(TrustLevel::Bronze)
            ->create();

        config([
            'trust.levels' => [
                'bronze' => [
                    'minimum_completed_errands' => null,
                    'minimum_average_rating' => null,
                ],
                'silver' => [
                    'minimum_completed_errands' => 2,
                    'minimum_average_rating' => 4.0,
                ],
                'gold' => [
                    'minimum_completed_errands' => 5,
                    'minimum_average_rating' => 4.5,
                ],
            ],
        ]);

        for ($i = 0; $i < 5; $i++) {
            $errand = $this->createCompletedErrand($runner);
            $this->addReview($errand, 5);
        }

        $result = app(RunnerTrustLevelService::class)->recalculate($runner);

        $this->assertSame(TrustLevel::Gold, $result);
        $this->assertSame(TrustLevel::Gold, $runner->fresh()->trust_level);
    }

    public function test_reviews_from_other_runners_do_not_affect_trust_calculation(): void
    {
        $runner = User::factory()
            ->runner('Dhaka')
            ->trustLevel(TrustLevel::Bronze)
            ->create();

        $otherRunner = User::factory()
            ->runner('Dhaka')
            ->create();

        config([
            'trust.levels' => [
                'bronze' => [
                    'minimum_completed_errands' => null,
                    'minimum_average_rating' => null,
                ],
                'silver' => [
                    'minimum_completed_errands' => 2,
                    'minimum_average_rating' => 4.5,
                ],
                'gold' => [
                    'minimum_completed_errands' => 5,
                    'minimum_average_rating' => 4.5,
                ],
            ],
        ]);

        $firstErrand = $this->createCompletedErrand($runner);
        $secondErrand = $this->createCompletedErrand($runner);
        $otherErrand = $this->createCompletedErrand($otherRunner);

        $this->addReview($firstErrand, 5);
        $this->addReview($secondErrand, 5);
        $this->addReview($otherErrand, 1);

        $result = app(RunnerTrustLevelService::class)->recalculate($runner);

        $this->assertSame(TrustLevel::Silver, $result);
        $this->assertSame(TrustLevel::Silver, $runner->fresh()->trust_level);
    }

    public function test_upheld_dispute_can_block_trust_level_promotion(): void
    {
        $runner = User::factory()
            ->runner('Dhaka')
            ->trustLevel(TrustLevel::Bronze)
            ->create();

        config([
            'trust.levels' => [
                'bronze' => [
                    'minimum_completed_errands' => null,
                    'minimum_average_rating' => null,
                    'maximum_upheld_disputes' => null,
                ],
                'silver' => [
                    'minimum_completed_errands' => 2,
                    'minimum_average_rating' => 4.0,
                    'maximum_upheld_disputes' => 0,
                ],
                'gold' => [
                    'minimum_completed_errands' => 5,
                    'minimum_average_rating' => 4.5,
                    'maximum_upheld_disputes' => 0,
                ],
            ],
        ]);

        $firstErrand = $this->createCompletedErrand($runner);
        $secondErrand = $this->createCompletedErrand($runner);

        $this->addReview($firstErrand, 5);
        $this->addReview($secondErrand, 5);

        Dispute::factory()->create([
            'errand_id' => $firstErrand->id,
            'status' => DisputeStatus::Resolved,
        ]);

        $result = app(RunnerTrustLevelService::class)->recalculate($runner);

        $this->assertSame(TrustLevel::Bronze, $result);
        $this->assertSame(TrustLevel::Bronze, $runner->fresh()->trust_level);
    }

    public function test_rejected_dispute_does_not_block_trust_level_promotion(): void
    {
        $runner = User::factory()
            ->runner('Dhaka')
            ->trustLevel(TrustLevel::Bronze)
            ->create();

        config([
            'trust.levels' => [
                'bronze' => [
                    'minimum_completed_errands' => null,
                    'minimum_average_rating' => null,
                    'maximum_upheld_disputes' => null,
                ],
                'silver' => [
                    'minimum_completed_errands' => 2,
                    'minimum_average_rating' => 4.0,
                    'maximum_upheld_disputes' => 0,
                ],
                'gold' => [
                    'minimum_completed_errands' => 5,
                    'minimum_average_rating' => 4.5,
                    'maximum_upheld_disputes' => 0,
                ],
            ],
        ]);

        $firstErrand = $this->createCompletedErrand($runner);
        $secondErrand = $this->createCompletedErrand($runner);

        $this->addReview($firstErrand, 5);
        $this->addReview($secondErrand, 5);

        Dispute::factory()->create([
            'errand_id' => $firstErrand->id,
            'status' => DisputeStatus::Rejected,
        ]);

        $result = app(RunnerTrustLevelService::class)->recalculate($runner);

        $this->assertSame(TrustLevel::Silver, $result);
        $this->assertSame(TrustLevel::Silver, $runner->fresh()->trust_level);
    }

    public function test_runner_profile_refreshes_trust_after_review_and_dispute_changes(): void
    {
        config([
            'trust.levels.silver.minimum_completed_errands' => 1,
            'trust.levels.silver.minimum_average_rating' => 4.0,
            'trust.levels.silver.maximum_upheld_disputes' => 0,
            'trust.levels.gold.minimum_completed_errands' => 2,
            'trust.levels.gold.minimum_average_rating' => 4.5,
            'trust.levels.gold.maximum_upheld_disputes' => 0,
        ]);

        $runner = User::factory()->runner('Dhaka')->create();
        $first = $this->createCompletedErrand($runner);
        $second = $this->createCompletedErrand($runner);
        $review = Review::factory()->for($first)->create(['rating' => 5]);

        $this->actingAs($runner)->get(route('runner.profile'))->assertOk();
        $this->assertSame(TrustLevel::Gold, $runner->fresh()->trust_level);

        $secondReview = Review::factory()->for($second)->create(['rating' => 1]);
        $this->actingAs($runner)->get(route('runner.profile'))->assertOk();
        $this->assertSame(TrustLevel::Bronze, $runner->fresh()->trust_level);

        $secondReview->update(['rating' => 5]);
        $this->actingAs($runner)->get(route('runner.profile'))->assertOk();
        $this->assertSame(TrustLevel::Gold, $runner->fresh()->trust_level);

        $dispute = Dispute::factory()->for($first)->create(['status' => DisputeStatus::Open]);
        $this->actingAs($runner)->get(route('runner.profile'))->assertOk();
        $this->assertSame(TrustLevel::Gold, $runner->fresh()->trust_level);
        $dispute->update(['status' => DisputeStatus::Resolved]);
        $this->actingAs($runner)->get(route('runner.profile'))->assertOk();
        $this->assertSame(TrustLevel::Bronze, $runner->fresh()->trust_level);
        $dispute->update(['status' => DisputeStatus::Rejected]);
        $this->actingAs($runner)->get(route('runner.profile'))->assertOk();
        $this->assertSame(TrustLevel::Gold, $runner->fresh()->trust_level);

        $review->delete();
        $secondReview->delete();
        $this->actingAs($runner)->get(route('runner.profile'))->assertOk();
        $this->assertSame(TrustLevel::Bronze, $runner->fresh()->trust_level);
    }

    public function test_average_rating_uses_only_valid_one_to_five_reviews(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        foreach ([5, 3, 0, 6] as $rating) {
            $this->addReview($this->createCompletedErrand($runner), $rating);
        }

        $service = app(RunnerTrustLevelService::class);
        $stats = $service->statistics($runner);

        $this->assertSame(4, $stats['completedErrandsCount']);
        $this->assertSame(4.0, $stats['averageRating']);

        $other = User::factory()->runner('Dhaka')->create();
        $this->addReview($this->createCompletedErrand($other), 6);

        $this->assertNull($service->statistics($other)['averageRating']);
    }
}
