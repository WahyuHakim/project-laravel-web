<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun - JalanYuk</title>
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
        <a href="{{ route('profile.show') }}" class="text-sm font-bold text-brand-600 hover:text-brand-700"><i class="fa-solid fa-arrow-left mr-2"></i>Profil Saya</a>
        <h1 class="mt-3 text-3xl font-black tracking-tight text-slate-900">Pengaturan Akun</h1>
        <p class="mt-2 text-sm text-slate-500">Kelola keamanan akun JalanYuk Anda.</p>

        @if (session('status'))
            <div role="status" class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-bold text-emerald-700">{{ session('status') }}</div>
        @endif

        <section class="glass-card mt-7 rounded-[2rem] p-6 sm:p-8">
            <div class="mb-6">
                <h2 class="text-xl font-black text-slate-900">Ubah password</h2>
                <p class="mt-1 text-sm text-slate-500">Gunakan password saat ini untuk mengatur password baru.</p>
            </div>
            <form action="{{ route('account.password.update') }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')
                @if ($errors->any())
                    <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-700">
                        <ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                <div>
                    <label for="current_password" class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Password saat ini</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="w-full rounded-2xl border border-slate-200 bg-white/80 px-4 py-3 text-sm font-semibold outline-none focus:border-brand-400 focus:ring-4 focus:ring-brand-100">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Password baru</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required class="w-full rounded-2xl border border-slate-200 bg-white/80 px-4 py-3 text-sm font-semibold outline-none focus:border-brand-400 focus:ring-4 focus:ring-brand-100">
                    @error('password')<p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">Konfirmasi password baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required class="w-full rounded-2xl border border-slate-200 bg-white/80 px-4 py-3 text-sm font-semibold outline-none focus:border-brand-400 focus:ring-4 focus:ring-brand-100">
                </div>
                <div class="border-t border-slate-200 pt-5 text-right">
                    <button type="submit" class="rounded-full bg-brand-600 px-6 py-3 text-sm font-bold text-white shadow-md transition hover:bg-brand-700">Perbarui Password</button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
