<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_add_a_user_with_a_type_and_password(): void
    {
        $guestType = UserType::query()->where('name', UserType::GUEST)->first();

        $this->actingAs(User::factory()->create())
            ->post('/admin/users', [
                'name' => 'Ray Rosales',
                'email' => 'ray@example.com',
                'user_type_id' => $guestType->id,
                'password' => 'band-door-88',
                'password_confirmation' => 'band-door-88',
            ])
            ->assertRedirect('/admin/users');

        $user = User::query()->where('email', 'ray@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame($guestType->id, $user->user_type_id);
        $this->assertTrue(Hash::check('band-door-88', $user->password));

        $this->get('/admin/users')
            ->assertOk()
            ->assertSee('Ray Rosales')
            ->assertSee('Guest');

        $this->post('/admin/logout');
        $this->post('/admin/login', [
            'email' => 'ray@example.com',
            'password' => 'band-door-88',
        ])->assertRedirect('/admin/songs');
        $this->assertAuthenticated();
    }

    public function test_an_admin_can_edit_and_delete_a_user(): void
    {
        $guestType = UserType::query()->where('name', UserType::GUEST)->first();
        $admin = User::factory()->create();
        $member = User::factory()->create([
            'name' => 'Tommy',
            'email' => 'tommy@example.com',
            'user_type_id' => $guestType->id,
        ]);

        $this->actingAs($admin)
            ->put('/admin/users/'.$member->id, [
                'name' => 'Tommy The Cat',
                'email' => 'tommy@example.com',
                'user_type_id' => $guestType->id,
                'password' => 'new-band-88',
                'password_confirmation' => 'new-band-88',
            ])
            ->assertRedirect('/admin/users');

        $member->refresh();
        $this->assertSame('Tommy The Cat', $member->name);
        $this->assertTrue(Hash::check('new-band-88', $member->password));

        $this->delete('/admin/users/'.$member->id)->assertRedirect('/admin/users');
        $this->assertModelMissing($member);

        $this->delete('/admin/users/'.$admin->id)->assertRedirect('/admin/users');
        $this->assertModelExists($admin);
    }

    public function test_a_new_admin_can_sign_in(): void
    {
        $adminType = UserType::query()->where('name', UserType::ADMIN)->first();

        $this->actingAs(User::factory()->create())
            ->post('/admin/users', [
                'name' => 'Stage Manager',
                'email' => 'stage@example.com',
                'user_type_id' => $adminType->id,
                'password' => 'band-door-88',
                'password_confirmation' => 'band-door-88',
            ])
            ->assertRedirect('/admin/users');

        $this->post('/admin/logout');
        $this->post('/admin/login', [
            'email' => 'stage@example.com',
            'password' => 'band-door-88',
        ])->assertRedirect('/admin/songs');
        $this->assertAuthenticated();
    }

    public function test_a_duplicate_email_is_rejected(): void
    {
        $adminType = UserType::query()->where('name', UserType::ADMIN)->first();

        $this->actingAs(User::factory()->create())
            ->from('/admin/users')
            ->post('/admin/users', [
                'name' => 'Copy',
                'email' => 'coreysmaller@gmail.com',
                'user_type_id' => $adminType->id,
                'password' => 'band-door-88',
                'password_confirmation' => 'band-door-88',
            ])
            ->assertRedirect('/admin/users')
            ->assertSessionHasErrors('email');

        $this->assertSame(1, User::query()->where('email', 'coreysmaller@gmail.com')->count());
    }

    public function test_too_many_login_attempts_return_to_the_form(): void
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->from('/admin/login')->post('/admin/login', [
                'email' => 'guest@example.com',
                'password' => 'wrong-password',
            ])->assertRedirect('/admin/login');
        }

        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'guest@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');
    }

    public function test_a_guest_cannot_add_users(): void
    {
        $guest = User::factory()->create(['user_type_id' => 2]);

        $this->actingAs($guest)
            ->post('/admin/users', [
                'name' => 'Nobody',
                'email' => 'nobody@example.com',
                'user_type_id' => 1,
                'password' => 'band-door-88',
                'password_confirmation' => 'band-door-88',
            ])
            ->assertRedirect('/admin/songs');

        $this->assertDatabaseMissing('users', ['email' => 'nobody@example.com']);
    }
}
