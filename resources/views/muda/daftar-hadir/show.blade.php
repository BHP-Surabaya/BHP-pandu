<x-portal-layout>
    <x-slot:title>
        Daftar Hadir Pembukaan Wasiat - {{ $jadwalData['nomor_layanan'] }}
    </x-slot:title>

    @push('styles')
        <style>
            @media print {
                .no-print {
                    display: none !important;
                }
                #daftar-hadir-sheet {
                    border: none !important;
                    box-shadow: none !important;
                    padding: 0 !important;
                    margin: 0 !important;
                    max-width: 100% !important;
                }
            }
            @page {
                size: A4 portrait;
                margin: 1.4cm;
            }
        </style>
    @endpush

    <div class="p-4 sm:p-6 lg:p-8 max-w-5xl mx-auto space-y-6">

        <!-- Header -->
        <div class="no-print space-y-3">
            <a href="{{ route('muda.dashboard', ['tab' => 'daftar_hadir']) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold shadow-2xs transition">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Buat Daftar Hadir</span>
            </a>

            <div>
                <span class="text-[11px] font-bold tracking-widest text-[#1d68d8] uppercase block">
                    BUAT DAFTAR HADIR
                </span>
                <div class="flex flex-wrap items-center gap-3 mt-1">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0c2a55] tracking-tight">
                        Daftar Hadir Pembukaan dan Pembacaan Wasiat
                    </h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#1d68d8] border border-blue-200">
                        {{ $jadwalData['nomor_register_pembukaan'] }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-gray-600 mt-1">
                    a.n. <strong>{{ $namaPewasiat }}</strong> · Pemohon: <strong>{{ $jadwalData['nama_pemohon'] }}</strong> ·
                    @if ($selectedKuasa)
                        Kuasa BHP: <strong>{{ $selectedKuasa['nama'] }}</strong>
                    @else
                        Hadir Langsung: <strong>{{ $kepalaBhp['nama'] }}</strong> (Kepala BHP Surabaya)
                    @endif
                </p>
            </div>
        </div>

        <!-- Preview Card -->
        <div class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-5 sm:p-7 space-y-5">
            <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-100">
                <div>
                    <h2 class="text-base font-bold text-gray-900">
                        Pratinjau Daftar Hadir Pembukaan dan Pembacaan Wasiat a.n. {{ $namaPewasiat }}
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Data Kepala BHP Surabaya / Kuasa, Pemohon (Notaris), dan Ahli Waris diisi otomatis oleh sistem. Kolom Saksi disiapkan untuk diisi manual langsung di kertas.
                    </p>
                </div>

                <button type="button"
                        onclick="window.print()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-xs font-bold shadow-xs transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24-1.076-.672-2.13-1.27-3.086m0 0A10.02 10.02 0 0112 4.5c4.76 0 8.746 3.324 9.77 7.784M12 4.5v15m0 0l-3-3m3 3l3-3" />
                    </svg>
                    <span>Print Daftar Hadir</span>
                </button>
            </div>

            <!-- Printable Attendance Document -->
            <article id="daftar-hadir-sheet" class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 font-serif text-[12.5px] leading-[1.6] text-slate-950 space-y-5">
                @include('muda.partials.kop-surat')

                <div class="text-center font-sans pt-1">
                    <h3 class="text-[14px] font-extrabold uppercase tracking-wide">
                        DAFTAR HADIR PEMBUKAAN DAN PEMBACAAN WASIAT
                    </h3>
                    <p class="text-[13px] font-bold mt-0.5">a.n. {{ $namaPewasiat }}</p>
                </div>

                <table class="w-full border-collapse text-[12.5px]">
                    <tbody>
                        <tr>
                            <td class="w-40 py-0.5">Nomor Layanan</td>
                            <td class="w-4 py-0.5">:</td>
                            <td class="py-0.5 font-semibold">{{ $jadwalData['nomor_register_pembukaan'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-0.5">Jadwal Pelaksanaan</td>
                            <td class="py-0.5">:</td>
                            <td class="py-0.5 font-semibold">{{ $jadwalPelaksanaan }}</td>
                        </tr>
                        <tr class="align-top">
                            <td class="py-0.5">Tempat</td>
                            <td class="py-0.5">:</td>
                            <td class="py-0.5">{{ $tempatPelaksanaan }}</td>
                        </tr>
                    </tbody>
                </table>

                <table class="w-full border border-slate-900 border-collapse text-[12px]">
                    <thead>
                        <tr class="bg-slate-50 font-sans text-[11.5px]">
                            <th class="border border-slate-900 py-2.5 px-3 w-20 text-center font-bold uppercase">NO. URUT</th>
                            <th class="border border-slate-900 py-2.5 px-3 text-center font-bold uppercase">NAMA DAN JABATAN</th>
                            <th class="border border-slate-900 py-2.5 px-3 w-64 text-center font-bold uppercase">TANDA TANGAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesertaRows as $peserta)
                            @php
                                $noUrut = $loop->iteration;
                                $isOdd = $noUrut % 2 === 1;
                            @endphp
                            <tr>
                                <td class="border border-slate-900 py-3.5 px-3 text-center align-top font-semibold">{{ $noUrut }}.</td>
                                <td class="border border-slate-900 py-3 px-3 align-top">
                                    <p class="font-bold text-slate-950">{{ $peserta['nama'] }}</p>
                                    <p class="text-[11.5px] text-slate-700">{{ $peserta['sub_baris_1'] }}</p>
                                    @if (!empty($peserta['sub_baris_2']))
                                        <p class="text-[11px] text-slate-600">{{ $peserta['sub_baris_2'] }}</p>
                                    @endif
                                </td>
                                <td class="border border-slate-900 py-3.5 px-4 align-middle {{ $isOdd ? 'text-left' : 'text-right' }}">
                                    <span class="font-mono text-[11.5px]">{{ $noUrut }}. ....................</span>
                                </td>
                            </tr>
                        @endforeach

                        <!-- SAKSI Sub-header -->
                        <tr>
                            <td colspan="3" class="border border-slate-900 bg-slate-100 py-2 px-3 font-sans text-[11.5px] font-bold uppercase tracking-wider">
                                SAKSI
                            </td>
                        </tr>

                        <tr>
                            <td class="border border-slate-900 py-4 px-3 text-center align-top font-semibold">1.</td>
                            <td class="border border-slate-900 py-3.5 px-3 align-top space-y-1.5">
                                <p>Nama &nbsp;&nbsp;&nbsp;: ........................................................</p>
                                <p>Jabatan : ........................................................</p>
                            </td>
                            <td class="border border-slate-900 py-4 px-4 align-middle text-left">
                                <span class="font-mono text-[11.5px]">1. ....................</span>
                            </td>
                        </tr>

                        <tr>
                            <td class="border border-slate-900 py-4 px-3 text-center align-top font-semibold">2.</td>
                            <td class="border border-slate-900 py-3.5 px-3 align-top space-y-1.5">
                                <p>Nama &nbsp;&nbsp;&nbsp;: ........................................................</p>
                                <p>Jabatan : ........................................................</p>
                            </td>
                            <td class="border border-slate-900 py-4 px-4 align-middle text-right">
                                <span class="font-mono text-[11.5px]">2. ....................</span>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="pt-4 flex justify-end">
                    <div class="w-72 text-center space-y-1">
                        <p>{{ $kotaTandaTangan }}, .... ...................... {{ now()->format('Y') }}</p>
                        <p class="font-bold">Kepala Balai Harta Peninggalan Surabaya</p>
                        <div class="h-16"></div>
                        <p class="font-bold underline underline-offset-4">{{ $kepalaBhp['nama'] }}</p>
                    </div>
                </div>
            </article>

            <div class="no-print flex items-center justify-between pt-3 border-t border-gray-100">
                <a href="{{ route('muda.dashboard', ['tab' => 'daftar_hadir']) }}"
                   class="px-4 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700">
                    &lt; Kembali ke Buat Daftar Hadir
                </a>

                <button type="button"
                        onclick="window.print()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0c2a55] hover:bg-[#103873] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    <span>Print Daftar Hadir</span>
                </button>
            </div>
        </div>

    </div>
</x-portal-layout>
