@php
    $roomConfig = [
        'csrfToken' => csrf_token(),
        'roomId' => $room->id,
        'roomCode' => $room->room_code,
        'roomStatus' => $room->status,
        'nomorPermohonan' => $permohonan->nomor_permohonan ?: ('WST-'.str_pad((string) $permohonan->id, 5, '0', STR_PAD_LEFT)),
        'displayName' => $displayName,
        'roleLabel' => $roleLabel,
        'isHost' => $isHost,
        'isGuest' => $isGuest,
        'dokumenTerkunci' => (bool) $permohonan->dokumen_terkunci,
        'iceServers' => $iceServers,
        'backUrl' => $backUrl,
        'urls' => [
            'join' => route('sidang.api.join', $room->id),
            'poll' => route('sidang.api.poll', $room->id),
            'signal' => route('sidang.api.signal', $room->id),
            'leave' => route('sidang.api.leave', $room->id),
            'guestLink' => $isHost ? route('sidang.api.guest-link', $room->id) : null,
            'endRoom' => $isHost ? route('sidang.api.end', $room->id) : null,
            'reopen' => $isHost ? route('sidang.api.reopen', $room->id) : null,
            'recordingStart' => $isHost ? route('sidang.recordings.start', $room->id) : null,
            'recordingChunkTemplate' => $isHost ? str_replace('999999', '__RECORDING_ID__', route('sidang.recordings.chunk', [$room->id, 999999])) : null,
            'recordingFinishTemplate' => $isHost ? str_replace('999999', '__RECORDING_ID__', route('sidang.recordings.finish', [$room->id, 999999])) : null,
        ],
    ];
@endphp
<script id="sidang-room-config" type="application/json">@json($roomConfig)</script>

<!-- Toast Container -->
<div id="sidang-toast-container" class="fixed top-5 right-5 z-50 flex flex-col gap-2 max-w-sm"></div>

