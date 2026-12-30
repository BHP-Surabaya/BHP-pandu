<x-portal-layout>
    <x-slot:title>
        Inbox - PanduBHP
    </x-slot:title>

    @php
        $filter = $filter ?? 'all';
        $counts = $counts ?? [
            'all' => $notifications->total(),
            'unread' => 0,
            'pnbp' => 0,
            'revisi' => 0,
            'selesai' => 0,
        ];
    @endphp

    <div class="mx-auto max-w-5xl space-y-5 p-4 sm:p-6 lg:p-8">
        <!-- Header -->
        <div class="flex flex-col gap-3 border-b border-gray-200 pb-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-widest text-[#1d68d8]">Kotak Masuk &amp; Notifikasi Akun</span>
                <h1 class="mt-0.5 text-2xl font-extrabold tracking-tight text-[#0c2a55]">Inbox</h1>
                <p class="mt-1 text-xs sm:text-sm text-gray-500">
                    Pesan reminder pembayaran PNBP dari Bendahara, reminder revisi berkas, serta pemberitahuan layanan selesai untuk mengunduh dokumen.
                </p>
            </div>

            @if (($counts['unread'] ?? 0) > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-[#0c2a55] shadow-2xs transition hover:bg-gray-50 cursor-pointer">
                        <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <span>Tandai Semua Sudah Dibaca</span>
                    </button>
                </form>
            @endif
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">{{ session('status') }}</div>
        @endif

        <!-- Filter Tabs -->
        <div class="flex flex-wrap items-center gap-2">
            @php
                $tabs = [
                    'all' => ['label' => 'Semua Pesan', 'count' => $counts['all'] ?? 0],
                    'pnbp' => ['label' => 'Reminder PNBP', 'count' => $counts['pnbp'] ?? 0],
                    'revisi' => ['label' => 'Revisi Berkas', 'count' => $counts['revisi'] ?? 0],
                    'selesai' => ['label' => 'Layanan Selesai', 'count' => $counts['selesai'] ?? 0],
                ];
            @endphp
            @foreach ($tabs as $key => $tab)
                <a href="{{ route('notifications.index', $key === 'all' ? [] : ['kategori' => $key]) }}"
                   class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold transition {{ $filter === $key ? 'border-[#1d68d8] bg-[#1d68d8] text-white shadow-xs' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $filter === $key ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Inbox Message List -->
        <div class="space-y-3">
            @forelse ($notifications as $notification)
                @php
                    $data = $notification->data ?? [];
                    $type = $notification->type;

                    [$badgeLabel, $badgeClass, $cardUnreadClass, $iconBgClass] = match ($type) {
                        'pnbp-reminder' => [
                            'Reminder Pembayaran PNBP',
                            'bg-amber-100 text-amber-900 border border-amber-200',
                            'border-amber-300 bg-amber-50/60',
                            'bg-amber-500 text-white',
                        ],
                        'revisi-berkas' => [
                            'Reminder Revisi Berkas',
                            'bg-rose-100 text-rose-900 border border-rose-200',
                            'border-rose-300 bg-rose-50/60',
                            'bg-rose-600 text-white',
                        ],
                        'layanan-selesai' => [
                            'Layanan Selesai',
                            'bg-emerald-100 text-emerald-900 border border-emerald-200',
                            'border-emerald-300 bg-emerald-50/60',
                            'bg-emerald-600 text-white',
                        ],
                        default => [
                            'Peringatan Akun',
                            'bg-slate-100 text-slate-800 border border-slate-200',
                            'border-amber-300 bg-amber-50/70',
                            'bg-[#0c2a55] text-white',
                        ],
                    };
                @endphp
                <article class="rounded-2xl border p-4 shadow-sm sm:p-5 transition {{ $notification->read_at ? 'border-gray-200 bg-white' : $cardUnreadClass }}">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex items-start gap-3.5 flex-1 min-w-0">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-2xs {{ $iconBgClass }}">
                                @if ($type === 'pnbp-reminder')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75" />
                                    </svg>
                                @elseif ($type === 'revisi-berkas')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                    </svg>
                                @elseif ($type === 'layanan-selesai')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                @else
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                    </svg>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $badgeClass }}">
                                        {{ $badgeLabel }}
                                    </span>
                                    @unless ($notification->read_at)
                                        <span class="rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white">Baru</span>
                                    @endunless
                                </div>

                                <h2 class="mt-1.5 text-sm font-bold text-[#0c2a55]">{{ $data['title'] ?? 'Pesan Inbox' }}</h2>
                                <p class="mt-1.5 text-xs sm:text-sm leading-relaxed text-gray-700">{{ $data['message'] ?? 'Anda menerima pesan baru.' }}</p>

                                @if (! empty($data['reason']))
                                    <div class="mt-2.5 rounded-xl border border-gray-200/80 bg-white/90 p-3 text-xs text-gray-700 whitespace-pre-line">
                                        <span class="font-bold text-[#0c2a55] block mb-0.5">
                                            {{ $type === 'revisi-berkas' ? 'Alasan Revisi:' : ($type === 'pnbp-reminder' ? 'Catatan Bendahara:' : 'Jenis peringatan:') }}
                                        </span>
                                        <span>{{ $data['reason'] }}</span>
                                    </div>
                                @endif

                                <p class="mt-3 text-[11px] text-gray-500">
                                    Dikirim oleh <span class="font-semibold text-gray-700">{{ $data['sender_name'] ?? 'Administrator' }}</span>
                                    @if ($notification->created_at)
                                        &middot; {{ $notification->created_at->format('d/m/Y H:i') }} WIB
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap sm:flex-col items-center sm:items-end gap-2 shrink-0">
                            @if (! empty($data['action_url']))
                                <a href="{{ $data['action_url'] }}"
                                   class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3.5 py-2 text-xs font-bold text-white shadow-xs transition {{ $type === 'layanan-selesai' ? 'bg-emerald-600 hover:bg-emerald-700' : ($type === 'revisi-berkas' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-[#0066d6] hover:bg-[#0055b8]') }}">
                                    <span>{{ $data['action_label'] ?? 'Lihat Detail' }}</span>
                                </a>
                            @endif

                            @unless ($notification->read_at)
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-[#0c2a55] hover:bg-gray-100 cursor-pointer">
                                        Tandai sudah dibaca
                                    </button>
                                </form>
                            @endunless
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-gray-200 bg-white p-10 text-center space-y-2">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-[#1d68d8]">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 00-2.15-1.588H6.911a2.25 2.25 0 00-2.15 1.588L2.35 13.177a2.25 2.25 0 00-.1.661z" />
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-gray-700">Inbox masih kosong</p>
                    <p class="text-xs text-gray-500">Belum ada pesan pada kategori ini untuk akun Anda.</p>
                </div>
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <div>{{ $notifications->links() }}</div>
        @endif
    </div>
</x-portal-layout>
