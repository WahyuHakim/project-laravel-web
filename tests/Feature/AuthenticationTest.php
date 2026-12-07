<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_a_csrf_protected_post_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="_token"', false);

        $this->assertContains(
            'web',
            app('router')->getRoutes()->getByName('login.store')->gatherMiddleware()
        );
    }

    public function test_existing_user_can_log_in_and_session_id_is_regenerated_without_creating_an_account(): void
    {
        $user = User::query()->create([
            'nama' => 'Pelanggan JalanYuk',
            'email' => 'login@example.test',
            'password' => Hash::make('password-aman'),
        ]);
        $userCount = User::query()->count();

        $this->get('/login')->assertOk();
        $sessionId = session()->getId();

        $this->post('/login', [
            'email' => 'login@example.test',
            'password' => 'password-aman',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertDatabaseCount('users', $userCount);
        $this->get('/')
            ->assertSee('Pelanggan JalanYuk')
            ->assertSee('Profil Saya')
            ->assertDontSee('Sign In');
    }

    public function test_login_rejects_unknown_email_and_wrong_password_without_creating_accounts(): void
    {
        User::query()->create([
            'nama' => 'Pelanggan JalanYuk',
            'email' => 'known@example.test',
            'password' => Hash::make('password-aman'),
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'unknown@example.test',
                'password' => 'password-aman',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);

        $this->from('/login')
            ->post('/login', [
                'email' => 'bukan-email',
                'password' => 'password-aman',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);

        $this->from('/login')
            ->post('/login', [
                'email' => 'known@example.test',
                'password' => 'password-salah',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_authenticated_user_can_log_out_without_changing_users(): void
    {
        $user = User::query()->create([
            'nama' => 'Pelanggan JalanYuk',
            'email' => 'logout@example.test',
            'password' => Hash::make('password-aman'),
        ]);

        $this->actingAs($user);
        $this->post('/logout')
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Anda telah keluar dari akun.');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->get('/')
            ->assertSee('Sign In')
            ->assertSee('Daftar')
            ->assertDontSee('Logout');
    }
}
