<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - JalanYuk</title>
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

    <main class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
        @if (session('status'))
            <div role="status" class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-bold text-emerald-700">{{ session('status') }}</div>
        @endif

        <div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold text-brand-600">Akun JalanYuk</p>
                <h1 class="mt-1 text-3xl font-black tracking-tight text-slate-900">Profil Saya</h1>
                <p class="mt-2 text-sm text-slate-500">Informasi profil yang terhubung ke akun Anda.</p>
            </div>
            <a href="{{ route('profile.edit') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 px-5 py-3 text-sm font-bold text-white shadow-md transition hover:bg-brand-700">
                <i class="fa-regular fa-pen-to-square"></i> Edit Profil
            </a>
        </div>

        <section class="glass-card rounded-[2rem] p-6 sm:p-8">
            <div class="flex flex-col items-center gap-5 border-b border-slate-200 pb-7 sm:flex-row">
                <div class="relative flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-100 text-3xl font-black text-brand-700 ring-4 ring-white shadow-md">
                    {{ $user->initials() }}
                    @if ($user->foto_profil)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->foto_profil) }}" alt="Foto profil {{ $user->nama }}" class="absolute inset-0 h-full w-full object-cover" data-profile-image>
                    @endif
                </div>
                <div class="text-center sm:text-left">
                    <h2 class="text-2xl font-black text-slate-900">{{ $user->nama }}</h2>
                    <p class="mt-1 text-sm font-medium text-slate-500">{{ $user->email }}</p>
                    <span class="mt-3 inline-flex rounded-full bg-brand-50 px-3 py-1 text-xs font-bold capitalize text-brand-700">{{ $user->role }}</span>
                </div>
            </div>

            <dl class="grid gap-5 pt-6 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">Nama lengkap</dt>
                    <dd class="mt-1 font-bold text-slate-800">{{ $user->nama }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">Email</dt>
                    <dd class="mt-1 break-all font-bold text-slate-800">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">Nomor telepon</dt>
                    <dd class="mt-1 font-bold text-slate-800">{{ $user->nomor_telepon ?: 'Belum ditambahkan' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">Terdaftar sejak</dt>
                    <dd class="mt-1 font-bold text-slate-800">{{ $user->created_at?->format('d/m/Y') ?? '—' }}</dd>
                </div>
            </dl>
        </section>
    </main>
</body>
</html>
