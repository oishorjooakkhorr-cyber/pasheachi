<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Enums\TrustLevel;
use App\Enums\VerificationStatus;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\Review;
use App\Models\User;
use App\Services\RunnerMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F4: choose a runner or auto-assign one.
 */
class RunnerAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private Errand $errand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->client()->create();
        $father = FamilyMember::factory()->for($this->client, 'client')->create(['district' => 'Sylhet']);
        $this->errand = Errand::factory()->for($father)->create(['description' => 'Take Father to the clinic.']);
    }

    private function runner(string $district = 'Sylhet', TrustLevel $level = TrustLevel::Bronze, string $name = 'Runner'): User
    {
        return User::factory()->runner($district)->trustLevel($level)->create(['name' => $name]);
    }

    private function review(User $runner, int $rating): void
    {
        $errand = Errand::factory()->completed()->create(['runner_id' => $runner->id]);
        Review::create(['errand_id' => $errand->id, 'rating' => $rating]);
    }

    public function test_awaiting_page_lists_only_the_clients_own_unassigned_errands(): void
    {
        $assigned = Errand::factory()->accepted()->for(FamilyMember::factory()->for($this->client, 'client')->create())->create(['description' => 'Already assigned errand']);
        $someoneElses = Errand::factory()->create(['description' => 'Somebody else errand']);

        $this->actingAs($this->client)
            ->get(route('errands.awaiting-runner'))
            ->assertOk()
            ->assertSee('Take Father to the clinic.')
            ->assertDontSee('Already assigned errand')
            ->assertDontSee('Somebody else errand');
    }

    public function test_choose_page_shows_only_approved_runners_in_the_family_members_district(): void
    {
        $this->runner('Sylhet', TrustLevel::Gold, 'Sylhet Approved');
        $this->runner('Dhaka', TrustLevel::Gold, 'Dhaka Approved');
        User::factory()->runner('Sylhet')->pendingVerification()->create(['name' => 'Sylhet Pending']);
        User::factory()->runner('Sylhet')->create(['name' => 'Sylhet Rejected', 'verification_status' => VerificationStatus::Rejected]);

        $this->actingAs($this->client)
            ->get(route('errands.choose-runner', $this->errand))
            ->assertOk()
            ->assertSee('Sylhet Approved')
            ->assertSee('Gold')
            ->assertDontSee('Dhaka Approved')
            ->assertDontSee('Sylhet Pending')
            ->assertDontSee('Sylhet Rejected');
    }

    public function test_choose_page_shows_rating_and_completed_count(): void
    {
        $runner = $this->runner(name: 'Rated Runner');
        $this->review($runner, 5);
        $this->review($runner, 4);

        $this->actingAs($this->client)
            ->get(route('errands.choose-runner', $this->errand))
            ->assertOk()
            ->assertSee('4.5 / 5');
    }

    public function test_client_can_pick_a_runner_and_the_errand_becomes_accepted_with_an_otp(): void
    {
        $runner = $this->runner(name: 'Picked Runner');

        $this->actingAs($this->client)
            ->post(route('errands.assign-runner', $this->errand), ['runner_id' => $runner->id])
            ->assertRedirect(route('client.errands.index'));

        $errand = $this->errand->fresh();
        $this->assertSame($runner->id, $errand->runner_id);
        $this->assertSame(ErrandStatus::Accepted, $errand->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $errand->otp_code);
    }

    public function test_a_runner_from_another_district_cannot_be_picked(): void
    {
        $runner = $this->runner('Dhaka');

        $this->actingAs($this->client)
            ->post(route('errands.assign-runner', $this->errand), ['runner_id' => $runner->id])
            ->assertRedirect(route('errands.choose-runner', $this->errand))
            ->assertSessionHas('error');

        $this->assertNull($this->errand->fresh()->runner_id);
    }

    public function test_a_pending_runner_cannot_be_picked(): void
    {
        $runner = User::factory()->runner('Sylhet')->pendingVerification()->create();

        $this->actingAs($this->client)
            ->post(route('errands.assign-runner', $this->errand), ['runner_id' => $runner->id])
            ->assertSessionHas('error');

        $this->assertNull($this->errand->fresh()->runner_id);
    }

    public function test_a_busy_runner_cannot_be_picked(): void
    {
        $runner = $this->runner();
        Errand::factory()->count(RunnerMatcher::MAX_ACTIVE_ERRANDS)->create([
            'runner_id' => $runner->id,
            'status' => ErrandStatus::InProgress,
        ]);

        $this->actingAs($this->client)
            ->post(route('errands.assign-runner', $this->errand), ['runner_id' => $runner->id])
            ->assertSessionHas('error');

        $this->assertNull($this->errand->fresh()->runner_id);
    }

    public function test_picking_without_a_runner_or_with_a_client_id_is_rejected(): void
    {
        $this->actingAs($this->client)
            ->post(route('errands.assign-runner', $this->errand), [])
            ->assertSessionHasErrors('runner_id');

        $this->actingAs($this->client)
            ->post(route('errands.assign-runner', $this->errand), ['runner_id' => $this->client->id])
            ->assertSessionHasErrors('runner_id');

        $this->assertNull($this->errand->fresh()->runner_id);
    }

    public function test_an_errand_that_already_has_a_runner_cannot_be_assigned_again(): void
    {
        $first = $this->runner(name: 'First Runner');
        $second = $this->runner(name: 'Second Runner');

        $this->actingAs($this->client)->post(route('errands.assign-runner', $this->errand), ['runner_id' => $first->id]);

        $this->actingAs($this->client)
            ->post(route('errands.assign-runner', $this->errand), ['runner_id' => $second->id])
            ->assertRedirect(route('client.errands.index'))
            ->assertSessionHas('status', 'This errand already has a runner.');

        $this->actingAs($this->client)
            ->post(route('errands.auto-assign', $this->errand))
            ->assertSessionHas('status', 'This errand already has a runner.');

        $this->assertSame($first->id, $this->errand->fresh()->runner_id);
    }

    /**
     * SRS test case T4.
     */
    public function test_auto_assign_chooses_only_a_verified_available_runner_from_the_errands_district(): void
    {
        $this->runner('Dhaka', TrustLevel::Gold, 'Dhaka Gold');
        User::factory()->runner('Sylhet')->trustLevel(TrustLevel::Gold)->pendingVerification()->create(['name' => 'Pending Gold']);
        $busy = $this->runner('Sylhet', TrustLevel::Gold, 'Busy Gold');
        Errand::factory()->count(RunnerMatcher::MAX_ACTIVE_ERRANDS)->create(['runner_id' => $busy->id, 'status' => ErrandStatus::OnTheWay]);
        $expected = $this->runner('Sylhet', TrustLevel::Bronze, 'Sylhet Bronze');

        $this->actingAs($this->client)
            ->post(route('errands.auto-assign', $this->errand))
            ->assertRedirect(route('client.errands.index'));

        $errand = $this->errand->fresh();
        $this->assertSame($expected->id, $errand->runner_id);
        $this->assertSame(ErrandStatus::Accepted, $errand->status);
        $this->assertNotNull($errand->otp_code);
    }

    public function test_auto_assign_prefers_the_higher_trust_level(): void
    {
        $this->runner('Sylhet', TrustLevel::Silver, 'Silver');
        $gold = $this->runner('Sylhet', TrustLevel::Gold, 'Gold');

        $this->actingAs($this->client)->post(route('errands.auto-assign', $this->errand));

        $this->assertSame($gold->id, $this->errand->fresh()->runner_id);
    }

    public function test_auto_assign_breaks_a_trust_tie_by_rating(): void
    {
        $lowRated = $this->runner('Sylhet', TrustLevel::Silver, 'Low rated');
        $highRated = $this->runner('Sylhet', TrustLevel::Silver, 'High rated');
        $this->review($lowRated, 3);
        $this->review($highRated, 5);

        $this->actingAs($this->client)->post(route('errands.auto-assign', $this->errand));

        $this->assertSame($highRated->id, $this->errand->fresh()->runner_id);
    }

    public function test_auto_assign_breaks_a_rating_tie_by_completed_count(): void
    {
        $newcomer = $this->runner('Sylhet', TrustLevel::Bronze, 'Newcomer');
        $experienced = $this->runner('Sylhet', TrustLevel::Bronze, 'Experienced');
        Errand::factory()->completed()->count(2)->create(['runner_id' => $experienced->id]);

        $this->assertSame($experienced->id, (new RunnerMatcher)->best($this->errand)->id);
        $this->assertNotSame($newcomer->id, (new RunnerMatcher)->best($this->errand)->id);
    }

    public function test_auto_assign_with_no_available_runner_changes_nothing(): void
    {
        $this->runner('Dhaka');

        $this->actingAs($this->client)
            ->post(route('errands.auto-assign', $this->errand))
            ->assertRedirect(route('errands.choose-runner', $this->errand))
            ->assertSessionHas('error');

        $errand = $this->errand->fresh();
        $this->assertNull($errand->runner_id);
        $this->assertSame(ErrandStatus::Posted, $errand->status);
        $this->assertNull($errand->otp_code);
    }

    public function test_a_client_cannot_assign_someone_elses_errand(): void
    {
        $runner = $this->runner();
        $stranger = User::factory()->client()->create();

        $this->actingAs($stranger)->get(route('errands.choose-runner', $this->errand))->assertForbidden();
        $this->actingAs($stranger)->post(route('errands.assign-runner', $this->errand), ['runner_id' => $runner->id])->assertForbidden();
        $this->actingAs($stranger)->post(route('errands.auto-assign', $this->errand))->assertForbidden();

        $this->assertNull($this->errand->fresh()->runner_id);
    }

    public function test_runner_and_admin_are_forbidden(): void
    {
        foreach ([User::factory()->runner('Sylhet')->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('errands.awaiting-runner'))->assertForbidden();
            $this->actingAs($user)->get(route('errands.choose-runner', $this->errand))->assertForbidden();
            $this->actingAs($user)->post(route('errands.auto-assign', $this->errand))->assertForbidden();
        }
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('errands.awaiting-runner'))->assertRedirect(route('login'));
    }
}
