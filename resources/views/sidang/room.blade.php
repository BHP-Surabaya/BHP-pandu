@if (! $isGuest)
    <x-portal-layout>
        <x-slot:title>
            Ruang Sidang Virtual - {{ $permohonan->nomor_permohonan }}
        </x-slot:title>

        @push('styles')
            @vite(['resources/js/sidang-room.js'])
        @endpush

        @include('sidang.partials.room-content')
    </x-portal-layout>
@else
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Ruang Sidang Virtual · {{ $permohonan->nomor_permohonan }} — PanduBHP Surabaya</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/sidang-room.js'])
    </head>
    <body class="font-sans antialiased bg-[#f8fafc] text-gray-800 min-h-screen flex flex-col">
        <!-- Official PanduBHP Top Brand Bar for Guest Participants -->
        <header class="bg-[#0b2e66] text-white border-b border-blue-900/50 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-pandubhp-sidebar.png') }}"
                         alt="PanduBHP - Balai Harta Peninggalan Surabaya"
                         class="h-9 sm:h-10 w-auto object-contain" />
                    <span class="hidden sm:inline-block h-6 w-px bg-white/20"></span>
                    <span class="hidden sm:inline text-xs font-semibold text-blue-100">
                        Mode Tamu Sidang Virtual
                    </span>
                </div>

                <span class="px-3 py-1 rounded-full bg-white/10 border border-white/20 text-xs font-semibold text-white">
                    {{ $displayName }} · {{ $roleLabel }}
                </span>
            </div>
        </header>

        <main class="flex-1">
            @include('sidang.partials.room-content')
        </main>

        <footer class="mt-auto border-t border-gray-200/80 bg-white px-4 sm:px-8 py-4 text-center text-xs text-gray-500">
            &copy; 2026 Balai Harta Peninggalan Surabaya — Direktorat Jenderal Administrasi Hukum Umum, Kemenkum RI
        </footer>
    </body>
    </html>
@endif
