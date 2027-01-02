<x-guest-layout :full-bleed="true">
    <div class="relative min-h-screen w-full flex flex-col justify-between overflow-x-hidden bg-slate-950 py-4 sm:py-6 px-4 sm:px-8">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
             style="background-image: url('{{ asset('images/bg-gedung-bhp-clean.jpg') }}');">
        </div>
        <div class="absolute inset-0 bg-gradient-to-b lg:bg-gradient-to-r from-slate-950/90 via-slate-950/55 to-slate-950/90 backdrop-blur-[1px]"></div>

        <div class="relative z-10 w-full max-w-md mx-auto my-auto">
            <div class="backdrop-blur-2xl bg-slate-900/80 border border-white/25 rounded-2xl sm:rounded-[28px] p-6 sm:p-8 shadow-[0_25px_60px_rgba(0,0,0,0.6)]">
                <div class="flex flex-col items-center text-center mb-6">
                    <div class="w-14 h-14 rounded-2xl border border-white/25 bg-[#0066d6]/25 flex items-center justify-center text-white mb-3 shadow-inner">
                        <svg class="w-7 h-7 text-sky-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                        Verifikasi Google Authenticator
                    </h2>
                    <p class="text-xs sm:text-sm text-white/80 mt-1.5">
                        Masukkan 6 digit kode dari aplikasi Google Authenticator untuk akun
                        <span class="font-semibold text-sky-300">{{ $user->email }}</span>.
                    </p>
                </div>

                @if (session('status'))
                    <div class="mb-4 text-xs font-medium text-emerald-100 bg-emerald-950/80 p-3 rounded-xl border border-emerald-400/40 flex items-start gap-2">
                        <svg class="w-4 h-4 text-emerald-300 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4 text-xs font-medium text-red-100 bg-red-950/80 p-3 rounded-xl border border-red-400/40 flex items-center gap-2">
                        <svg class="w-4 h-4 text-red-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('two-factor.challenge.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="code" class="block text-xs font-medium text-white/90 mb-1.5">
                            Kode OTP (6 Digit)
                        </label>
                        <input id="code"
                               name="code"
                               type="text"
                               inputmode="numeric"
                               pattern="[0-9]{6}"
                               maxlength="6"
                               autocomplete="one-time-code"
                               required
                               autofocus
                               placeholder="000000"
                               class="w-full px-4 py-3 bg-slate-800/80 hover:bg-slate-800 focus:bg-slate-900 text-white text-center text-2xl tracking-[0.5em] font-mono placeholder:text-slate-500 rounded-xl border border-white/20 focus:border-[#0066d6] focus:outline-none focus:ring-2 focus:ring-[#0066d6]/50 shadow-inner transition @error('code') border-red-400 ring-2 ring-red-400/40 @enderror" />
                        @error('code')
                            <p class="mt-1.5 text-xs text-red-100 bg-red-950/70 py-1.5 px-3 rounded-lg border border-red-400/40 font-medium flex items-center gap-1.5">
                                <svg class="w-4 h-4 flex-shrink-0 text-red-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="w-full py-3 px-4 bg-[#0066d6] hover:bg-[#0055b8] text-white font-bold text-sm rounded-xl shadow-lg shadow-[#0066d6]/30 transition cursor-pointer">
                        Verifikasi &amp; Masuk
                    </button>
                </form>

                <div class="mt-5 pt-4 border-t border-white/15" x-data="{ openReset: false }">
                    <button type="button"
                            @click="openReset = !openReset"
                            class="w-full text-center text-xs font-medium text-amber-300 hover:text-amber-200 underline underline-offset-2 transition cursor-pointer">
                        Kehilangan akses Google Authenticator? Reset MFA
                    </button>

                    <div x-show="openReset"
                         x-cloak
                         x-transition
                         class="mt-3 p-3.5 rounded-xl bg-slate-800/80 border border-amber-400/30 text-left space-y-3">
                        <p class="text-xs text-white/85 leading-relaxed">
                            Kami akan mengirimkan tautan reset MFA sekali pakai ke email terdaftar Anda (<span class="font-semibold text-sky-300">{{ $user->email }}</span>) untuk mengatur ulang QR Code Google Authenticator.
                        </p>
                        <form method="POST" action="{{ route('two-factor.recovery.send') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full py-2.5 px-3.5 bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs rounded-xl shadow-md shadow-amber-500/20 transition cursor-pointer">
                                Kirim Tautan Reset MFA ke Email
                            </button>
                        </form>
                    </div>
                </div>

                <form method="POST" action="{{ route('two-factor.cancel') }}" class="mt-4 text-center">
                    @csrf
                    <button type="submit"
                            class="text-xs text-white/75 hover:text-white underline underline-offset-2 transition cursor-pointer">
                        Gunakan akun lain / Kembali ke Login
                    </button>
                </form>
            </div>
        </div>

        <div class="relative z-10 text-center text-[11px] text-white/60 mt-4">
            &copy; {{ date('Y') }} Balai Harta Peninggalan Surabaya
        </div>
    </div>
</x-guest-layout>
