<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - JalanYuk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script>tailwind.config={theme:{extend:{fontFamily:{sans:['"Plus Jakarta Sans"','sans-serif']},colors:{brand:{50:'#f0f9ff',100:'#e0f2fe',200:'#bae6fd',300:'#7dd3fc',400:'#38bdf8',500:'#0ea5e9',600:'#0284c7',700:'#0369a1',800:'#075985',900:'#0c4a6e'}}}}};</script>
    <style>.glass-card{background:rgba(255,255,255,.78);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,.9);box-shadow:0 10px 40px -10px rgba(2,132,199,.12)}</style>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/80 px-4 py-3 backdrop-blur-md sm:px-6">
        <div class="mx-auto flex max-w-7xl items-center justify-between">
            <a href="{{ route('home') }}" class="text-2xl font-black tracking-tight text-slate-900">JalanYuk<span class="text-brand-500">.</span></a>
            <x-account-menu />
        </div>
    </header>
    <main class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div class="mb-7">
            <a href="{{ route('profile.show') }}" class="text-sm font-bold text-brand-600 hover:text-brand-700"><i class="fa-solid fa-arrow-left mr-2"></i>Profil Saya</a>
            <h1 class="mt-3 text-3xl font-black tracking-tight text-slate-900">Edit Profil</h1>
            <p class="mt-2 text-sm text-slate-500">Perbarui informasi pribadi dan foto profil Anda.</p>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="glass-card space-y-6 rounded-[2rem] p-6 sm:p-8">
            @csrf
            @method('PUT')
            @if ($errors->any())
                <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-700">
                    <ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="flex items-center gap-4">
                <div class="relative flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-100 text-xl font-black text-brand-700">
                    {{ $user->initials() }}
                    @if ($user->foto_profil)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->foto_profil) }}" alt="Foto profil saat ini" class="absolute inset-0 h-full w-full object-cover" data-profile-image>
                    @endif
                </div>
                <div class="min-w-0">
                    <label for="foto_profil" class="block text-sm font-bold text-slate-800">Foto profil</label>
                    <input id="foto_profil" name="foto_profil" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-bold file:text-brand-700 hover:file:bg-brand-100">
                    <p class="mt-1 text-xs text-slate-500">JPG, JPEG, atau PNG; maksimal 2 MB.</p>
                    @error('foto_profil')<p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="nama" class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Nama lengkap</label>
                <input id="nama" name="nama" value="{{ old('nama', $user->nama) }}" required maxlength="255" class="w-full rounded-2xl border border-slate-200 bg-white/80 px-4 py-3 text-sm font-semibold text-slate-800 outline-none transition focus:border-brand-400 focus:ring-4 focus:ring-brand-100">
                @error('nama')<p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="email" class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" class="w-full rounded-2xl border border-slate-200 bg-white/80 px-4 py-3 text-sm font-semibold text-slate-800 outline-none transition focus:border-brand-400 focus:ring-4 focus:ring-brand-100">
                @error('email')<p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="nomor_telepon" class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Nomor telepon <span class="normal-case tracking-normal">(opsional)</span></label>
                <input id="nomor_telepon" name="nomor_telepon" type="tel" value="{{ old('nomor_telepon', $user->nomor_telepon) }}" maxlength="30" class="w-full rounded-2xl border border-slate-200 bg-white/80 px-4 py-3 text-sm font-semibold text-slate-800 outline-none transition focus:border-brand-400 focus:ring-4 focus:ring-brand-100">
                @error('nomor_telepon')<p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('profile.show') }}" class="rounded-full border border-slate-200 px-5 py-3 text-center text-sm font-bold text-slate-600 transition hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-full bg-brand-600 px-6 py-3 text-sm font-bold text-white shadow-md transition hover:bg-brand-700">Simpan Perubahan</button>
            </div>
        </form>
    </main>
</body>
</html>
