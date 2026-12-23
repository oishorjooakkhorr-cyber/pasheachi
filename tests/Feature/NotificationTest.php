<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F16 (SRS test T16): a status change notifies the client, the unread
 * count goes up, and goes down again when the notification is read.
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private User $runner;

    private Errand $errand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->client()->create();
        $this->runner = User::factory()->runner('Dhaka')->create();

        $mother = FamilyMember::factory()->for($this->client, 'client')->create(['district' => 'Dhaka']);

        $this->errand = Errand::factory()->for($mother)->create([
            'status' => ErrandStatus::Accepted,
            'runner_id' => $this->runner->id,
            'otp_code' => '123456',
        ]);
    }

    public function test_runner_status_change_notifies_the_client_and_unread_count_goes_up_then_down(): void
    {
        $this->assertSame(0, $this->client->notifications()->unread()->count());

        $this->actingAs($this->runner)
            ->patch(route('runner.errands.status', $this->errand), ['status' => ErrandStatus::OnTheWay->value])
            ->assertRedirect();

        $this->assertSame(1, $this->client->notifications()->unread()->count());

        $this->actingAs($this->client)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee("Your errand #{$this->errand->id} is now: On the Way.");

        $notification = $this->client->notifications()->firstOrFail();

        $this->actingAs($this->client)
            ->patch(route('notifications.read', $notification))
            ->assertRedirect();

        $this->assertSame(0, $this->client->notifications()->unread()->count());
    }

    public function test_every_status_step_creates_a_notification(): void
    {
        $this->errand->update(['status' => ErrandStatus::OnTheWay]);
        $this->errand->update(['status' => ErrandStatus::InProgress]);
        $this->errand->update(['status' => ErrandStatus::Completed]);

        $this->assertSame(3, $this->client->notifications()->where('type', 'errand_status')->count());
    }

    public function test_mark_all_as_read(): void
    {
        Notification::factory()->count(3)->create(['user_id' => $this->client->id]);

        $this->actingAs($this->client)
            ->patch(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $this->client->notifications()->unread()->count());
    }

    public function test_a_user_cannot_read_someone_elses_notification(): void
    {
        $notification = Notification::factory()->create(['user_id' => $this->client->id]);

        $this->actingAs($this->runner)
            ->patch(route('notifications.read', $notification))
            ->assertForbidden();

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_the_list_only_shows_the_users_own_notifications(): void
    {
        Notification::factory()->create(['user_id' => $this->client->id, 'message' => 'Mine only']);
        Notification::factory()->create(['user_id' => $this->runner->id, 'message' => 'Not yours']);

        $this->actingAs($this->client)
            ->get(route('notifications.index'))
            ->assertSee('Mine only')
            ->assertDontSee('Not yours');
    }
}
