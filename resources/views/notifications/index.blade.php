<x-portal-layout>
    <x-slot:title>
        Notifikasi Akun - PanduBHP
    </x-slot:title>

    <div class="mx-auto max-w-4xl space-y-5 p-4 sm:p-6 lg:p-8">
        <div class="border-b border-gray-200 pb-4">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#0c2a55]">Notifikasi Akun</h1>
            <p class="mt-1 text-sm text-gray-500">Peringatan dan informasi yang dikirim langsung ke akun Anda.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">{{ session('status') }}</div>
        @endif

        <div class="space-y-3">
            @forelse ($notifications as $notification)
                @php($data = $notification->data ?? [])
                <article class="rounded-2xl border p-4 shadow-sm sm:p-5 {{ $notification->read_at ? 'border-gray-200 bg-white' : 'border-amber-300 bg-amber-50/70' }}">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm font-bold text-[#0c2a55]">{{ $data['title'] ?? 'Notifikasi' }}</h2>
                                @unless ($notification->read_at)
                                    <span class="rounded-full bg-amber-200 px-2 py-0.5 text-[10px] font-bold text-amber-950">Baru</span>
                                @endunless
                            </div>
                            <p class="mt-2 text-sm leading-relaxed text-gray-700">{{ $data['message'] ?? 'Anda menerima notifikasi baru.' }}</p>
                            @if (! empty($data['reason']))
                                <p class="mt-2 text-xs font-semibold text-amber-900">Jenis peringatan: {{ $data['reason'] }}</p>
                            @endif
                            <p class="mt-3 text-[11px] text-gray-500">
                                Dikirim oleh {{ $data['sender_name'] ?? 'Administrator' }}
                                @if ($notification->created_at)
                                    · {{ $notification->created_at->format('d/m/Y H:i') }}
                                @endif
                            </p>
                        </div>
                        @unless ($notification->read_at)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-[#0c2a55] hover:bg-gray-100">Tandai sudah dibaca</button>
                            </form>
                        @endunless
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500">Belum ada notifikasi untuk akun Anda.</div>
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <div>{{ $notifications->links() }}</div>
        @endif
    </div>
</x-portal-layout>
