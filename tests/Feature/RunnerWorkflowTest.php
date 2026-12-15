<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Enums\PaymentStatus;
use App\Enums\TrustLevel;
use App\Models\ErrandCategory;
use App\Models\FamilyMember;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * SRS integration flow for F12, F13, F14 and F18.
 * F8 checkout and F9 review UI are not yet present in the baseline, so those
 * two inputs are represented by simulated payment/review database records.
 */
class RunnerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_accept_proof_otp_payment_and_review_workflow(): void
    {
        Storage::fake('public');
        config([
            'runner.require_held_payment_for_completion' => true,
            'trust.levels.silver.minimum_completed_errands' => 1,
            'trust.levels.silver.minimum_average_rating' => 4.0,
            'trust.levels.silver.maximum_upheld_disputes' => 0,
            'trust.levels.gold.minimum_completed_errands' => 5,
        ]);

        $client = User::factory()->client()->create();
        $family = FamilyMember::factory()->for($client, 'client')->create(['district' => 'Dhaka']);
        $category = ErrandCategory::factory()->create(['base_service_fee' => 500]);
        $runner = User::factory()->runner('Dhaka')->create();

        $this->actingAs($client)->post(route('errands.store'), [
            'errand_category_id' => $category->id,
            'family_member_id' => $family->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'description' => 'Deliver the requested groceries.',
        ])->assertRedirect(route('client.errands.index'));

        $errand = $client->postedErrands()->firstOrFail();
        $payment = Payment::factory()->for($errand)->create([
            'amount_bdt' => 500,
            'commission' => 50,
            'status' => PaymentStatus::Held,
        ]);

        $this->actingAs($runner)->get(route('runner.errands.index'))
            ->assertOk()->assertSee($errand->description);
        $this->post(route('runner.errands.accept', $errand))->assertSessionHas('success');
        $otp = $errand->fresh()->otp_code;
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);

        $this->actingAs($client)->get(route('client.errands.index'))
            ->assertOk()->assertSee($otp);

        $this->actingAs($runner)->patch(route('runner.errands.status', $errand), [
            'status' => ErrandStatus::OnTheWay->value,
        ])->assertSessionHas('success');
        $this->patch(route('runner.errands.status', $errand), [
            'status' => ErrandStatus::InProgress->value,
        ])->assertSessionHas('success');

        $this->post(route('runner.errands.proof', $errand), [
            'proof' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
            'note' => 'Delivered to the family.',
        ])->assertSessionHas('success');
        Storage::disk('public')->assertExists($errand->proofs()->firstOrFail()->file_path);

        $this->post(route('runner.errands.confirm', $errand), [
            'otp_code' => $otp,
        ])->assertSessionHas('success');

        $this->assertSame(ErrandStatus::Completed, $errand->fresh()->status);
        $this->assertNull($errand->fresh()->otp_code);
        $this->assertSame(PaymentStatus::Released, $payment->fresh()->status);
        $this->assertSame('450.00', $runner->fresh()->balance);

        Review::factory()->for($errand)->create(['rating' => 5]);
        $this->actingAs($runner->fresh())->get(route('runner.profile'))
            ->assertOk()->assertSee('Silver');
        $this->assertSame(TrustLevel::Silver, $runner->fresh()->trust_level);
    }
}
