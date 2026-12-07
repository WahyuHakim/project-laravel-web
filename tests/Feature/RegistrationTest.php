<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_posts_to_the_registration_route(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('action="'.route('register.store').'"', false)
            ->assertSee('name="nama"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('name="terms"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_customer_can_register_with_hashed_password_and_server_assigned_role(): void
    {
        $this->post('/register', [
            'nama' => 'Pelanggan Baru',
            'email' => 'pelanggan@example.test',
            'password' => 'password-aman',
            'password_confirmation' => 'password-aman',
            'terms' => '1',
            'role' => 'admin',
        ])
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Pendaftaran berhasil. Selamat datang di JalanYuk.');

        $user = User::query()->where('email', 'pelanggan@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Pelanggan Baru', $user->nama);
        $this->assertSame('user', $user->role);
        $this->assertTrue(Hash::check('password-aman', $user->password));
        $this->assertNotSame('password-aman', $user->password);
        $this->get('/')
            ->assertSee('Pendaftaran berhasil. Selamat datang di JalanYuk.')
            ->assertSee('Pelanggan Baru')
            ->assertSee('Profil Saya');
    }

    public function test_registration_rejects_duplicate_email_short_password_mismatch_and_unaccepted_terms(): void
    {
        $existingUser = User::query()->create([
            'nama' => 'Pengguna Lama',
            'email' => 'terdaftar@example.test',
            'password' => Hash::make('password-lama'),
        ]);
        $originalPasswordHash = $existingUser->password;

        $validPayload = [
            'nama' => 'Pengguna Baru',
            'email' => 'terdaftar@example.test',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'terms' => '1',
        ];

        $this->from('/register')
            ->post('/register', $validPayload)
            ->assertRedirect('/register')
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
        $existingUser->refresh();
        $this->assertSame('Pengguna Lama', $existingUser->nama);
        $this->assertSame('user', $existingUser->role);
        $this->assertSame($originalPasswordHash, $existingUser->password);

        $validPayload['email'] = 'bukan-email';
        $this->from('/register')
            ->post('/register', $validPayload)
            ->assertRedirect('/register')
            ->assertSessionHasErrors('email');

        $validPayload['email'] = 'baru@example.test';
        $validPayload['password'] = 'short';
        $validPayload['password_confirmation'] = 'short';
        $this->from('/register')
            ->post('/register', $validPayload)
            ->assertRedirect('/register')
            ->assertSessionHasErrors('password');

        $validPayload['password'] = 'password-baru';
        $validPayload['password_confirmation'] = 'password-berbeda';
        $this->from('/register')
            ->post('/register', $validPayload)
            ->assertRedirect('/register')
            ->assertSessionHasErrors('password');

        $validPayload['password_confirmation'] = 'password-baru';
        unset($validPayload['terms']);
        $this->from('/register')
            ->post('/register', $validPayload)
            ->assertRedirect('/register')
            ->assertSessionHasErrors('terms');

        unset($validPayload['nama']);
        $validPayload['terms'] = '1';
        $this->from('/register')
            ->post('/register', $validPayload)
            ->assertRedirect('/register')
            ->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('users', 1);
    }
}
