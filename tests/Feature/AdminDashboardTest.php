<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Enums\PaymentStatus;
use App\Models\Dispute;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F20 (SRS test T20): the dashboard's commission is the sum of the
 * commission on RELEASED payments only.
 */
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_commission_earned_counts_only_released_payments(): void
    {
        $admin = User::factory()->admin()->create();

        Payment::factory()->create(['commission' => 100, 'status' => PaymentStatus::Released]);
        Payment::factory()->create(['commission' => 50, 'status' => PaymentStatus::Released]);
        Payment::factory()->create(['commission' => 30, 'status' => PaymentStatus::Held]);
        Payment::factory()->create(['commission' => 20, 'status' => PaymentStatus::Refunded]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('commissionEarned', 150.0)
            ->assertViewHas('commissionPending', 30.0);
    }

    public function test_errands_are_counted_by_status_and_districts_by_errands(): void
    {
        $admin = User::factory()->admin()->create();
        $dhaka = FamilyMember::factory()->create(['district' => 'Dhaka']);
        $sylhet = FamilyMember::factory()->create(['district' => 'Sylhet']);

        Errand::factory()->count(2)->for($dhaka)->create();
        Errand::factory()->for($sylhet)->create(['status' => ErrandStatus::Accepted]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $response->assertViewHas('totalErrands', 3);
        $this->assertSame(2, $response->viewData('errandsByStatus')['posted']['total']);
        $this->assertSame(1, $response->viewData('errandsByStatus')['accepted']['total']);
        $this->assertSame(0, $response->viewData('errandsByStatus')['completed']['total']);
        $this->assertCount(2, $response->viewData('districts'));
    }

    public function test_dispute_statistics_are_shown(): void
    {
        $admin = User::factory()->admin()->create();

        Dispute::factory()->count(2)->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $response->assertViewHas('totalDisputes', 2);
        $this->assertSame(2, $response->viewData('disputes')['open']['total']);
    }

    public function test_the_dashboard_link_sends_an_admin_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_clients_and_runners_cannot_open_the_admin_dashboard(): void
    {
        $this->actingAs(User::factory()->client()->create())
            ->get(route('admin.dashboard'))->assertForbidden();

        $this->actingAs(User::factory()->runner('Dhaka')->create())
            ->get(route('admin.dashboard'))->assertForbidden();
    }
}
