<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'oldpass123']);
    }

    public function test_page_requires_sign_in_and_shows_form(): void
    {
        $this->get('/admin/account')->assertRedirect('/login');
        $this->actingAs($this->user)->get('/admin/account')->assertOk()->assertSee('Change password')->assertSee('My account');
    }

    public function test_admin_changes_password_and_can_sign_in_with_it(): void
    {
        $this->actingAs($this->user)->put('/admin/account/password', [
            'current_password' => 'oldpass123', 'password' => 'newpass456', 'password_confirmation' => 'newpass456',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertTrue(Hash::check('newpass456', $this->user->fresh()->password));

        $this->post('/logout');
        $this->post('/login', ['login' => 'a@example.com', 'password' => 'oldpass123'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'a@example.com', 'password' => 'newpass456'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_current_password_weak_or_mismatched_new_password_are_refused(): void
    {
        $this->actingAs($this->user);
        $put = fn (array $d) => $this->put('/admin/account/password', $d);

        $put(['current_password' => 'nope', 'password' => 'newpass456', 'password_confirmation' => 'newpass456'])->assertSessionHasErrors('current_password');
        $put(['current_password' => 'oldpass123', 'password' => 'short1', 'password_confirmation' => 'short1'])->assertSessionHasErrors('password');
        $put(['current_password' => 'oldpass123', 'password' => 'lettersonly', 'password_confirmation' => 'lettersonly'])->assertSessionHasErrors('password');
        $put(['current_password' => 'oldpass123', 'password' => 'newpass456', 'password_confirmation' => 'other456'])->assertSessionHasErrors('password');
        $put(['current_password' => 'oldpass123', 'password' => 'oldpass123', 'password_confirmation' => 'oldpass123'])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('oldpass123', $this->user->fresh()->password));
    }
}
