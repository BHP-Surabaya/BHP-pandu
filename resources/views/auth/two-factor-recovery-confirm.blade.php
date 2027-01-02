<x-guest-layout :full-bleed="true">
    <div class="relative min-h-screen w-full flex flex-col justify-between overflow-x-hidden bg-slate-950 py-4 sm:py-6 px-4 sm:px-8">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
             style="background-image: url('{{ asset('images/bg-gedung-bhp-clean.jpg') }}');">
        </div>
        <div class="absolute inset-0 bg-gradient-to-b lg:bg-gradient-to-r from-slate-950/90 via-slate-950/55 to-slate-950/90 backdrop-blur-[1px]"></div>

        <div class="relative z-10 w-full max-w-md mx-auto my-auto">
            <div class="backdrop-blur-2xl bg-slate-900/80 border border-white/25 rounded-2xl sm:rounded-[28px] p-6 sm:p-8 shadow-[0_25px_60px_rgba(0,0,0,0.6)]">
                <div class="flex flex-col items-center text-center mb-6">
                    <div class="w-14 h-14 rounded-2xl border border-amber-400/35 bg-amber-500/20 flex items-center justify-center text-amber-300 mb-3 shadow-inner">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                        Konfirmasi Reset MFA
                    </h2>
                    <p class="text-xs sm:text-sm text-white/80 mt-1.5">
                        Masukkan kata sandi akun <span class="font-semibold text-sky-300">{{ $user->email }}</span> untuk mereset Google Authenticator lama dan memindai QR Code baru.
                    </p>
                </div>

                @if (session('error'))
                    <div class="mb-4 text-xs font-medium text-red-100 bg-red-950/80 p-3 rounded-xl border border-red-400/40 flex items-center gap-2">
                        <svg class="w-4 h-4 text-red-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <div class="mb-5 p-3.5 rounded-xl bg-amber-950/45 border border-amber-400/30 text-xs text-amber-100/90 leading-relaxed">
                    Setelah dikonfirmasi, perangkat Google Authenticator lama tidak akan berlaku lagi dan Anda akan langsung diarahkan untuk memindai QR Code baru.
                </div>

                <form method="POST" action="{{ $confirmActionUrl }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="password" class="block text-xs font-medium text-white/90 mb-1.5">
                            Kata Sandi Akun
                        </label>
                        <input id="password"
                               name="password"
                               type="password"
                               autocomplete="current-password"
                               required
                               autofocus
                               placeholder="Masukkan kata sandi Anda"
                               class="w-full px-4 py-3 bg-slate-800/80 hover:bg-slate-800 focus:bg-slate-900 text-white text-sm placeholder:text-slate-400 rounded-xl border border-white/20 focus:border-[#0066d6] focus:outline-none focus:ring-2 focus:ring-[#0066d6]/50 shadow-inner transition @error('password') border-red-400 ring-2 ring-red-400/40 @enderror" />
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-100 bg-red-950/70 py-1.5 px-3 rounded-lg border border-red-400/40 font-medium flex items-center gap-1.5">
                                <svg class="w-4 h-4 flex-shrink-0 text-red-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="w-full py-3 px-4 bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-sm rounded-xl shadow-lg shadow-amber-500/25 transition cursor-pointer">
                        Konfirmasi Reset &amp; Atur Ulang MFA
                    </button>
                </form>

                <div class="mt-4 text-center">
                    <a href="{{ route('login') }}"
                       class="text-xs text-white/75 hover:text-white underline underline-offset-2 transition">
                        Batalkan &amp; Kembali ke Login
                    </a>
                </div>
            </div>
        </div>

        <div class="relative z-10 text-center text-[11px] text-white/60 mt-4">
            &copy; {{ date('Y') }} Balai Harta Peninggalan Surabaya
        </div>
    </div>
</x-guest-layout>
