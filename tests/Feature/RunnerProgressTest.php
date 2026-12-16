<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Enums\PaymentStatus;
use App\Enums\TrustLevel;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\Payment;
use App\Models\Proof;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RunnerProgressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['runner.require_held_payment_for_completion' => false]);
    }

    private function createAssignedErrand(
        User $runner,
        ErrandStatus $status = ErrandStatus::Accepted
    ): Errand {
        $familyMember = FamilyMember::factory()->create([
            'district' => $runner->district,
        ]);

        return Errand::factory()->create([
            'family_member_id' => $familyMember->id,
            'runner_id' => $runner->id,
            'status' => $status,
        ]);
    }

    public function test_approved_runner_can_view_own_active_errands(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $ownErrand = $this->createAssignedErrand($runner);

        $otherRunner = User::factory()->runner('Dhaka')->create();
        $otherErrand = $this->createAssignedErrand($otherRunner);

        $response = $this->actingAs($runner)
            ->get(route('runner.errands.mine'));

        $response->assertOk();
        $response->assertSee($ownErrand->description);
        $response->assertDontSee($otherErrand->description);
    }

    public function test_runner_can_update_status_in_correct_order(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createAssignedErrand($runner);

        $this->actingAs($runner)
            ->patch(route('runner.errands.status', $errand), [
                'status' => ErrandStatus::OnTheWay->value,
            ]);

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'status' => ErrandStatus::OnTheWay->value,
        ]);

        $this->patch(route('runner.errands.status', $errand), [
            'status' => ErrandStatus::InProgress->value,
        ]);

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'status' => ErrandStatus::InProgress->value,
        ]);
    }

    public function test_runner_cannot_skip_a_status_transition(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createAssignedErrand($runner);

        $response = $this->actingAs($runner)
            ->patch(route('runner.errands.status', $errand), [
                'status' => ErrandStatus::InProgress->value,
            ]);

        $response->assertSessionHas('error');

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'status' => ErrandStatus::Accepted->value,
        ]);
    }

    public function test_runner_cannot_mark_errand_completed_without_otp(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createAssignedErrand(
            $runner,
            ErrandStatus::InProgress
        );

        $response = $this->actingAs($runner)
            ->patch(route('runner.errands.status', $errand), [
                'status' => ErrandStatus::Completed->value,
            ]);

        $response->assertSessionHasErrors('status');

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'status' => ErrandStatus::InProgress->value,
        ]);
    }

    public function test_runner_can_upload_proof_with_note(): void
    {
        Storage::fake('public');

        $runner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createAssignedErrand($runner);

        $response = $this->actingAs($runner)
            ->post(route('runner.errands.proof', $errand), [
                'proof' => UploadedFile::fake()->create(
                    'receipt.jpg',
                    100,
                    'image/jpeg'
                ),
                'note' => 'Receipt for purchased items.',
            ]);

        $response->assertSessionHasNoErrors();

        $proof = Proof::query()
            ->where('errand_id', $errand->id)
            ->firstOrFail();

        $this->assertSame('photo', $proof->type);
        $this->assertSame('Receipt for purchased items.', $proof->note);

        Storage::disk('public')->assertExists($proof->file_path);
    }

    public function test_runner_cannot_upload_proof_for_another_runners_errand(): void
    {
        Storage::fake('public');

        $runner = User::factory()->runner('Dhaka')->create();

        $otherRunner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createAssignedErrand($otherRunner);

        $this->actingAs($runner)
            ->post(route('runner.errands.proof', $errand), [
                'proof' => UploadedFile::fake()->create(
                    'receipt.jpg',
                    100,
                    'image/jpeg'
                ),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('proofs', 0);
    }

    public function test_proof_larger_than_five_mb_is_rejected(): void
    {
        Storage::fake('public');

        $runner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createAssignedErrand($runner);

        $response = $this->actingAs($runner)
            ->post(route('runner.errands.proof', $errand), [
                'proof' => UploadedFile::fake()->create(
                    'large-receipt.jpg',
                    5121,
                    'image/jpeg'
                ),
            ]);

        $response->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('proofs', 0);
    }

    public function test_runner_can_complete_in_progress_errand_with_correct_otp(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createAssignedErrand(
            $runner,
            ErrandStatus::InProgress
        );

        $errand->update(['otp_code' => '482615']);
        Proof::factory()->for($errand)->create();

        $response = $this->actingAs($runner)
            ->post(route('runner.errands.confirm', $errand), [
                'otp_code' => '482615',
            ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'status' => ErrandStatus::Completed->value,
            'otp_code' => null,
        ]);

        $this->assertNotNull($errand->fresh()->completed_at);
    }

    public function test_wrong_otp_does_not_complete_errand(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createAssignedErrand(
            $runner,
            ErrandStatus::InProgress
        );

        $errand->update(['otp_code' => '482615']);
        Proof::factory()->for($errand)->create();

        $response = $this->actingAs($runner)
            ->post(route('runner.errands.confirm', $errand), [
                'otp_code' => '111111',
            ]);

        $response->assertSessionHas('error');

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'status' => ErrandStatus::InProgress->value,
            'otp_code' => '482615',
        ]);
    }

    public function test_another_runner_cannot_confirm_errand(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();
        $otherRunner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createAssignedErrand(
            $otherRunner,
            ErrandStatus::InProgress
        );

        $errand->update(['otp_code' => '482615']);
        Proof::factory()->for($errand)->create();

        $this->actingAs($runner)
            ->post(route('runner.errands.confirm', $errand), [
                'otp_code' => '482615',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'status' => ErrandStatus::InProgress->value,
            'otp_code' => '482615',
        ]);
    }

    public function test_otp_cannot_be_reused_after_completion(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $errand = $this->createAssignedErrand(
            $runner,
            ErrandStatus::InProgress
        );

        $errand->update(['otp_code' => '482615']);
        Proof::factory()->for($errand)->create();

        $this->actingAs($runner)
            ->post(route('runner.errands.confirm', $errand), [
                'otp_code' => '482615',
            ])
            ->assertSessionHas('success');

        $this->post(route('runner.errands.confirm', $errand), [
            'otp_code' => '482615',
        ])->assertSessionHas('error');

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'status' => ErrandStatus::Completed->value,
            'otp_code' => null,
        ]);
    }

    public function test_successful_otp_completion_recalculates_runner_trust_level(): void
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

        $previousErrand = $this->createAssignedErrand(
            $runner,
            ErrandStatus::Completed
        );

        $previousErrand->update([
            'completed_at' => now(),
        ]);

        Review::factory()->create([
            'errand_id' => $previousErrand->id,
            'rating' => 5,
        ]);

        $errand = $this->createAssignedErrand(
            $runner,
            ErrandStatus::InProgress
        );

        $errand->update(['otp_code' => '482615']);
        Proof::factory()->for($errand)->create();

        $response = $this->actingAs($runner)
            ->post(route('runner.errands.confirm', $errand), [
                'otp_code' => '482615',
            ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('errands', [
            'id' => $errand->id,
            'status' => ErrandStatus::Completed->value,
            'otp_code' => null,
        ]);

        $this->assertSame(
            TrustLevel::Silver,
            $runner->fresh()->trust_level
        );
    }

    public function test_proof_is_required_before_otp_completion(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();
        $errand = $this->createAssignedErrand($runner, ErrandStatus::InProgress);
        $errand->update(['otp_code' => '482615']);

        $this->actingAs($runner)->post(route('runner.errands.confirm', $errand), [
            'otp_code' => '482615',
        ])->assertSessionHas('error', 'Upload at least one photo or receipt before verifying the OTP.');

        $this->assertSame(ErrandStatus::InProgress, $errand->fresh()->status);
        $this->assertSame('482615', $errand->fresh()->otp_code);
    }

    public function test_correct_otp_releases_held_payment_and_credits_runner_once(): void
    {
        $runner = User::factory()->runner('Dhaka')->create(['balance' => 100]);
        $errand = $this->createAssignedErrand($runner, ErrandStatus::InProgress);
        $errand->update(['otp_code' => '482615']);
        Proof::factory()->for($errand)->create();
        $payment = Payment::factory()->for($errand)->create([
            'amount_bdt' => '1200.50',
            'commission' => '120.50',
            'status' => PaymentStatus::Held,
        ]);

        $this->actingAs($runner)->post(route('runner.errands.confirm', $errand), [
            'otp_code' => '111111',
        ])->assertSessionHas('error');

        $this->assertSame(PaymentStatus::Held, $payment->fresh()->status);
        $this->assertSame('100.00', $runner->fresh()->balance);

        $this->post(route('runner.errands.confirm', $errand), [
            'otp_code' => '482615',
        ])->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Released, $payment->fresh()->status);
        $this->assertSame('1180.00', $runner->fresh()->balance);
        $this->assertSame(ErrandStatus::Completed, $errand->fresh()->status);

        $this->post(route('runner.errands.confirm', $errand), [
            'otp_code' => '482615',
        ])->assertSessionHas('error');

        $this->assertSame('1180.00', $runner->fresh()->balance);
    }

    public function test_invalid_commission_rolls_back_otp_completion_and_payment(): void
    {
        $runner = User::factory()->runner('Dhaka')->create(['balance' => 100]);
        $errand = $this->createAssignedErrand($runner, ErrandStatus::InProgress);
        $errand->update(['otp_code' => '482615']);
        Proof::factory()->for($errand)->create();
        $payment = Payment::factory()->for($errand)->create([
            'amount_bdt' => 100,
            'commission' => 110,
            'status' => PaymentStatus::Held,
        ]);

        $this->actingAs($runner)->post(route('runner.errands.confirm', $errand), [
            'otp_code' => '482615',
        ])->assertSessionHasErrors('otp_code');

        $this->assertSame(ErrandStatus::InProgress, $errand->fresh()->status);
        $this->assertSame('482615', $errand->fresh()->otp_code);
        $this->assertSame(PaymentStatus::Held, $payment->fresh()->status);
        $this->assertSame('100.00', $runner->fresh()->balance);
    }

    public function test_otp_is_throttled_after_five_wrong_attempts(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();
        $errand = $this->createAssignedErrand($runner, ErrandStatus::InProgress);
        $errand->update(['otp_code' => '482615']);
        Proof::factory()->for($errand)->create();

        $this->actingAs($runner);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('runner.errands.confirm', $errand), [
                'otp_code' => '111111',
            ])->assertSessionHas('error', 'Invalid OTP. Ask the family member to confirm the code.');
        }

        $this->post(route('runner.errands.confirm', $errand), [
            'otp_code' => '482615',
        ])->assertSessionHas('error', 'Too many incorrect OTP attempts. Please try again in a minute.');

        $this->assertSame(ErrandStatus::InProgress, $errand->fresh()->status);

        $this->travel(61)->seconds();

        $this->post(route('runner.errands.confirm', $errand), [
            'otp_code' => '482615',
        ])->assertSessionHas('success');
    }

    public function test_proof_cannot_be_uploaded_after_completion(): void
    {
        Storage::fake('public');
        $runner = User::factory()->runner('Dhaka')->create();
        $errand = $this->createAssignedErrand($runner, ErrandStatus::Completed);

        $this->actingAs($runner)->post(route('runner.errands.proof', $errand), [
            'proof' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ])->assertForbidden();

        $this->assertDatabaseCount('proofs', 0);
    }

    public function test_strict_payment_mode_refuses_completion_without_held_payment(): void
    {
        config(['runner.require_held_payment_for_completion' => true]);
        $runner = User::factory()->runner('Dhaka')->create();
        $errand = $this->createAssignedErrand($runner, ErrandStatus::InProgress);
        $errand->update(['otp_code' => '482615']);
        Proof::factory()->for($errand)->create();

        $this->actingAs($runner)->post(route('runner.errands.confirm', $errand), [
            'otp_code' => '482615',
        ])->assertSessionHasErrors('otp_code');

        $this->assertSame(ErrandStatus::InProgress, $errand->fresh()->status);
        $this->assertSame('482615', $errand->fresh()->otp_code);
        $this->assertSame('0.00', $runner->fresh()->balance);
    }
}
