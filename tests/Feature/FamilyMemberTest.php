<?php

namespace Tests\Feature;

use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F1: family member profiles.
 */
class FamilyMemberTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A valid form, used by the add and edit tests.
     *
     * @return array<string, string>
     */
    private function validForm(): array
    {
        return [
            'name' => 'Rokeya Khatun',
            'relation' => 'Grandmother',
            'phone' => '01812345678',
            'address' => 'House 12, Zindabazar',
            'district' => 'Sylhet',
            'care_notes' => 'Needs blood pressure tablets every month.',
        ];
    }

    public function test_client_sees_only_their_own_family_members(): void
    {
        $client = User::factory()->client()->create();
        FamilyMember::factory()->for($client, 'client')->create(['name' => 'My Mother']);
        FamilyMember::factory()->create(['name' => 'Someone Else']);

        $this->actingAs($client)
            ->get(route('family.index'))
            ->assertOk()
            ->assertSee('My Mother')
            ->assertDontSee('Someone Else');
    }

    public function test_runner_and_admin_cannot_open_the_family_pages(): void
    {
        $this->actingAs(User::factory()->runner()->create())
            ->get(route('family.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('family.index'))
            ->assertForbidden();
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('family.index'))->assertRedirect(route('login'));
    }

    public function test_client_can_add_a_family_member(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)
            ->post(route('family.store'), $this->validForm())
            ->assertRedirect(route('family.index'));

        $this->assertDatabaseHas('family_members', [
            'client_id' => $client->id,
            'name' => 'Rokeya Khatun',
            'district' => 'Sylhet',
        ]);
    }

    /**
     * SRS test case T1.
     */
    public function test_family_member_is_not_saved_without_a_district(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)
            ->from(route('family.create'))
            ->post(route('family.store'), [...$this->validForm(), 'district' => ''])
            ->assertRedirect(route('family.create'))
            ->assertSessionHasErrors('district');

        $this->assertDatabaseCount('family_members', 0);
    }

    public function test_district_must_be_one_of_the_64_districts(): void
    {
        $this->actingAs(User::factory()->client()->create())
            ->post(route('family.store'), [...$this->validForm(), 'district' => 'Chittagong'])
            ->assertSessionHasErrors('district');

        $this->assertDatabaseCount('family_members', 0);
    }

    public function test_phone_must_be_a_bangladeshi_mobile_number(): void
    {
        $this->actingAs(User::factory()->client()->create())
            ->post(route('family.store'), [...$this->validForm(), 'phone' => '12345'])
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('family_members', 0);
    }

    public function test_client_can_edit_their_family_member(): void
    {
        $client = User::factory()->client()->create();
        $familyMember = FamilyMember::factory()->for($client, 'client')->create();

        $this->actingAs($client)
            ->put(route('family.update', $familyMember), [...$this->validForm(), 'name' => 'New Name'])
            ->assertRedirect(route('family.index'));

        $this->assertSame('New Name', $familyMember->fresh()->name);
    }

    public function test_client_can_remove_their_family_member(): void
    {
        $client = User::factory()->client()->create();
        $familyMember = FamilyMember::factory()->for($client, 'client')->create();

        $this->actingAs($client)
            ->delete(route('family.destroy', $familyMember))
            ->assertRedirect(route('family.index'));

        $this->assertModelMissing($familyMember);
    }

    public function test_client_cannot_edit_or_remove_another_clients_family_member(): void
    {
        $otherClientsFamilyMember = FamilyMember::factory()->create(['name' => 'Not Yours']);
        $this->actingAs(User::factory()->client()->create());

        $this->get(route('family.edit', $otherClientsFamilyMember))->assertForbidden();

        $this->put(route('family.update', $otherClientsFamilyMember), $this->validForm())->assertForbidden();
        $this->assertSame('Not Yours', $otherClientsFamilyMember->fresh()->name);

        $this->delete(route('family.destroy', $otherClientsFamilyMember))->assertForbidden();
        $this->assertModelExists($otherClientsFamilyMember);
    }
}
