<?php

namespace App\Http\Controllers;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey()),
            ],
            'nomor_telepon' => ['nullable', 'string', 'max:30'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.unique' => 'Email tersebut sudah digunakan akun lain.',
            'foto_profil.image' => 'File harus berupa gambar.',
            'foto_profil.mimes' => 'Foto profil harus berformat JPG, JPEG, atau PNG.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $previousPhoto = $user->foto_profil;
        $newPhoto = $request->file('foto_profil')?->store('profile-photos', 'public');

        $user->nama = $validated['nama'];
        $user->email = $validated['email'];
        $user->nomor_telepon = $validated['nomor_telepon'] ?? null;

        if ($newPhoto !== null) {
            $user->foto_profil = $newPhoto;
        }

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            if ($newPhoto !== null) {
                Storage::disk('public')->delete($newPhoto);
            }

            return back()
                ->withErrors(['email' => 'Email tersebut sudah digunakan akun lain.'])
                ->withInput($request->except('foto_profil'));
        }

        if ($newPhoto !== null && $previousPhoto !== null && str_starts_with($previousPhoto, 'profile-photos/')) {
            Storage::disk('public')->delete($previousPhoto);
        }

        return redirect()
            ->route('profile.show')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    public function settings(Request $request): View
    {
        return view('profile.settings', ['user' => $request->user()]);
    }

    public function orders(Request $request): View
    {
        $orders = $request->user()->pesanan()
            ->with(['details', 'payments'])
            ->latest('tanggal_pesan')
            ->get();

        return view('pesanan', ['orders' => $orders]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $request->user()->password = Hash::make($validated['password']);
        $request->user()->save();
        $request->session()->regenerate();

        return redirect()
            ->route('account.settings')
            ->with('status', 'Password berhasil diperbarui.');
    }
}
