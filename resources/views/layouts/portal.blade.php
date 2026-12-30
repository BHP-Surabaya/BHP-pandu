<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Portal Pembukaan Wasiat Tertutup' }} - {{ config('app.name', 'BHP Surabaya') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts & Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="font-sans antialiased bg-[#f8fafc] text-gray-800" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex">
        <!-- Mobile Sidebar Overlay -->
        <div x-show="sidebarOpen" 
             x-transition:enter="transition-opacity ease-linear duration-200" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="transition-opacity ease-linear duration-200" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             @click="sidebarOpen = false" 
             class="fixed inset-0 bg-gray-900/50 z-40 lg:hidden" 
             style="display: none;"></div>

        <!-- Sidebar Navigation -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" 
               class="no-print fixed inset-y-0 left-0 z-50 w-64 bg-[#0b2e66] text-white flex flex-col justify-between transition-transform duration-200 ease-in-out lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:shrink-0 lg:self-start overflow-y-auto shadow-xl relative overflow-hidden">
            <div class="relative z-10 flex-1 flex flex-col justify-between">
                <div>
                    <!-- Brand Header -->
                    <div class="relative px-5 py-4.5 sm:py-5 border-b border-white/10 flex items-center justify-center">
                        <a href="{{ route('dashboard') }}" class="flex items-center justify-center focus:outline-none group text-center" title="PanduBHP - Balai Harta Peninggalan Surabaya">
                            <h1 class="sr-only">PanduBHP - Balai Harta Peninggalan Surabaya</h1>
                            <img src="{{ asset('images/logo-pandubhp-sidebar.png') }}" 
                                 alt="PanduBHP - Balai Harta Peninggalan Surabaya" 
                                 class="h-10 sm:h-11 w-auto max-w-[195px] object-contain drop-shadow-md group-hover:opacity-90 transition duration-150 mx-auto" />
                        </a>
                        <!-- Close button on mobile -->
                        <button @click="sidebarOpen = false" class="absolute right-4 top-1/2 -translate-y-1/2 lg:hidden text-white/70 hover:text-white focus:outline-none p-1 rounded-lg hover:bg-white/10 transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Navigation Links -->
                    <nav class="p-4 space-y-2">
                        @if (Auth::user()?->isMasterAdmin())
                            <!-- Menu Khusus Master Admin: Verifikasi Akun -->
                            <a href="{{ Route::has('admin.verifikasi.index') ? route('admin.verifikasi.index') : url('/admin/verifikasi') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.verifikasi.*') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <!-- Shield check icon -->
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                                <span>Verifikasi Berkas Akun</span>
                                @php
                                    $pendingUsersCount = \App\Models\User::where('status_verifikasi', 'menunggu_verifikasi')->count();
                                @endphp
                                @if ($pendingUsersCount > 0)
                                    <span class="ms-auto inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-amber-400 text-amber-950 shadow-sm">
                                        {{ $pendingUsersCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- Monitoring Permohonan -->
                            <a href="{{ route('permohonan.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('permohonan.*') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Data Permohonan</span>
                            </a>

                            <a href="{{ route('manual-guide') }}"
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('manual-guide') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v14m0-14C10.8 6.1 9.2 5.5 7.5 5.5 5.6 5.5 4 6.1 3 7v14c1-.9 2.6-1.5 4.5-1.5 1.7 0 3.3.6 4.5 1.5m0-14c1.2-.9 2.8-1.5 4.5-1.5 1.9 0 3.5.6 4.5 1.5v14c-1-.9-2.6-1.5-4.5-1.5-1.7 0-3.3.6-4.5 1.5" />
                                </svg>
                                <span>Panduan Master Admin</span>
                            </a>
                        @elseif (Auth::user()?->isKasubbag())
                            <a href="{{ route('kasubbag.monitoring.index') }}"
                               class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-semibold transition {{ request()->routeIs('kasubbag.*') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                                <svg class="h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 14l4-4 4 4 6-7" />
                                </svg>
                                <span>Monitoring Semua Layanan</span>
                            </a>
                        @elseif (Auth::user()?->isKepalaBhp())
                            @php
                                $atensiCount = \App\Http\Controllers\Kepala\KepalaDashboardController::getAtensiCount();
                            @endphp
                            <!-- Menu Khusus Kepala BHP: Dashboard Layanan -->
                            <a href="{{ route('kepala.dashboard') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('kepala.dashboard') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                                </svg>
                                <span>Dashboard Layanan</span>
                            </a>

                            <!-- Menu Khusus Kepala BHP: Tindak Lanjut -->
                            <a href="{{ route('kepala.tindak-lanjut') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('kepala.tindak-lanjut') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
                                </svg>
                                <span>Tindak Lanjut</span>
                                @if ($atensiCount > 0)
                                    <span class="ms-auto inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-rose-400 text-rose-950 shadow-sm" title="{{ $atensiCount }} perlu atensi">
                                        {{ $atensiCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- Menu Khusus Kepala BHP: History Layanan -->
                            <a href="{{ route('kepala.history') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('kepala.history') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>History Layanan</span>
                            </a>
                        @elseif (Auth::user()?->isKasi())
                            @php
                                $perluDisposisiCount = \App\Http\Controllers\Kasi\KasiDashboardController::getPerluDisposisiCount();
                            @endphp
                            <!-- Menu Khusus KASI: Disposisi Layanan -->
                            <a href="{{ route('kasi.dashboard') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('kasi.dashboard') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                </svg>
                                <span>Disposisi Layanan</span>
                                @if ($perluDisposisiCount > 0)
                                    <span class="ms-auto inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-emerald-400 text-emerald-950 shadow-sm">
                                        {{ $perluDisposisiCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- History Layanan -->
                            <a href="{{ route('kasi.history') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('kasi.history') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>History Layanan</span>
                            </a>
                        @elseif (Auth::user()?->isBendahara())
                            @php
                                $pendingPnbpCount = \App\Http\Controllers\Bendahara\BendaharaPnbpController::getPendingCount();
                            @endphp
                            <!-- Menu Khusus Bendahara: Verifikasi PNBP -->
                            <a href="{{ route('bendahara.verifikasi.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('bendahara.verifikasi.*') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                                </svg>
                                <span>Verifikasi PNBP</span>
                                @if ($pendingPnbpCount > 0)
                                    <span class="ms-auto inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-amber-400 text-amber-950 shadow-sm" title="{{ $pendingPnbpCount }} permohonan belum bayar">
                                        {{ $pendingPnbpCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- Menu Khusus Bendahara: Riwayat PNBP -->
                            <a href="{{ route('bendahara.history.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('bendahara.history.*') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z" />
                                </svg>
                                <span>Riwayat PNBP</span>
                            </a>
                        @elseif (Auth::user()?->isKuratorMadya())
                            <!-- Section Title -->
                            <div class="px-2 pt-2 pb-1">
                                <p class="text-[11px] font-bold tracking-wider text-blue-200/60 uppercase">
                                    MENU UTAMA
                                </p>
                            </div>

                            @php
                                $perluVerifikasiCount = \App\Http\Controllers\Madya\MadyaDashboardController::getPerluVerifikasiCount();
                            @endphp

                            <!-- 1. Daftar Layanan -->
                            <a href="{{ route('madya.dashboard') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('madya.dashboard', 'madya.verifikasi.*') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z" />
                                </svg>
                                <span>Daftar Layanan</span>
                                @if ($perluVerifikasiCount > 0)
                                    <span class="ms-auto inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-emerald-400 text-emerald-950 shadow-sm">
                                        {{ $perluVerifikasiCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- 2. Histori Layanan -->
                            <a href="{{ route('madya.history') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('madya.history*') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Histori Layanan</span>
                            </a>
                        @elseif (Auth::user()?->isKuratorMuda())
                            <!-- Section Title -->
                            <div class="px-2 pt-2 pb-1">
                                <p class="text-[11px] font-bold tracking-wider text-blue-200/60 uppercase">
                                    MENU UTAMA
                                </p>
                            </div>

                            @php
                                $perluVerifikasiCount = \App\Http\Controllers\Muda\MudaDashboardController::getPerluVerifikasiCount();
                            @endphp

                            <!-- Verifikasi Lanjutan -->
                            <a href="{{ route('muda.dashboard') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('muda.dashboard', 'muda.verifikasi.*', 'muda.jadwal.*', 'muda.daftar-hadir.*') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                                <span>Verifikasi Lanjutan</span>
                                @if ($perluVerifikasiCount > 0)
                                    <span class="ms-auto inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-emerald-400 text-emerald-950 shadow-sm">
                                        {{ $perluVerifikasiCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- History Verifikasi -->
                            <a href="{{ route('muda.history') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('muda.history*') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l4 2" />
                                </svg>
                                <span>History Verifikasi</span>
                            </a>
                        @elseif (Auth::user()?->isPetugas() || Auth::user()?->isKuratorPertama())
                            @php
                                $siapProsesCount = \App\Http\Controllers\Petugas\PetugasGatewayController::getSiapProsesCount();
                                $terkirimCount = \App\Http\Controllers\Petugas\PetugasGatewayController::getTerkirimCount();
                                $perluVerifikasiCount = \App\Http\Controllers\Petugas\PetugasDashboardController::getPerluVerifikasiCount();
                            @endphp

                            <!-- Section Title: Menu Utama -->
                            <div class="px-2 pt-2 pb-1">
                                <p class="text-[11px] font-bold tracking-wider text-blue-200/60 uppercase">
                                    MENU UTAMA
                                </p>
                            </div>

                            <!-- 1. Verifikasi Persyaratan -->
                            <a href="{{ route('petugas.dashboard') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('petugas.dashboard', 'petugas.verifikasi.*') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                                <span>Verifikasi Persyaratan</span>
                                @if ($perluVerifikasiCount > 0)
                                    <span class="ms-auto inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-emerald-400 text-emerald-950 shadow-sm">
                                        {{ $perluVerifikasiCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- 2. Proses Barcode -->
                            <a href="{{ route('petugas.gateway.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('petugas.gateway.index') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.25 15.75h1.5m-1.5 3h1.5m3-3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z" />
                                </svg>
                                <span>Proses Barcode</span>
                                @if ($siapProsesCount > 0)
                                    <span class="ms-auto inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-blue-400 text-blue-950 shadow-sm">
                                        {{ $siapProsesCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- 3. History Verifikasi -->
                            <a href="{{ route('petugas.history') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('petugas.history*') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l4 2" />
                                </svg>
                                <span>History Verifikasi</span>
                            </a>

                            <!-- 4. History Barcode -->
                            <a href="{{ route('petugas.gateway.riwayat') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('petugas.gateway.riwayat') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l4 2" />
                                </svg>
                                <span>History Barcode</span>
                                @if ($terkirimCount > 0)
                                    <span class="ms-auto inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-emerald-400 text-emerald-950 shadow-sm">
                                        {{ $terkirimCount }}
                                    </span>
                                @endif
                            </a>
                        @else
                            <!-- Layanan (Replaces Dashboard) -->
                            <a href="{{ route('dashboard') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-[#1d68d8] text-white shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <!-- Home / Layanan icon -->
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                                </svg>
                                <span>Layanan</span>
                            </a>

                            <!-- Histori Permohonan (Combined Permohonan Saya & Riwayat) -->
                            <a href="{{ route('permohonan.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('permohonan.*') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <!-- Clock / History icon -->
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Histori Permohonan</span>
                                @php
                                    $badgeCount = Auth::user()?->permohonans()->count() ?? 0;
                                @endphp
                                @if ($badgeCount > 0)
                                    <span class="ms-auto inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-white/20 text-white">
                                        {{ $badgeCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- Manual Guide -->
                            <a href="{{ route('manual-guide') }}"
                               class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('manual-guide') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v14m0-14C10.8 6.1 9.2 5.5 7.5 5.5 5.6 5.5 4 6.1 3 7v14c1-.9 2.6-1.5 4.5-1.5 1.7 0 3.3.6 4.5 1.5m0-14c1.2-.9 2.8-1.5 4.5-1.5 1.9 0 3.5.6 4.5 1.5v14c-1-.9-2.6-1.5-4.5-1.5-1.7 0-3.3.6-4.5 1.5" />
                                </svg>
                                <span>Manual Guide</span>
                            </a>
                        @endif

                        <!-- Inbox untuk semua akun -->
                        <a href="{{ route('notifications.index') }}"
                           class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium transition {{ request()->routeIs('notifications.*', 'inbox.*') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                            <svg class="h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 00-2.15-1.588H6.911a2.25 2.25 0 00-2.15 1.588L2.35 13.177a2.25 2.25 0 00-.1.661z" />
                            </svg>
                            <span>Inbox</span>
                            @php
                                $unreadNotificationsCount = Auth::user()?->unreadNotifications()->count() ?? 0;
                            @endphp
                            @if ($unreadNotificationsCount > 0)
                                <span class="ms-auto inline-flex items-center justify-center rounded-full bg-rose-400 px-2 py-0.5 text-xs font-bold text-rose-950">{{ $unreadNotificationsCount }}</span>
                            @endif
                        </a>

                        <!-- Profil Akun -->
                        <a href="{{ route('profile.edit') }}" 
                           class="flex items-center gap-3 px-3.5 py-3 rounded-xl text-sm font-medium transition {{ request()->routeIs('profile.*') ? 'bg-[#1d68d8] text-white font-semibold shadow-md' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                            <!-- User icon -->
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                            <span>Profil Akun</span>
                        </a>
                    </nav>
                </div>

            </div>

            <!-- Tribal / Batik Ornament Watermark di Sudut Bawah Sidebar (RAW ASSET PANDU BHP-6) -->
            <div class="absolute left-0 bottom-0 pointer-events-none select-none z-0 overflow-hidden">
                <img src="{{ asset('images/sidebar-tribal-ornament.png') }}" 
                     alt="" 
                     class="w-52 sm:w-60 h-auto object-contain object-left-bottom" />
            </div>

            <!-- Sidebar Bottom: User Profile & Keluar Action (Matching Image 1) -->
            <div class="relative z-10 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3 min-w-0">
                        @php
                            $sidebarDisplayName = Auth::user()->name ?? 'Pengguna';
                            if (Auth::user()?->isKuratorMadya()) {
                                $sidebarDisplayName = 'JFKK MADYA';
                            } elseif (Auth::user()?->isKuratorMuda()) {
                                $sidebarDisplayName = 'JFKK MUDA';
                            } elseif (Auth::user()?->isPetugas() || Auth::user()?->isKuratorPertama()) {
                                $sidebarDisplayName = 'JFKK PERTAMA';
                            }
                        @endphp
                        @if (Auth::user()?->foto_profil_url)
                            <img src="{{ Auth::user()->foto_profil_url }}" alt="{{ $sidebarDisplayName }}" class="w-9 h-9 rounded-full object-cover border border-white/30 shrink-0 shadow-xs" />
                        @else
                            <div class="w-9 h-9 rounded-full bg-white/15 border border-white/25 flex items-center justify-center text-white shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-white truncate">
                                {{ $sidebarDisplayName }}
                            </p>
                            <p class="text-[10px] text-blue-200/80 font-medium truncate">
                                @if (Auth::user()->isMasterAdmin())
                                    Master Admin
                                @elseif (Auth::user()->isKepalaBhp())
                                    Kepala BHP Surabaya
                                @elseif (Auth::user()->isKasi())
                                    Kepala Seksi
                                @elseif (Auth::user()->isKasubbag())
                                    Kepala Subbagian Umum
                                @elseif (Auth::user()->isBendahara())
                                    Bendahara Penerimaan
                                @elseif (Auth::user()->isKuratorMadya())
                                    {{ Auth::user()->pekerjaan ?: 'Kurator Keperdataan Madya' }}
                                @elseif (Auth::user()->isKuratorMuda())
                                    {{ Auth::user()->pekerjaan ?: 'Kurator Keperdataan Muda' }}
                                @elseif (Auth::user()->isPetugas() || Auth::user()->isKuratorPertama())
                                    {{ Auth::user()->pekerjaan ?: 'Kurator Keperdataan Pertama' }}
                                @elseif (Auth::user()->status_akun === 'notaris')
                                    {{ Auth::user()->pekerjaan && strcasecmp(Auth::user()->pekerjaan, 'perorangan') !== 0 ? Auth::user()->pekerjaan : 'Akun Notaris' }}
                                @elseif (Auth::user()->status_akun === 'pengacara')
                                    {{ Auth::user()->pekerjaan && strcasecmp(Auth::user()->pekerjaan, 'perorangan') !== 0 ? Auth::user()->pekerjaan : 'Akun Pengacara' }}
                                @else
                                    {{ Auth::user()->pekerjaan ?: 'Akun Perorangan' }}
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Logout Button -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium text-white/75 hover:text-white hover:bg-white/10 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Mobile Navigation Bar (Hidden on desktop) -->
            <div class="no-print lg:hidden sticky top-0 z-30 bg-white border-b border-gray-200 h-14 flex items-center justify-between px-4">
                <div class="flex items-center gap-2.5">
                    <button @click="sidebarOpen = !sidebarOpen" class="p-1.5 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus:outline-none" aria-label="Buka Menu">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="flex items-center gap-2">
                        <img src="{{ asset('images/pengayoman.svg') }}" alt="Logo Pengayoman" class="w-6 h-7 object-contain rounded" />
                        <span class="text-xs font-bold text-[#0b2e66]">BHP Surabaya</span>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    @if (Auth::user()?->foto_profil_url)
                        <img src="{{ Auth::user()->foto_profil_url }}" alt="{{ $sidebarDisplayName }}" class="w-7 h-7 rounded-full object-cover border border-gray-200 shadow-xs" />
                    @endif
                    <span class="text-xs font-semibold text-gray-700">{{ $sidebarDisplayName }}</span>
                </div>
            </div>

            <!-- Main Scrollable Content -->
            <main class="flex-1 bg-[#f8fafc] flex flex-col justify-between">
                <div>
                    {{ $slot }}
                </div>

                <!-- Footer -->
                <footer class="no-print mt-auto border-t border-gray-200/80 bg-white px-4 sm:px-8 py-5">
                    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4 text-[11px] sm:text-xs text-gray-500">
                        <div>
                            &copy; 2026 Balai Harta Peninggalan - Direktorat Jenderal Administrasi Hukum Umum, Kemenkum RI
                        </div>
                        <div class="flex items-center gap-6 font-medium">
                            <a href="#" class="hover:text-gray-800 transition">Syarat &amp; Ketentuan</a>
                            <a href="#" class="hover:text-gray-800 transition">Kebijakan Privasi</a>
                            <a href="#" class="hover:text-gray-800 transition">Kontak Layanan</a>
                        </div>
                    </div>
                </footer>
            </main>
        </div>
    </div>
</body>
</html>