<div class="p-4 sm:p-6 lg:p-7 max-w-7xl mx-auto space-y-5">
    <!-- ================= TOP BREADCRUMB & HEADER (SELARAS PORTAL PANDUBHP) ================= -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            @if (! $isGuest)
                <a href="{{ $backUrl }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold shadow-2xs transition">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    <span>Kembali</span>
                </a>
            @endif

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-blue-50 text-[#1d68d8] border border-blue-200 font-mono">
                {{ $room->room_code }}
            </span>

            <!-- Host Active Recording Status Banner -->
            <div id="recording-status-banner" class="hidden items-center gap-2 px-3 py-1.5 rounded-full bg-rose-50 border border-rose-200 text-xs shadow-2xs">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-600 animate-pulse inline-block"></span>
                <span class="font-bold text-rose-700">REC</span>
                <span id="recording-timer-text" class="font-mono font-bold text-rose-900">00:00</span>
                <span id="recording-upload-text" class="hidden md:inline text-[11px] text-rose-700/90">Merekam ke server...</span>
            </div>

            <!-- Indicator for Non-Host Participants When Host Is Recording -->
            <div id="remote-recording-indicator" class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700">
                <span class="w-2 h-2 rounded-full bg-rose-600 animate-pulse"></span>
                <span>Sidang Sedang Direkam</span>
            </div>
        </div>

        @if ($uploadPageUrl)
            <a href="{{ $uploadPageUrl }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-blue-50 hover:border-[#1d68d8] text-xs font-bold text-[#0c2a55] shadow-2xs transition self-start sm:self-center">
                <svg class="w-4 h-4 text-[#1d68d8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h1.5C5.496 19.5 6 18.996 6 18.375m-3.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-1.5A1.125 1.125 0 0118 18.375M20.625 4.5H3.375m17.25 0c.621 0 1.125.504 1.125 1.125M20.625 4.5h-1.5C18.504 4.5 18 5.004 18 5.625m3.75 0v1.5c0 .621-.504 1.125-1.125 1.125M3.375 4.5c-.621 0-1.125.504-1.125 1.125M3.375 4.5h1.5C5.496 4.5 6 5.004 6 5.625m-3.75 0v1.5c0 .621.504 1.125 1.125 1.125" />
                </svg>
                <span>Arsip &amp; Rekaman ({{ $recordings->count() }})</span>
            </a>
        @endif
    </div>

    <div>
        <span class="text-[11px] font-bold tracking-widest text-[#1d68d8] uppercase block">
            RUANG SIDANG VIRTUAL · BALAI HARTA PENINGGALAN SURABAYA
        </span>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#0c2a55] tracking-tight">
                Sidang Pembukaan Wasiat · {{ $permohonan->nomor_permohonan }}
            </h1>
            <span class="text-xs text-gray-500 font-medium">
                Pewasiat: <strong class="text-gray-800">{{ $permohonan->pewasiat?->nama_lengkap ?? '-' }}</strong>
                @if ($permohonan->jadwal_pembukaan)
                    · {{ $permohonan->jadwal_pembukaan->copy()->locale('id')->translatedFormat('l, d F Y') }}, {{ $permohonan->jadwal_pembukaan->format('H.i') }} WIB
                @endif
            </span>
        </div>
    </div>

    <!-- ================= PHASE 1: PRE-JOIN LOBBY (LIGHT PORTAL CARD) ================= -->
    <section id="sidang-lobby-view" class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-5 sm:p-7">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Camera Preview Card -->
            <div class="lg:col-span-7 space-y-3">
                <div class="relative rounded-2xl overflow-hidden bg-[#081b38] border border-slate-200 shadow-sm aspect-video flex items-center justify-center">
                    <video id="lobby-local-video" autoplay muted playsinline class="w-full h-full object-cover"></video>
                    <div id="lobby-local-avatar" class="absolute inset-0 flex flex-col items-center justify-center bg-gradient-to-br from-[#0b2e66] to-[#081b38] hidden">
                        <div class="w-20 h-20 rounded-full bg-white/15 border-2 border-blue-300/60 text-white font-extrabold text-2xl flex items-center justify-center shadow-md">
                            {{ \App\Services\BhpSurabayaReferenceService::initials($displayName) }}
                        </div>
                        <p class="text-xs text-blue-100 mt-3 font-medium">Kamera Nonaktif</p>
                    </div>

                    <div class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-[#081b38]/75 backdrop-blur-xs text-white text-[11px] font-semibold">
                        Pratinjau Kamera · {{ $displayName }}
                    </div>

                    <!-- Preview Mic & Cam Buttons -->
                    <div class="absolute bottom-4 left-1/2 -translate-x-1/2 flex items-center gap-3">
                        <button type="button" id="lobby-toggle-mic"
                                class="w-11 h-11 rounded-full bg-white/95 hover:bg-white text-[#0c2a55] border border-gray-200 flex items-center justify-center shadow-lg transition cursor-pointer"
                                title="Aktifkan / Matikan Mikrofon">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z" />
                            </svg>
                        </button>
                        <button type="button" id="lobby-toggle-cam"
                                class="w-11 h-11 rounded-full bg-white/95 hover:bg-white text-[#0c2a55] border border-gray-200 flex items-center justify-center shadow-lg transition cursor-pointer"
                                title="Aktifkan / Matikan Kamera">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div id="lobby-media-warning" class="hidden p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs leading-relaxed"></div>
            </div>

            <!-- Right: Ready To Join Panel -->
            <div class="lg:col-span-5 rounded-2xl bg-slate-50/80 border border-slate-200/80 p-5 sm:p-6 space-y-5">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-[#1d68d8] border border-blue-200">
                        {{ $roleLabel }}
                    </span>
                    <h2 class="text-lg sm:text-xl font-extrabold text-[#0c2a55] mt-2.5">
                        Siap Bergabung, {{ $displayName }}?
                    </h2>
                    <p class="text-xs text-gray-500 mt-1 leading-relaxed">
                        Sidang Pembukaan Wasiat Tertutup berlangsung langsung di portal PanduBHP tanpa perlu aplikasi atau akun Zoom.
                    </p>
                </div>

                <div class="rounded-2xl bg-white border border-gray-200/80 p-4 text-xs space-y-2">
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-500">Kode Ruang</span>
                        <span class="font-mono font-bold text-[#0c2a55]">{{ $room->room_code }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-500">Status Ruang</span>
                        <span class="font-bold {{ $room->status === 'selesai' ? 'text-rose-600' : 'text-emerald-700' }}">
                            {{ $room->status === 'selesai' ? 'Telah Diakhiri' : ($room->status === 'berlangsung' ? 'Sedang Berlangsung' : 'Siap Dimulai') }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-500">Perekaman Server</span>
                        <span class="font-semibold text-gray-800">{{ $isHost ? 'Tersedia (Host BHP)' : 'Dikendalikan Host BHP' }}</span>
                    </div>
                </div>

                @if ($room->status === 'selesai')
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-3">
                        <p class="font-semibold">Sesi ruang sidang ini telah diakhiri oleh Host.</p>
                        @if ($isHost && ! $permohonan->dokumen_terkunci)
                            <button type="button" id="btn-reopen-room"
                                    class="w-full py-2.5 px-4 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                                Buka Kembali Ruang Sidang
                            </button>
                        @endif
                    </div>
                @else
                    <button type="button" id="btn-join-room"
                            class="w-full py-3 px-5 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-sm font-bold shadow-sm transition cursor-pointer">
                        Masuk Ruang Sidang Sekarang
                    </button>
                @endif

                @if ($isHost && $guestUrl)
                    <div class="pt-4 border-t border-gray-200/80 space-y-2">
                        <p class="text-xs font-bold text-[#0c2a55]">Link Undangan Tamu (Saksi / Ahli Waris)</p>
                        <p class="text-[11px] text-gray-500 leading-relaxed">
                            Bagikan link ini agar Saksi atau Ahli Waris dapat langsung masuk tanpa membuat akun PanduBHP.
                        </p>
                        <div class="flex items-center gap-2">
                            <input type="text" readonly value="{{ $guestUrl }}"
                                   onclick="this.select()"
                                   class="flex-1 px-3 py-2 rounded-xl bg-white border border-gray-200 text-[11px] font-mono text-[#1d68d8]">
                            <button type="button"
                                    onclick="navigator.clipboard.writeText(@js($guestUrl)); this.textContent='Tersalin!'; setTimeout(() => this.textContent='Salin', 1800);"
                                    class="px-3.5 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 border border-blue-200 text-xs font-bold text-[#1d68d8] transition cursor-pointer shrink-0">
                                Salin
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <!-- ================= PHASE 2: ACTIVE VIDEO STUDIO (CONTAINED WHITE CARD FRAME) ================= -->
    <section id="sidang-room-view" class="hidden bg-white rounded-3xl border border-gray-200/80 shadow-xs overflow-hidden flex flex-col h-[calc(100vh-11.5rem)] min-h-[540px]">
        <div class="flex-1 min-h-0 flex overflow-hidden">
            <!-- Video Grid Stage -->
            <div class="flex-1 min-w-0 overflow-y-auto bg-slate-100/85 p-4 sm:p-5 flex items-center justify-center">
                <div id="sidang-video-grid" class="w-full grid grid-cols-1 max-w-4xl mx-auto gap-4"></div>
            </div>

            <!-- Collapsible Side Drawer (Peserta, Chat, Link Tamu, Rekaman) -->
            <aside id="sidang-side-drawer" class="hidden w-80 sm:w-96 shrink-0 bg-white border-l border-gray-200 flex flex-col">
                <div class="p-3 border-b border-gray-200 flex items-center justify-between gap-2 bg-slate-50/70">
                    <div class="flex items-center gap-1 flex-wrap">
                        <button type="button" data-drawer-tab="participants"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-[#0c2a55] text-white cursor-pointer transition">
                            Peserta (<span id="participant-count-badge">1</span>)
                        </button>
                        <button type="button" data-drawer-tab="chat"
                                class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-gray-600 hover:bg-gray-200/70 cursor-pointer transition">
                            Chat
                        </button>
                        @if ($isHost)
                            <button type="button" data-drawer-tab="invite"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-gray-600 hover:bg-gray-200/70 cursor-pointer transition">
                                Tamu
                            </button>
                        @endif
                        @if ($canViewRecordings)
                            <button type="button" data-drawer-tab="recordings"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-gray-600 hover:bg-gray-200/70 cursor-pointer transition">
                                Rekaman
                            </button>
                        @endif
                    </div>

                    <button type="button" id="btn-close-drawer" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Tab 1: Peserta -->
                <div data-drawer-panel="participants" class="flex-1 overflow-y-auto p-3.5 space-y-2">
                    <div id="sidang-participants-list" class="space-y-2"></div>
                </div>

                <!-- Tab 2: Chat -->
                <div data-drawer-panel="chat" class="hidden flex-1 flex flex-col min-h-0">
                    <div id="sidang-chat-list" class="flex-1 overflow-y-auto p-3.5 space-y-3 bg-slate-50/40"></div>
                    <form id="sidang-chat-form" class="p-3 border-t border-gray-200 bg-white flex items-center gap-2">
                        <input id="sidang-chat-input" type="text" maxlength="1000" placeholder="Tulis pesan sidang..."
                               class="flex-1 px-3 py-2 rounded-xl bg-gray-50 border border-gray-200 text-xs text-gray-800 placeholder-gray-400 focus:bg-white focus:border-[#1d68d8] focus:ring-2 focus:ring-[#1d68d8]/20 focus:outline-none">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#1d68d8] hover:bg-blue-700 text-white text-xs font-bold transition cursor-pointer">
                            Kirim
                        </button>
                    </form>
                </div>

                <!-- Tab 3: Link Tamu (Host Only) -->
                @if ($isHost && $guestUrl)
                    <div data-drawer-panel="invite" class="hidden flex-1 overflow-y-auto p-4 space-y-4 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-[#0c2a55]">Link Undangan Saksi / Ahli Waris</span>
                            <span id="guest-link-status-badge"
                                  class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $room->guest_access_enabled ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                {{ $room->guest_access_enabled ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <p class="text-gray-500 leading-relaxed">
                            Bagikan tautan ini kepada Saksi atau Ahli Waris agar dapat bergabung tanpa membuat akun PanduBHP. Tamu tidak dapat merekam atau menonton arsip rekaman.
                        </p>

                        <input id="guest-link-input" type="text" readonly value="{{ $guestUrl }}"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-gray-200 font-mono text-[11px] text-[#1d68d8]">

                        <div class="grid grid-cols-1 gap-2">
                            <button type="button" id="btn-copy-guest-link"
                                    class="w-full py-2.5 px-3 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white font-bold transition cursor-pointer">
                                Salin Link Tamu
                            </button>
                            <button type="button" id="btn-toggle-guest-link"
                                    class="w-full py-2 px-3 rounded-xl bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 font-semibold transition cursor-pointer">
                                Aktifkan / Nonaktifkan Link
                            </button>
                            <button type="button" id="btn-regen-guest-link"
                                    class="w-full py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-semibold transition cursor-pointer">
                                Reset Token Link (Cabut Link Lama)
                            </button>
                        </div>
                    </div>
                @endif

                <!-- Tab 4: Rekaman Tersimpan (BHP Staff Only) -->
                @if ($canViewRecordings)
                    <div data-drawer-panel="recordings" class="hidden flex-1 overflow-y-auto p-4 space-y-3">
                        <p class="text-[11px] text-gray-500 leading-relaxed">
                            Seluruh rekaman video sidang tersimpan otomatis di penyimpanan privat BHP Surabaya dan tampil di halaman arsip Kurator Madya.
                        </p>
                        <div id="sidang-recordings-list" class="space-y-2.5">
                            @forelse ($recordings as $rec)
                                <div class="p-3 rounded-xl bg-slate-50 border border-gray-200 space-y-2">
                                    <p class="text-xs font-bold text-gray-900 leading-snug">{{ $rec->title }}</p>
                                    <p class="text-[11px] text-gray-500">
                                        Durasi {{ $rec->formatted_duration }} · {{ $rec->formatted_file_size }}
                                    </p>
                                    <div class="flex items-center gap-2 pt-1">
                                        <a href="{{ route('secure.sidang-recording.stream', $rec->id) }}" target="_blank"
                                           class="px-2.5 py-1 rounded-lg bg-[#1d68d8] hover:bg-blue-700 text-white text-[11px] font-bold">
                                            Putar
                                        </a>
                                        <a href="{{ route('secure.sidang-recording.download', $rec->id) }}"
                                           class="px-2.5 py-1 rounded-lg bg-white hover:bg-gray-100 border border-gray-200 text-gray-700 text-[11px] font-semibold">
                                            Unduh
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <p data-empty-recordings class="text-xs text-gray-400 text-center py-6">
                                    Belum ada rekaman tersimpan pada sidang ini.
                                </p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </aside>
        </div>

        <!-- Bottom Clean Light Control Bar -->
        <div class="shrink-0 bg-white border-t border-gray-200 px-4 py-3 flex flex-wrap items-center justify-center gap-2 sm:gap-3">
            <button type="button" id="ctrl-toggle-mic"
                    class="flex flex-col items-center justify-center gap-1 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 transition cursor-pointer min-w-[66px]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z" />
                </svg>
                <span class="text-[10px] font-bold">Mikrofon</span>
            </button>

            <button type="button" id="ctrl-toggle-cam"
                    class="flex flex-col items-center justify-center gap-1 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 transition cursor-pointer min-w-[66px]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                </svg>
                <span class="text-[10px] font-bold">Kamera</span>
            </button>

            <button type="button" id="ctrl-toggle-screen"
                    class="hidden sm:flex flex-col items-center justify-center gap-1 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 transition cursor-pointer min-w-[78px]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25" />
                </svg>
                <span class="text-[10px] font-bold">Bagikan Layar</span>
            </button>

            @if ($isHost)
                <button type="button" id="ctrl-toggle-record"
                        @disabled($permohonan->dokumen_terkunci)
                        class="flex flex-col items-center justify-center gap-1 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 transition cursor-pointer min-w-[78px] disabled:opacity-40 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4 text-rose-600" fill="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="6" />
                    </svg>
                    <span id="ctrl-record-label" class="text-[10px] font-bold">Rekam</span>
                </button>
            @endif

            <button type="button" id="ctrl-toggle-drawer"
                    class="relative flex flex-col items-center justify-center gap-1 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 transition cursor-pointer min-w-[68px]">
                <span id="chat-unread-badge" class="hidden absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold flex items-center justify-center shadow-xs">0</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                </svg>
                <span class="text-[10px] font-bold">Panel</span>
            </button>

            <div class="w-px h-8 bg-gray-200 mx-1 hidden sm:block"></div>

            <button type="button" id="ctrl-leave-room"
                    class="flex flex-col items-center justify-center gap-1 px-4 py-2 rounded-xl bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                </svg>
                <span class="text-[10px] font-bold">Keluar</span>
            </button>

            @if ($isHost)
                <button type="button" id="ctrl-end-room"
                        class="flex flex-col items-center justify-center gap-1 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span class="text-[10px] font-bold">Akhiri Sidang</span>
                </button>
            @endif
        </div>
    </section>
</div>

<!-- Room Ended Overlay (Light Modal Card Selaras PanduBHP) -->
<div id="sidang-ended-overlay" class="hidden fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="max-w-md w-full rounded-3xl bg-white border border-gray-200 p-6 sm:p-7 text-center space-y-4 shadow-2xl">
        <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center mx-auto">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <h3 class="text-lg font-extrabold text-[#0c2a55]">Sesi Sidang Virtual Berakhir</h3>
        <p id="sidang-ended-message" class="text-xs text-gray-500 leading-relaxed">
            Ruang sidang telah diakhiri.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-2 pt-2">
            @if ($uploadPageUrl)
                <a href="{{ $uploadPageUrl }}"
                   class="px-4 py-2.5 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-xs font-bold shadow-xs transition">
                    Lihat Rekaman &amp; Arsip Sidang
                </a>
            @endif
            <a href="{{ $backUrl }}"
               class="px-4 py-2.5 rounded-xl bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 text-xs font-semibold transition">
                Kembali ke Portal
            </a>
        </div>
    </div>
</div>
