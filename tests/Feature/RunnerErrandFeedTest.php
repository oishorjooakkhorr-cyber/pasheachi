<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Enums\TrustLevel;
use App\Enums\VerificationStatus;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RunnerErrandFeedTest extends TestCase
{
    use RefreshDatabase;

    private function createPostedErrand(string $district, array $attributes = []): Errand
    {
        $familyMember = FamilyMember::factory()->create([
            'district' => $district,
        ]);

        return Errand::factory()->create(array_merge([
            'family_member_id' => $familyMember->id,
        ], $attributes));
    }

    public function test_approved_runner_can_see_errands_from_own_district(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $sameDistrictErrand = $this->createPostedErrand('Dhaka');
        $this->createPostedErrand('Chattogram');

        $response = $this->actingAs($runner)->get(route('runner.errands.index'));

        $response->assertOk();
        $response->assertSee($sameDistrictErrand->description);
    }

    public function test_runner_cannot_see_errands_from_other_district(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $otherDistrictErrand = $this->createPostedErrand('Chattogram');

        $response = $this->actingAs($runner)->get(route('runner.errands.index'));

        $response->assertOk();
        $response->assertDontSee($otherDistrictErrand->description);
    }

    public function test_urgent_errands_are_displayed_before_regular_errands(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $this->createPostedErrand('Dhaka', [
            'description' => 'Regular task marker',
            'is_urgent' => false,
        ]);

        $this->createPostedErrand('Dhaka', [
            'description' => 'Urgent task marker',
            'is_urgent' => true,
        ]);

        $response = $this->actingAs($runner)->get(route('runner.errands.index'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'Urgent task marker',
            'Regular task marker',
        ]);
    }

    public function test_runner_feed_shows_15_errands_per_page(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        for ($i = 0; $i < 16; $i++) {
            $this->createPostedErrand('Dhaka');
        }

        $response = $this->actingAs($runner)->get(route('runner.errands.index'));

        $response->assertOk();
        $response->assertViewHas('errands', function ($errands) {
            return $errands->count() === 15 && $errands->total() === 16;
        });
    }

    public function test_pending_runner_is_sent_to_the_account_status_page(): void
    {
        $runner = User::factory()
            ->runner('Dhaka')
            ->pendingVerification()
            ->create();

        $this->actingAs($runner)
            ->get(route('runner.errands.index'))
            ->assertRedirect(route('runner.pending'));

        $this->actingAs($runner)
            ->get(route('runner.pending'))
            ->assertOk()
            ->assertSee('An admin will check them soon.');
    }

    public function test_rejected_runner_is_sent_to_the_account_status_page(): void
    {
        $runner = User::factory()
            ->runner('Dhaka')
            ->create(['verification_status' => VerificationStatus::Rejected]);

        $this->actingAs($runner)
            ->get(route('runner.errands.mine'))
            ->assertRedirect(route('runner.pending'));

        $this->actingAs($runner)
            ->get(route('runner.pending'))
            ->assertOk()
            ->assertSee('Your application was not approved.');
    }

    public function test_approved_runner_can_accept_an_errand_and_receive_otp(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createPostedErrand('Dhaka');

        $response = $this->actingAs($runner)
            ->post(route('runner.errands.accept', $errand));

        $response->assertRedirect(route('runner.errands.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'runner_id' => $runner->id,
            'status' => ErrandStatus::Accepted->value,
        ]);

        $savedOtp = $errand->fresh()->otp_code;

        $this->assertNotNull($savedOtp);
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $savedOtp);
    }

    public function test_each_accepted_errand_receives_a_unique_otp(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $firstErrand = $this->createPostedErrand('Dhaka');
        $secondErrand = $this->createPostedErrand('Dhaka');

        $this->actingAs($runner)
            ->post(route('runner.errands.accept', $firstErrand));

        $this->post(route('runner.errands.accept', $secondErrand));

        $firstOtp = $firstErrand->fresh()->otp_code;
        $secondOtp = $secondErrand->fresh()->otp_code;

        $this->assertNotNull($firstOtp);
        $this->assertNotNull($secondOtp);

        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $firstOtp);
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $secondOtp);

        $this->assertNotSame($firstOtp, $secondOtp);
    }

    public function test_second_runner_cannot_accept_an_already_accepted_errand(): void
    {
        $firstRunner = User::factory()->runner('Dhaka')->create();
        $secondRunner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createPostedErrand('Dhaka');

        $this->actingAs($firstRunner)
            ->post(route('runner.errands.accept', $errand))
            ->assertRedirect(route('runner.errands.index'));

        $response = $this->actingAs($secondRunner)
            ->post(route('runner.errands.accept', $errand));

        $response->assertRedirect(route('runner.errands.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'runner_id' => $firstRunner->id,
            'status' => ErrandStatus::Accepted->value,
        ]);
    }

    public function test_runner_cannot_accept_an_errand_from_another_district(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createPostedErrand('Chattogram');

        $this->actingAs($runner)
            ->post(route('runner.errands.accept', $errand))
            ->assertForbidden();

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'runner_id' => null,
            'status' => ErrandStatus::Posted->value,
        ]);
    }

    public function test_silver_runner_cannot_accept_high_value_errand(): void
    {
        config(['trust.high_value_threshold_bdt' => 10000]);

        $runner = User::factory()
            ->runner('Dhaka')
            ->trustLevel(TrustLevel::Silver)
            ->create();

        $errand = $this->createPostedErrand('Dhaka', [
            'service_fee' => 500,
            'item_cost' => 10000,
            'priority_fee' => 0,
        ]);

        $this->actingAs($runner)
            ->post(route('runner.errands.accept', $errand))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'runner_id' => null,
            'status' => ErrandStatus::Posted->value,
        ]);
    }

    public function test_gold_runner_can_accept_high_value_errand(): void
    {
        config(['trust.high_value_threshold_bdt' => 10000]);

        $runner = User::factory()
            ->runner('Dhaka')
            ->trustLevel(TrustLevel::Gold)
            ->create();

        $errand = $this->createPostedErrand('Dhaka', [
            'service_fee' => 500,
            'item_cost' => 10000,
            'priority_fee' => 0,
        ]);

        $this->actingAs($runner)
            ->post(route('runner.errands.accept', $errand))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'runner_id' => $runner->id,
            'status' => ErrandStatus::Accepted->value,
        ]);
    }
}
