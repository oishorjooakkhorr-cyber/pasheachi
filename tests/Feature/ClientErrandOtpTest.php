<?php

namespace Tests\Feature;

use App\Enums\ErrandStatus;
use App\Models\Errand;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientErrandOtpTest extends TestCase
{
    use RefreshDatabase;

    private function createClientErrand(
        User $client,
        string $otp
    ): Errand {
        $familyMember = FamilyMember::factory()->create([
            'client_id' => $client->id,
            'district' => 'Dhaka',
        ]);

        return Errand::factory()->create([
            'family_member_id' => $familyMember->id,
            'client_id' => $client->id,
            'runner_id' => User::factory()->runner('Dhaka'),
            'status' => ErrandStatus::Accepted,
            'otp_code' => $otp,
        ]);
    }

    public function test_client_can_see_own_errand_otp(): void
    {
        $client = User::factory()->client()->create();

        $errand = $this->createClientErrand($client, '482615');

        $response = $this->actingAs($client)
            ->get(route('client.errands.index'));

        $response->assertOk();
        $response->assertSee($errand->description);
        $response->assertSee('482615');
    }

    public function test_client_cannot_see_another_clients_errand_or_otp(): void
    {
        $client = User::factory()->client()->create();
        $anotherClient = User::factory()->client()->create();

        $ownErrand = $this->createClientErrand($client, '482615');

        $otherErrand = $this->createClientErrand(
            $anotherClient,
            '739251'
        );

        $response = $this->actingAs($client)
            ->get(route('client.errands.index'));

        $response->assertOk();

        $response->assertSee($ownErrand->description);
        $response->assertSee('482615');

        $response->assertDontSee($otherErrand->description);
        $response->assertDontSee('739251');
    }

    public function test_runner_cannot_access_client_errand_page(): void
    {
        $runner = User::factory()->runner('Dhaka')->create();

        $this->actingAs($runner)
            ->get(route('client.errands.index'))
            ->assertForbidden();
    }
}
