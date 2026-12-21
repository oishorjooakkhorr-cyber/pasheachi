<?php

namespace Tests\Feature;

use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\Review;
use App\Models\User;
use App\Services\RunnerTrustLevelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F9: rate and review the runner after an errand is completed.
 */
class ReviewTest extends TestCase
{
    use RefreshDatabase;

    /**
     * An errand for one of this client's family members. Completed by default.
     */
    private function errandFor(User $client, string $state = 'completed'): Errand
    {
        $familyMember = FamilyMember::factory()->for($client, 'client')->create();

        $factory = Errand::factory();

        if ($state === 'completed') {
            $factory = $factory->completed();
        } elseif ($state === 'accepted') {
            $factory = $factory->accepted();
        }

        return $factory->create(['family_member_id' => $familyMember->id]);
    }

    // ---------------------------------------------------------------
    // The button on My errands
    // ---------------------------------------------------------------

    public function test_rate_runner_button_shows_only_on_completed_errands(): void
    {
        $client = User::factory()->client()->create();
        $completed = $this->errandFor($client);
        $posted = $this->errandFor($client, 'posted');

        $this->actingAs($client)
            ->get(route('client.errands.index'))
            ->assertOk()
            ->assertSee(route('reviews.create', $completed))
            ->assertDontSee(route('reviews.create', $posted));
    }

    public function test_after_rating_my_errands_shows_the_rating_instead_of_the_button(): void
    {
        $client = User::factory()->client()->create();
        $errand = $this->errandFor($client);
        $errand->review()->create(['rating' => 4]);

        $this->actingAs($client)
            ->get(route('client.errands.index'))
            ->assertOk()
            ->assertSee('You rated 4 / 5')
            ->assertDontSee(route('reviews.create', $errand));
    }

    // ---------------------------------------------------------------
    // Rating a completed errand
    // ---------------------------------------------------------------

    public function test_client_can_open_the_rating_page_for_their_completed_errand(): void
    {
        $client = User::factory()->client()->create();
        $errand = $this->errandFor($client);

        $this->actingAs($client)
            ->get(route('reviews.create', $errand))
            ->assertOk()
            ->assertSee('Rate your runner')
            ->assertSee($errand->runner->name);
    }

    public function test_client_can_rate_the_runner_with_a_comment(): void
    {
        $client = User::factory()->client()->create();
        $errand = $this->errandFor($client);

        $this->actingAs($client)
            ->post(route('reviews.store', $errand), [
                'rating' => 5,
                'comment' => 'Bought the right medicine and was very kind.',
            ])
            ->assertRedirect(route('client.errands.index'))
            ->assertSessionHas('status', 'Thank you! Your rating was saved.');

        $this->assertDatabaseHas('reviews', [
            'errand_id' => $errand->id,
            'rating' => 5,
            'comment' => 'Bought the right medicine and was very kind.',
        ]);
    }

    public function test_comment_is_optional(): void
    {
        $client = User::factory()->client()->create();
        $errand = $this->errandFor($client);

        $this->actingAs($client)
            ->post(route('reviews.store', $errand), ['rating' => 3, 'comment' => ''])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('client.errands.index'));

        $this->assertDatabaseHas('reviews', ['errand_id' => $errand->id, 'rating' => 3, 'comment' => null]);
    }

    // ---------------------------------------------------------------
    // T9: only a rating from 1 to 5, and only one review per errand
    // ---------------------------------------------------------------

    public function test_t9_rating_of_0_or_6_is_rejected(): void
    {
        $client = User::factory()->client()->create();
        $errand = $this->errandFor($client);

        foreach ([0, 6, 4.5, '', 'abc'] as $badRating) {
            $this->actingAs($client)
                ->post(route('reviews.store', $errand), ['rating' => $badRating])
                ->assertSessionHasErrors(['rating' => 'Choose a rating from 1 to 5 stars.']);
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_t9_ratings_1_and_5_are_accepted(): void
    {
        $client = User::factory()->client()->create();

        foreach ([1, 5] as $goodRating) {
            $errand = $this->errandFor($client);

            $this->actingAs($client)
                ->post(route('reviews.store', $errand), ['rating' => $goodRating])
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('reviews', ['errand_id' => $errand->id, 'rating' => $goodRating]);
        }
    }

    public function test_t9_second_review_for_the_same_errand_is_rejected(): void
    {
        $client = User::factory()->client()->create();
        $errand = $this->errandFor($client);

        $this->actingAs($client)
            ->post(route('reviews.store', $errand), ['rating' => 4])
            ->assertRedirect(route('client.errands.index'));

        $this->actingAs($client)
            ->post(route('reviews.store', $errand), ['rating' => 1])
            ->assertForbidden();

        $this->actingAs($client)
            ->get(route('reviews.create', $errand))
            ->assertForbidden();

        // Still exactly one review, and it kept the first rating.
        $this->assertSame(1, Review::where('errand_id', $errand->id)->count());
        $this->assertSame(4, $errand->review()->first()->rating);
    }

    // ---------------------------------------------------------------
    // Who may rate which errand
    // ---------------------------------------------------------------

    public function test_client_cannot_rate_another_clients_errand(): void
    {
        $client = User::factory()->client()->create();
        $otherErrand = $this->errandFor(User::factory()->client()->create());

        $this->actingAs($client)
            ->get(route('reviews.create', $otherErrand))
            ->assertForbidden();

        $this->actingAs($client)
            ->post(route('reviews.store', $otherErrand), ['rating' => 1])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_errand_that_is_not_completed_cannot_be_rated(): void
    {
        $client = User::factory()->client()->create();

        foreach (['posted', 'accepted'] as $state) {
            $errand = $this->errandFor($client, $state);

            $this->actingAs($client)
                ->get(route('reviews.create', $errand))
                ->assertForbidden();

            $this->actingAs($client)
                ->post(route('reviews.store', $errand), ['rating' => 5])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_runner_and_admin_cannot_open_the_rating_page(): void
    {
        $errand = $this->errandFor(User::factory()->client()->create());

        $this->actingAs($errand->runner)
            ->get(route('reviews.create', $errand))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('reviews.create', $errand))
            ->assertForbidden();
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $errand = $this->errandFor(User::factory()->client()->create());

        $this->get(route('reviews.create', $errand))
            ->assertRedirect(route('login'));
    }

    // ---------------------------------------------------------------
    // The runner's average rating
    // ---------------------------------------------------------------

    public function test_runner_average_rating_updates_after_reviews(): void
    {
        $client = User::factory()->client()->create();
        $runner = User::factory()->runner()->create();
        $first = $this->errandFor($client);
        $second = $this->errandFor($client);
        $first->update(['runner_id' => $runner->id]);
        $second->update(['runner_id' => $runner->id]);

        $this->actingAs($client)->post(route('reviews.store', $first), ['rating' => 5]);
        $this->actingAs($client)->post(route('reviews.store', $second), ['rating' => 2]);

        $statistics = app(RunnerTrustLevelService::class)->statistics($runner);

        $this->assertSame(3.5, $statistics['averageRating']);
    }
}
