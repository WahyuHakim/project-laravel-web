@guest
    <div class="flex items-center gap-2 sm:gap-3">
        <a href="{{ route('login') }}" class="rounded-full px-3 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-100 sm:px-5">Sign In</a>
        <a href="{{ route('register') }}" class="rounded-full bg-brand-600 px-4 py-2.5 text-sm font-bold text-white shadow-md transition hover:bg-brand-700 sm:px-6">Daftar</a>
    </div>
@endguest

@auth
    @php
        $accountUser = auth()->user();
        $accountRoleName = match ($accountUser->role) {
            'admin' => 'Administrator',
            'mitra' => 'Mitra',
            default => 'Pengguna',
        };
    @endphp

    <div class="relative" data-account-menu>
        <button
            type="button"
            class="flex max-w-[min(16rem,55vw)] items-center gap-2 rounded-full border border-slate-200 bg-white/80 py-1.5 pl-1.5 pr-3 text-left shadow-sm transition hover:border-brand-200 hover:bg-white focus:outline-none focus:ring-2 focus:ring-brand-400"
            data-account-trigger
            aria-haspopup="true"
            aria-expanded="false"
            aria-label="Buka menu akun"
        >
            <span class="relative flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-100 text-sm font-black text-brand-700">
                {{ $accountUser->initials() }}
                @if ($accountUser->foto_profil)
                    <img
                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($accountUser->foto_profil) }}"
                        alt=""
                        class="absolute inset-0 h-full w-full object-cover"
                        data-profile-image
                    >
                @endif
            </span>
            <span class="truncate text-sm font-extrabold text-slate-800">{{ $accountUser->nama }}</span>
            <i class="fa-solid fa-chevron-down shrink-0 text-[10px] text-slate-400 transition-transform" data-account-chevron></i>
        </button>

        <div class="absolute right-0 top-full z-[60] mt-3 w-64 origin-top-right rounded-2xl border border-slate-100 bg-white p-2 shadow-xl shadow-slate-900/10 transition duration-150 ease-out motion-reduce:transition-none" data-account-dropdown hidden>
            <div class="border-b border-slate-100 px-3 py-2">
                <p class="truncate text-sm font-black text-slate-900">{{ $accountUser->nama }}</p>
                <p class="truncate text-xs font-medium text-slate-500">{{ $accountUser->email }}</p>
                @if ($accountUser->role !== 'user')
                    <span class="mt-1 inline-block rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-bold uppercase text-brand-700">{{ $accountRoleName }}</span>
                @endif
            </div>

            @if ($accountUser->role === 'user')
                <a href="{{ route('profile.show') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700">
                    <i class="fa-regular fa-user w-4 text-center"></i> Profil Saya
                </a>
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700">
                    <i class="fa-regular fa-pen-to-square w-4 text-center"></i> Edit Profil
                </a>
                <a href="{{ route('orders.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700">
                    <i class="fa-solid fa-ticket w-4 text-center"></i> Pesanan Saya
                </a>
                <a href="{{ route('account.settings') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700">
                    <i class="fa-solid fa-gear w-4 text-center"></i> Pengaturan Akun
                </a>
            @endif

            <form action="{{ route('logout') }}" method="POST" class="border-t border-slate-100 pt-2">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-bold text-rose-600 transition hover:bg-rose-50">
                    <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i> Logout
                </button>
            </form>
        </div>
    </div>
@endauth

@once
    <script>
        document.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            const clickedMenu = target?.closest('[data-account-menu]');

            document.querySelectorAll('[data-account-menu]').forEach((menu) => {
                const trigger = menu.querySelector('[data-account-trigger]');
                const dropdown = menu.querySelector('[data-account-dropdown]');
                const shouldOpen = clickedMenu === menu && dropdown.hidden;

                dropdown.hidden = !shouldOpen;
                trigger.setAttribute('aria-expanded', String(shouldOpen));
                menu.querySelector('[data-account-chevron]').classList.toggle('rotate-180', shouldOpen);
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }

            document.querySelectorAll('[data-account-menu]').forEach((menu) => {
                const trigger = menu.querySelector('[data-account-trigger]');
                const dropdown = menu.querySelector('[data-account-dropdown]');

                dropdown.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
                menu.querySelector('[data-account-chevron]').classList.remove('rotate-180');
            });
        });

        document.addEventListener('error', (event) => {
            if (event.target instanceof HTMLImageElement && event.target.matches('[data-profile-image]')) {
                event.target.remove();
            }
        }, true);
    </script>
@endonce
