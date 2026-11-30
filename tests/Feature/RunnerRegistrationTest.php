<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RunnerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function validData(array $override = []): array
    {
        return array_merge([
            'name' => 'Rahim Uddin',
            'email' => 'rahim@example.com',
            'phone' => '01712345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'district' => array_values(config('districts'))[0],
            'nid_document' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
            'police_clearance' => UploadedFile::fake()->create('police.pdf', 100, 'application/pdf'),
            'profile_photo' => UploadedFile::fake()->image('photo.jpg'),
        ], $override);
    }

    public function test_registration_page_is_shown(): void
    {
        $this->get('/runner/register')->assertOk();
    }

    public function test_runner_can_register_and_stays_pending(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->post('/runner/register', $this->validData());

        $response->assertRedirect(route('runner.pending'));
        $this->assertAuthenticated();

        $user = User::where('email', 'rahim@example.com')->first();
        $this->assertSame(UserRole::Runner, $user->role);
        $this->assertSame(VerificationStatus::Pending, $user->verification_status);

        Storage::disk('local')->assertExists($user->nid_document);
        Storage::disk('local')->assertExists($user->police_clearance);
        Storage::disk('public')->assertExists($user->profile_photo);
    }

    public function test_executable_file_as_nid_is_rejected(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->post('/runner/register', $this->validData([
            'nid_document' => UploadedFile::fake()->create('virus.exe', 100),
        ]));

        $response->assertSessionHasErrors('nid_document');
        $this->assertDatabaseMissing('users', ['email' => 'rahim@example.com']);
    }

    public function test_nid_larger_than_5mb_is_rejected(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->post('/runner/register', $this->validData([
            'nid_document' => UploadedFile::fake()->create('nid.pdf', 6000, 'application/pdf'),
        ]));

        $response->assertSessionHasErrors('nid_document');
        $this->assertDatabaseMissing('users', ['email' => 'rahim@example.com']);
    }

    public function test_pending_page_is_shown_to_a_runner(): void
    {
        $runner = User::factory()->runner('Dhaka')->pendingVerification()->create();

        $this->actingAs($runner)->get('/runner/pending')->assertOk();
    }
}