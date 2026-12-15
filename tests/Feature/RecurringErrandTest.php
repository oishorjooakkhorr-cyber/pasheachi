<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Models\Errand;
use App\Models\ErrandCategory;
use App\Models\FamilyMember;
use App\Models\RecurringErrand;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F7: recurring (monthly) errands.
 */
class RecurringErrandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Every test runs on the same "today", so the dates are predictable.
        $this->travelTo('2026-12-15 08:00:00');
    }

    /**
     * A monthly rule for one of this client's family members.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function ruleFor(User $client, array $attributes = []): RecurringErrand
    {
        $familyMember = FamilyMember::factory()->for($client, 'client')->create();

        return RecurringErrand::factory()->create([
            'family_member_id' => $familyMember->id,
            ...$attributes,
        ]);
    }

    /**
     * A valid add / edit form for this family member and category.
     *
     * @return array<string, mixed>
     */
    private function validForm(FamilyMember $familyMember, ErrandCategory $category): array
    {
        return [
            'family_member_id' => $familyMember->id,
            'errand_category_id' => $category->id,
            'description' => 'Pick up the monthly insulin from Lazz Pharma.',
            'day_of_month' => 20,
            'scheduled_time' => '09:30',
            'estimated_item_cost' => '',
        ];
    }

    // ---------------------------------------------------------------
    // The pages
    // ---------------------------------------------------------------

    public function test_client_sees_only_their_own_monthly_errands(): void
    {
        $client = User::factory()->client()->create();
        $this->ruleFor($client, ['description' => 'My monthly insulin']);
        $this->ruleFor(User::factory()->client()->create(), ['description' => 'Groceries for another family']);

        $this->actingAs($client)
            ->get(route('recurring.index'))
            ->assertOk()
            ->assertSee('My monthly insulin')
            ->assertDontSee('Groceries for another family');
    }

    public function test_runner_and_admin_cannot_open_the_monthly_errand_pages(): void
    {
        $this->actingAs(User::factory()->runner()->create())
            ->get(route('recurring.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('recurring.index'))
            ->assertForbidden();
    }

    public function test_client_can_add_a_monthly_errand(): void
    {
        $client = User::factory()->client()->create();
        $familyMember = FamilyMember::factory()->for($client, 'client')->create();
        $category = ErrandCategory::factory()->create(['is_active' => true]);

        $this->actingAs($client)
            ->post(route('recurring.store'), $this->validForm($familyMember, $category))
            ->assertRedirect(route('recurring.index'));

        $rule = RecurringErrand::sole();
        $this->assertSame($client->id, $rule->client_id);
        $this->assertSame(20, $rule->day_of_month);
        $this->assertSame('2026-12-20', $rule->next_run_date->toDateString());
        $this->assertEquals(0, $rule->estimated_item_cost);
        $this->assertTrue($rule->is_active);
    }

    public function test_a_day_that_has_passed_this_month_starts_next_month(): void
    {
        $this->assertSame('2026-12-20', RecurringErrand::firstRunDate(20)->toDateString());
        $this->assertSame('2027-01-15', RecurringErrand::firstRunDate(15)->toDateString());
        $this->assertSame('2027-01-03', RecurringErrand::firstRunDate(3)->toDateString());
    }

    public function test_day_of_the_month_must_be_from_1_to_28(): void
    {
        $client = User::factory()->client()->create();
        $familyMember = FamilyMember::factory()->for($client, 'client')->create();
        $category = ErrandCategory::factory()->create(['is_active' => true]);

        foreach ([0, 29, 31] as $day) {
            $this->actingAs($client)
                ->post(route('recurring.store'), [...$this->validForm($familyMember, $category), 'day_of_month' => $day])
                ->assertSessionHasErrors('day_of_month');
        }

        $this->assertDatabaseCount('recurring_errands', 0);
    }

    public function test_time_and_description_are_checked(): void
    {
        $client = User::factory()->client()->create();
        $familyMember = FamilyMember::factory()->for($client, 'client')->create();
        $category = ErrandCategory::factory()->create(['is_active' => true]);

        $this->actingAs($client)
            ->post(route('recurring.store'), [
                ...$this->validForm($familyMember, $category),
                'scheduled_time' => '25:00',
                'description' => '',
                'estimated_item_cost' => '-5',
            ])
            ->assertSessionHasErrors(['scheduled_time', 'description', 'estimated_item_cost']);

        $this->assertDatabaseCount('recurring_errands', 0);
    }

    public function test_client_cannot_use_another_clients_family_member(): void
    {
        $client = User::factory()->client()->create();
        $someoneElsesMember = FamilyMember::factory()->create();
        $category = ErrandCategory::factory()->create(['is_active' => true]);

        $this->actingAs($client)
            ->post(route('recurring.store'), $this->validForm($someoneElsesMember, $category))
            ->assertSessionHasErrors('family_member_id');

        $this->assertDatabaseCount('recurring_errands', 0);
    }

    public function test_client_can_edit_their_monthly_errand(): void
    {
        $client = User::factory()->client()->create();
        $rule = $this->ruleFor($client, ['day_of_month' => 20, 'next_run_date' => '2026-12-20']);
        $form = [...$this->validForm($rule->familyMember, $rule->category), 'day_of_month' => 20];

        // Only the description changes: the next date stays.
        $this->actingAs($client)
            ->put(route('recurring.update', $rule), [...$form, 'description' => 'Buy rice and oil.'])
            ->assertRedirect(route('recurring.index'));

        $this->assertSame('Buy rice and oil.', $rule->refresh()->description);
        $this->assertSame('2026-12-20', $rule->next_run_date->toDateString());

        // A new day moves the next date.
        $this->actingAs($client)
            ->put(route('recurring.update', $rule), [...$form, 'day_of_month' => 5]);

        $this->assertSame('2027-01-05', $rule->refresh()->next_run_date->toDateString());
    }

    public function test_client_can_pause_and_resume_their_monthly_errand(): void
    {
        $client = User::factory()->client()->create();
        $rule = $this->ruleFor($client, ['day_of_month' => 5, 'next_run_date' => '2026-10-05']);

        $this->actingAs($client)
            ->patch(route('recurring.toggle', $rule))
            ->assertRedirect(route('recurring.index'));

        $this->assertFalse($rule->refresh()->is_active);

        $this->actingAs($client)->patch(route('recurring.toggle', $rule));

        // Resuming starts again from today, so missed months are not made.
        $this->assertTrue($rule->refresh()->is_active);
        $this->assertSame('2027-01-05', $rule->next_run_date->toDateString());
    }

    public function test_client_cannot_edit_or_pause_another_clients_monthly_errand(): void
    {
        $rule = $this->ruleFor(User::factory()->client()->create());
        $intruder = User::factory()->client()->create();

        $this->actingAs($intruder)
            ->get(route('recurring.edit', $rule))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->patch(route('recurring.toggle', $rule))
            ->assertForbidden();

        $this->assertTrue($rule->refresh()->is_active);
    }

    // ---------------------------------------------------------------
    // The daily command
    // ---------------------------------------------------------------

    /**
     * SRS test case T7: running the job twice on the same day creates
     * exactly one errand per active rule.
     */
    public function test_running_the_job_twice_on_the_same_day_creates_no_duplicates(): void
    {
        $client = User::factory()->client()->create();
        $first = $this->ruleFor($client, ['day_of_month' => 15, 'next_run_date' => '2026-12-15']);
        $second = $this->ruleFor($client, ['day_of_month' => 15, 'next_run_date' => '2026-12-15']);

        $this->artisan('errands:create-recurring')
            ->expectsOutput('Created 2 monthly errand(s).')
            ->assertSuccessful();

        $this->artisan('errands:create-recurring')
            ->expectsOutput('Created 0 monthly errand(s).')
            ->assertSuccessful();

        $this->assertSame(1, Errand::where('recurring_errand_id', $first->id)->count());
        $this->assertSame(1, Errand::where('recurring_errand_id', $second->id)->count());
        $this->assertSame('2027-01-15', $first->refresh()->next_run_date->toDateString());
    }

    public function test_the_job_copies_the_rule_into_a_posted_errand(): void
    {
        $client = User::factory()->client()->create();
        $rule = $this->ruleFor($client, [
            'description' => 'Pick up the monthly insulin.',
            'day_of_month' => 15,
            'scheduled_time' => '09:30',
            'estimated_item_cost' => 700,
            'next_run_date' => '2026-12-15',
        ]);

        $this->artisan('errands:create-recurring')->assertSuccessful();

        $errand = Errand::sole();
        $this->assertSame($client->id, $errand->client_id);
        $this->assertSame($rule->family_member_id, $errand->family_member_id);
        $this->assertSame($rule->errand_category_id, $errand->errand_category_id);
        $this->assertSame($rule->id, $errand->recurring_errand_id);
        $this->assertSame('Pick up the monthly insulin.', $errand->description);
        $this->assertSame('2026-12-15 09:30', $errand->scheduled_at->format('Y-m-d H:i'));
        $this->assertSame(ErrandStatus::Posted, $errand->status);
        $this->assertEquals($rule->category->base_service_fee, $errand->service_fee);
        $this->assertEquals(700, $errand->item_cost);
    }

    public function test_the_job_skips_paused_rules_and_rules_not_due_yet(): void
    {
        $client = User::factory()->client()->create();
        $paused = $this->ruleFor($client, ['next_run_date' => '2026-12-15', 'is_active' => false]);
        $later = $this->ruleFor($client, ['day_of_month' => 20, 'next_run_date' => '2026-12-20']);

        $this->artisan('errands:create-recurring')
            ->expectsOutput('Created 0 monthly errand(s).');

        $this->assertDatabaseCount('errands', 0);
        $this->assertSame('2026-12-15', $paused->refresh()->next_run_date->toDateString());
        $this->assertSame('2026-12-20', $later->refresh()->next_run_date->toDateString());
    }

    public function test_an_overdue_rule_creates_only_one_errand(): void
    {
        // For example, the server was off for two months.
        $rule = $this->ruleFor(User::factory()->client()->create(), [
            'day_of_month' => 2,
            'next_run_date' => '2026-10-02',
        ]);

        $this->artisan('errands:create-recurring');

        $this->assertSame(1, Errand::where('recurring_errand_id', $rule->id)->count());
        $this->assertSame('2027-01-02', $rule->refresh()->next_run_date->toDateString());
    }

    public function test_the_job_is_scheduled_to_run_every_day(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command ?? '', 'errands:create-recurring'));

        $this->assertNotNull($event);
        $this->assertSame('0 0 * * *', $event->expression);
    }
}
