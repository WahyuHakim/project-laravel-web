<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - JalanYuk</title>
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
            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="hidden text-sm font-bold text-slate-500 transition hover:text-brand-600 sm:block">Beranda</a>
                <x-account-menu />
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
        <div class="mb-8">
            <p class="text-sm font-bold text-brand-600">Perjalanan Anda</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight text-slate-900">Pesanan Saya</h1>
            <p class="mt-2 text-sm text-slate-500">Riwayat pesanan yang terhubung ke akun JalanYuk Anda.</p>
        </div>

        @if ($orders->isEmpty())
            <section class="glass-card rounded-[2rem] px-6 py-14 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-brand-50 text-2xl text-brand-600"><i class="fa-solid fa-ticket"></i></span>
                <h2 class="mt-5 text-xl font-black text-slate-900">Belum ada pesanan</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">Pesanan yang dibuat menggunakan akun ini akan muncul di sini.</p>
                <a href="{{ route('home') }}" class="mt-6 inline-flex rounded-full bg-brand-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-brand-700">Jelajahi perjalanan</a>
            </section>
        @else
            <div class="space-y-4">
                @foreach ($orders as $order)
                    @php
                        $detail = $order->details->first();
                        $serviceDetails = $detail?->rincian_layanan ?? [];
                        $journeyDate = $serviceDetails['waktu_berangkat']
                            ?? $serviceDetails['waktu_penjemputan']
                            ?? $serviceDetails['tanggal_kunjungan']
                            ?? $detail?->tanggal_check_in?->format('Y-m-d');
                        $payment = $order->payments->first();
                    @endphp
                    <article class="glass-card rounded-[1.75rem] p-5 sm:p-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Pesanan #{{ $order->id }}</p>
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $serviceDetails['kategori'] ?? ($detail ? str_replace('_', ' ', $detail->layanan_type) : 'Pesanan') }}</p>
                                <p class="mt-1 font-black text-slate-900">{{ $detail?->layanan_nama ?? 'Detail layanan tidak tersedia' }}</p>
                                <p class="mt-1 text-xs font-medium text-slate-500">
                                    Kode booking: {{ $order->kode_booking ?? 'JY-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}
                                </p>
                                <p class="mt-1 text-xs font-medium text-slate-500">
                                    Dipesan {{ $order->tanggal_pesan?->format('d/m/Y, H:i') ?? $order->created_at?->format('d/m/Y, H:i') }}
                                    @if ($journeyDate)
                                        · Perjalanan {{ \Illuminate\Support\Carbon::parse($journeyDate)->format('d/m/Y, H:i') }}
                                    @endif
                                </p>
                            </div>
                            <span class="inline-flex w-fit rounded-full bg-brand-50 px-3 py-1.5 text-xs font-bold capitalize text-brand-700">{{ str_replace(['_', '-'], ' ', $order->status_pesanan) }}</span>
                        </div>
                        <div class="mt-4 flex items-end justify-between border-t border-slate-200 pt-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total pesanan</p>
                            <p class="text-lg font-black text-slate-900">Rp {{ number_format((float) $order->total_harga, 0, ',', '.') }}</p>
                        </div>
                        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
                            <span class="text-xs font-bold text-slate-500">Pembayaran: {{ $payment?->status_bayar ?? 'Belum ada' }}</span>
                            <a href="{{ route('checkout.success', ['pesanan' => $order->id]) }}" class="rounded-full bg-brand-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-brand-700">Lihat Detail</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </main>
</body>
</html>
