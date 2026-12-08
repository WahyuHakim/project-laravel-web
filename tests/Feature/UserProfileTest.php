<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_auth_links_and_customer_sees_their_profile_menu(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Sign In')
            ->assertSee('Daftar')
            ->assertDontSee('Profil Saya');

        $user = User::factory()->create([
            'nama' => 'Miff JalanYuk',
            'email' => 'miff@example.test',
        ]);
        $user->refresh();
        $this->assertSame('user', $user->role);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('Miff JalanYuk')
            ->assertSee('MJ')
            ->assertSee('Profil Saya')
            ->assertSee('Edit Profil')
            ->assertSee('Pesanan Saya')
            ->assertSee('Pengaturan Akun')
            ->assertSee('Logout')
            ->assertDontSee('Sign In')
            ->assertDontSee('Daftar');
    }

    public function test_only_authenticated_customers_can_open_profile_pages(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));

        $admin = User::factory()->create();
        DB::table('users')->where('id', $admin->id)->update(['role' => 'admin']);
        $admin->refresh();
        $this->actingAs($admin)
            ->get(route('profile.show'))
            ->assertForbidden();

        $mitra = User::factory()->create();
        DB::table('users')->where('id', $mitra->id)->update(['role' => 'mitra']);
        $mitra->refresh();
        $this->actingAs($mitra)
            ->get(route('profile.show'))
            ->assertForbidden();
    }

    public function test_authenticated_customer_can_open_profile_edit_and_account_settings_pages(): void
    {
        $user = User::factory()->create();
        $user->refresh();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Simpan Perubahan')
            ->assertSee('multipart/form-data');

        $this->get(route('account.settings'))
            ->assertOk()
            ->assertSee('Password saat ini')
            ->assertSee('Perbarui Password');
    }

    public function test_customer_can_update_only_allowed_profile_fields_and_upload_a_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create([
            'nama' => 'Nama Lama',
            'email' => 'profile@example.test',
            'role' => 'user',
        ]);
        $user->refresh();
        $originalVerifiedAt = $user->email_verified_at;

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'nama' => 'Nama Baru',
                'email' => 'profile-updated@example.test',
                'nomor_telepon' => '+628123456789',
                'foto_profil' => UploadedFile::fake()->image('avatar.png'),
                'role' => 'admin',
                'email_verified_at' => now()->toDateTimeString(),
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Profil berhasil diperbarui.');

        $user->refresh();
        $this->assertSame('Nama Baru', $user->nama);
        $this->assertSame('profile-updated@example.test', $user->email);
        $this->assertSame('+628123456789', $user->nomor_telepon);
        $this->assertSame('user', $user->role);
        $this->assertEquals($originalVerifiedAt, $user->email_verified_at);
        $this->assertNotNull($user->foto_profil);
        Storage::disk('public')->assertExists($user->foto_profil);

        $this->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Nama Baru')
            ->assertSee('+628123456789')
            ->assertSee($user->foto_profil);
    }

    public function test_profile_rejects_duplicate_email_and_invalid_photo_without_changing_the_account(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['email' => 'owner@example.test']);
        User::factory()->create(['email' => 'taken@example.test']);
        $owner->refresh();

        $this->actingAs($owner)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'nama' => 'Nama Baru',
                'email' => 'taken@example.test',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('email');

        $this->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'nama' => 'Nama Baru',
                'email' => 'owner@example.test',
                'foto_profil' => UploadedFile::fake()->create('avatar.gif', 10, 'image/gif'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('foto_profil');

        $this->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'nama' => 'Nama Baru',
                'email' => 'owner@example.test',
                'foto_profil' => UploadedFile::fake()->image('oversize.png')->size(2049),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('foto_profil');

        $this->assertSame('owner@example.test', $owner->fresh()->email);
        $this->assertSame('user', $owner->fresh()->role);
    }

    public function test_customer_can_change_password_only_after_proving_the_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password-lama')]);
        $user->refresh();

        $this->actingAs($user)
            ->from(route('account.settings'))
            ->put(route('account.password.update'), [
                'current_password' => 'password-salah',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHasErrors('current_password');

        $this->put(route('account.password.update'), [
            'current_password' => 'password-lama',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHas('status', 'Password berhasil diperbarui.');

        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));
    }

    public function test_order_history_only_displays_orders_owned_by_the_authenticated_customer(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $owner->refresh();
        $ownedOrder = DB::table('pesanan')->insertGetId([
            'user_id' => $owner->id,
            'total_harga' => 125000,
            'status_pesanan' => 'menunggu_pembayaran',
            'tanggal_pesan' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('pesanan')->insert([
            'user_id' => $otherUser->id,
            'total_harga' => 999000,
            'status_pesanan' => 'selesai',
            'tanggal_pesan' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Pesanan #'.$ownedOrder)
            ->assertSee('125.000')
            ->assertDontSee('999.000');
    }
}
