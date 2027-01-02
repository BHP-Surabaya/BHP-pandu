<x-guest-layout :full-bleed="true">
    <div class="relative min-h-screen w-full flex flex-col justify-between overflow-x-hidden bg-slate-950 py-6 px-4 sm:px-8">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
             style="background-image: url('{{ asset('images/bg-gedung-bhp-clean.jpg') }}');">
        </div>
        <div class="absolute inset-0 bg-gradient-to-b lg:bg-gradient-to-r from-slate-950/90 via-slate-950/60 to-slate-950/90 backdrop-blur-[1px]"></div>

        <div class="relative z-10 w-full max-w-lg mx-auto my-auto"
             x-data="{
                 copied: false,
                 copySecret() {
                     navigator.clipboard.writeText(@js($secret));
                     this.copied = true;
                     setTimeout(() => this.copied = false, 2000);
                 }
             }">
            <div class="backdrop-blur-2xl bg-slate-900/80 border border-white/25 rounded-2xl sm:rounded-[28px] p-6 sm:p-8 shadow-[0_25px_60px_rgba(0,0,0,0.6)]">
                <div class="flex flex-col items-center text-center mb-5">
                    <div class="w-14 h-14 rounded-2xl border border-white/25 bg-amber-500/20 flex items-center justify-center text-amber-300 mb-3 shadow-inner">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 14.625h2.25v2.25H13.5v-2.25zm4.5 0h2.25v2.25H18v-2.25zm-2.25 2.25H18v2.25h-2.25v-2.25zm-2.25 2.25h2.25v2.25H13.5v-2.25zm4.5 0h2.25v2.25H18v-2.25z" />
                        </svg>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                        Setup Google Authenticator
                    </h2>
                    <p class="text-xs sm:text-sm text-white/80 mt-1.5">
                        Akun <span class="font-semibold text-sky-300">{{ $user->email }}</span> belum mengaktifkan Google Authenticator. Aktifkan terlebih dahulu untuk melanjutkan login.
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

                <div class="bg-slate-800/70 border border-white/15 rounded-2xl p-4 mb-5 space-y-4">
                    <ol class="text-xs text-white/85 space-y-1.5 list-decimal list-inside">
                        <li>Buka aplikasi <strong class="text-white">Google Authenticator</strong> di ponsel Anda.</li>
                        <li>Pilih <strong class="text-white">+ (Tambah)</strong> lalu pindai QR Code di bawah atau masukkan kode rahasia secara manual.</li>
                        <li>Masukkan 6 digit kode yang muncul untuk menyelesaikan aktivasi.</li>
                    </ol>

                    <div class="flex flex-col items-center justify-center bg-white rounded-xl p-3 mx-auto w-fit shadow-md">
                        <div class="w-48 h-48 flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                            {!! $qrSvg !!}
                        </div>
                    </div>

                    <div>
                        <p class="text-[11px] text-white/70 mb-1 text-center">Atau masukkan kode rahasia manual:</p>
                        <div class="flex items-center justify-between gap-2 bg-slate-900/90 border border-white/15 rounded-xl px-3 py-2">
                            <code class="text-xs sm:text-sm font-mono tracking-widest text-sky-300 select-all">{{ $secret }}</code>
                            <button type="button"
                                    @click="copySecret()"
                                    class="px-2.5 py-1 text-[11px] font-semibold rounded-lg bg-white/10 hover:bg-white/20 text-white transition cursor-pointer shrink-0">
                                <span x-show="!copied">Salin</span>
                                <span x-show="copied" x-cloak class="text-emerald-300">Tersalin!</span>
                            </button>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('two-factor.setup.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="code" class="block text-xs font-medium text-white/90 mb-1.5">
                            Masukkan 6 Digit Kode Verifikasi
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
                        Aktifkan &amp; Masuk ke Akun
                    </button>
                </form>

                <form method="POST" action="{{ route('two-factor.cancel') }}" class="mt-4 text-center">
                    @csrf
                    <button type="submit"
                            class="text-xs text-white/75 hover:text-white underline underline-offset-2 transition cursor-pointer">
                        Batalkan &amp; Kembali ke Login
                    </button>
                </form>
            </div>
        </div>

        <div class="relative z-10 text-center text-[11px] text-white/60 mt-4">
            &copy; {{ date('Y') }} Balai Harta Peninggalan Surabaya
        </div>
    </div>
</x-guest-layout>
