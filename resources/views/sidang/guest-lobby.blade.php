<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Undangan Ruang Sidang Virtual — PanduBHP Surabaya</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans min-h-screen bg-[#f8fafc] text-gray-800 antialiased flex flex-col">
    <!-- Top Brand Header -->
    <header class="bg-[#0b2e66] text-white shadow-sm">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <img src="{{ asset('images/logo-pandubhp-sidebar.png') }}"
                 alt="PanduBHP - Balai Harta Peninggalan Surabaya"
                 class="h-9 sm:h-10 w-auto object-contain" />
            <span class="px-2.5 py-1 rounded-lg bg-white/15 border border-white/25 font-mono text-xs font-bold text-white">
                {{ $room->room_code }}
            </span>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
        <div class="w-full max-w-lg rounded-3xl bg-white border border-gray-200/90 shadow-lg overflow-hidden">
            <!-- Hero Banner Selaras Dashboard PanduBHP -->
            <div class="relative overflow-hidden bg-[#082455] px-6 py-5 text-white">
                <div class="absolute inset-0 bg-cover bg-right-bottom opacity-45 pointer-events-none"
                     style="background-image: url('{{ asset('images/bg-dashboard-hero.png') }}');"></div>
                <div class="relative z-10">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-blue-200">
                        BALAI HARTA PENINGGALAN SURABAYA
                    </p>
                    <h1 class="text-xl font-extrabold text-white mt-0.5">
                        Ruang Sidang Virtual PanduBHP
                    </h1>
                    <p class="text-xs text-blue-100/90 mt-1">
                        Undangan resmi kehadiran Saksi / Ahli Waris tanpa perlu login akun.
                    </p>
                </div>
            </div>

            <div class="p-6 sm:p-7 space-y-5">
                <!-- Info Permohonan -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4 text-xs space-y-2">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-gray-500">No. Layanan</span>
                        <span class="font-mono font-bold text-[#1d68d8]">{{ $permohonan->nomor_permohonan }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-gray-500">Nama Pewasiat</span>
                        <span class="font-bold text-gray-900 text-right">{{ $permohonan->pewasiat?->nama_lengkap ?? '-' }}</span>
                    </div>
                    @if ($permohonan->jadwal_pembukaan)
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-gray-500">Jadwal Sidang</span>
                            <span class="font-semibold text-emerald-700 text-right">
                                {{ $permohonan->jadwal_pembukaan->copy()->locale('id')->translatedFormat('l, d F Y') }}, {{ $permohonan->jadwal_pembukaan->format('H.i') }} WIB
                            </span>
                        </div>
                    @endif
                </div>

                @if ($blockedReason)
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs leading-relaxed space-y-1">
                        <p class="font-bold text-rose-900">Tidak Dapat Masuk ke Ruang Sidang</p>
                        <p>{{ $blockedReason }}</p>
                    </div>
                @else
                    @if (session('error'))
                        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('sidang.guest.enter', $room->guest_token) }}" class="space-y-4">
                        @csrf

                        <div>
                            <label for="display_name" class="block text-xs font-bold text-gray-700 mb-1.5">
                                Nama Lengkap (Sesuai KTP / Daftar Hadir)
                            </label>
                            <input id="display_name"
                                   type="text"
                                   name="display_name"
                                   value="{{ old('display_name') }}"
                                   required
                                   placeholder="Contoh: Budi Santoso"
                                   class="w-full px-4 py-2.5 rounded-xl bg-white border border-gray-300 text-sm text-gray-900 placeholder-gray-400 focus:border-[#1d68d8] focus:ring-2 focus:ring-[#1d68d8]/20 focus:outline-none">
                        </div>

                        <div>
                            <label for="guest_role" class="block text-xs font-bold text-gray-700 mb-1.5">
                                Peran Kehadiran di Sidang
                            </label>
                            <select id="guest_role"
                                    name="guest_role"
                                    required
                                    class="w-full px-4 py-2.5 rounded-xl bg-white border border-gray-300 text-sm text-gray-900 focus:border-[#1d68d8] focus:ring-2 focus:ring-[#1d68d8]/20 focus:outline-none">
                                <option value="Ahli Waris" @selected(old('guest_role') === 'Ahli Waris')>Ahli Waris</option>
                                <option value="Saksi" @selected(old('guest_role') === 'Saksi')>Saksi</option>
                                <option value="Keluarga Pewasiat" @selected(old('guest_role') === 'Keluarga Pewasiat')>Keluarga Pewasiat</option>
                                <option value="Kuasa / Pendamping" @selected(old('guest_role') === 'Kuasa / Pendamping')>Kuasa / Pendamping</option>
                            </select>
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-sm font-bold shadow-sm transition cursor-pointer">
                            Lanjut ke Pratinjau Kamera &amp; Masuk Ruang Sidang
                        </button>
                    </form>

                    <p class="text-[11px] text-gray-500 text-center leading-relaxed">
                        Tanpa perlu login atau memasang aplikasi Zoom. Cukup izinkan akses kamera &amp; mikrofon di browser Anda.
                    </p>
                @endif
            </div>
        </div>
    </main>

    <footer class="border-t border-gray-200/80 bg-white px-4 py-4 text-center text-xs text-gray-500">
        &copy; 2026 Balai Harta Peninggalan Surabaya — Direktorat Jenderal Administrasi Hukum Umum, Kemenkum RI
    </footer>
</body>
</html>
