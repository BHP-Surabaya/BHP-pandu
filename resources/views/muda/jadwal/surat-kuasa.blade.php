<x-portal-layout>
    <x-slot:title>
        Surat Kuasa Pembukaan Wasiat - {{ $jadwalData['nomor_layanan'] }}
    </x-slot:title>

    @push('styles')
        <style>
            @media print {
                .no-print {
                    display: none !important;
                }
                #surat-kuasa-sheet {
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

    <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto space-y-6" x-data="{
        nomorSuratKuasa: @js(old('nomor_surat_kuasa', $suratKuasaForm['nomor_surat_kuasa'])),
        namaPewasiat: @js(old('nama_pewasiat', $suratKuasaForm['nama_pewasiat'])),
        hariTanggalPembukaan: @js(old('hari_tanggal_pembukaan', $suratKuasaForm['hari_tanggal_pembukaan'])),
        alamatPelaksanaan: @js(old('alamat_pelaksanaan', $suratKuasaForm['alamat_pelaksanaan'])),
        selectedId: @js(old('penerima_kuasa_id', $suratKuasaForm['penerima_kuasa_id'])),
        pegawaiList: @js($pegawaiList),
        isPrinting: false,
        printMessage: '',
        get selectedPegawai() {
            return this.pegawaiList.find(p => p.id === this.selectedId) || null;
        },
        async handlePrint() {
            if (!this.selectedPegawai || this.isPrinting) return;
            this.isPrinting = true;
            this.printMessage = '';
            try {
                const token = document.querySelector('meta[name=csrf-token]')?.content || '';
                const response = await fetch(@js(route('muda.jadwal.surat-kuasa.store', $permohonan->id)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        nomor_surat_kuasa: this.nomorSuratKuasa,
                        nama_pewasiat: this.namaPewasiat,
                        hari_tanggal_pembukaan: this.hariTanggalPembukaan,
                        alamat_pelaksanaan: this.alamatPelaksanaan,
                        penerima_kuasa_id: this.selectedId,
                        mark_printed: true,
                    }),
                });
                if (response.ok) {
                    this.printMessage = 'Data cetak Surat Kuasa tersimpan.';
                    window.print();
                } else {
                    this.printMessage = 'Gagal menyimpan status cetak Surat Kuasa.';
                }
            } catch (e) {
                window.print();
            } finally {
                this.isPrinting = false;
            }
        }
    }">

        <!-- Header -->
        <div class="no-print space-y-3">
            <a href="{{ route('muda.jadwal.show', $permohonan->id) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold shadow-2xs transition">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Detail Jadwal</span>
            </a>

            <div>
                <span class="text-[11px] font-bold tracking-widest text-[#1d68d8] uppercase block">
                    PEMBUATAN SURAT KUASA
                </span>
                <div class="flex flex-wrap items-center gap-3 mt-1">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0c2a55] tracking-tight">
                        Surat Kuasa Pembukaan Wasiat
                    </h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#1d68d8] border border-blue-200">
                        {{ $jadwalData['nomor_register_pembukaan'] }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Pemohon: {{ $jadwalData['nama_pemohon'] }} · Pemberi Kuasa: <strong>{{ $kepalaBhp['nama'] }}</strong> (Kepala BHP Surabaya)
                </p>
            </div>
        </div>

        @if ($errors->any())
            <div class="no-print p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                <div class="font-bold">Periksa kembali data Surat Kuasa:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('muda.jadwal.surat-kuasa.store', $permohonan->id) }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                <!-- ================= LEFT PANEL: FORM & RADIO TABLE ================= -->
                <div class="no-print xl:col-span-5 bg-white rounded-3xl border border-gray-200/80 shadow-xs p-5 sm:p-6 space-y-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-gray-900">Pilih Penerima Kuasa &amp; Rincian Surat Kuasa</h2>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Pilih pegawai sebagai Penerima Kuasa untuk mengisi identitas pada format Surat Kuasa di bawah ini.
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0"
                              :class="selectedPegawai ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'"
                              x-text="selectedPegawai ? ('Terpilih: ' + selectedPegawai.nama) : 'Belum dipilih'">
                        </span>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Nomor Surat Kuasa</label>
                            <input type="text" name="nomor_surat_kuasa" x-model="nomorSuratKuasa" required
                                   class="w-full rounded-xl border-gray-300 text-xs p-2.5 focus:border-[#1d68d8] focus:ring-[#1d68d8]/20 font-mono">
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Nama Mendiang (Pewasiat)</label>
                            <input type="text" name="nama_pewasiat" x-model="namaPewasiat" required
                                   class="w-full rounded-xl border-gray-300 text-xs p-2.5 focus:border-[#1d68d8] focus:ring-[#1d68d8]/20">
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Hari &amp; Tanggal Pembukaan</label>
                            <input type="text" name="hari_tanggal_pembukaan" x-model="hariTanggalPembukaan" required
                                   class="w-full rounded-xl border-gray-300 text-xs p-2.5 focus:border-[#1d68d8] focus:ring-[#1d68d8]/20">
                        </div>

                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Alamat Pelaksanaan / Kantor Notaris</label>
                            <input type="text" name="alamat_pelaksanaan" x-model="alamatPelaksanaan" required
                                   class="w-full rounded-xl border-gray-300 text-xs p-2.5 focus:border-[#1d68d8] focus:ring-[#1d68d8]/20">
                        </div>
                    </div>

                    <!-- Radio Selection Table -->
                    <div class="overflow-x-auto border border-gray-200 rounded-2xl">
                        <table class="w-full text-left border-collapse text-[11px]">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200 text-gray-500 font-bold uppercase tracking-wider">
                                    <th class="py-2.5 px-2.5 w-10 text-center">Pilih</th>
                                    <th class="py-2.5 px-2.5">NAMA PEGAWAI</th>
                                    <th class="py-2.5 px-2.5">NIK</th>
                                    <th class="py-2.5 px-2.5">TEMPAT/TGL LAHIR</th>
                                    <th class="py-2.5 px-2.5">JABATAN</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($pegawaiList as $pegawai)
                                    <tr @click="selectedId = @js($pegawai['id'])"
                                        :class="selectedId === @js($pegawai['id']) ? 'bg-blue-50/70' : 'hover:bg-gray-50'"
                                        class="cursor-pointer transition">
                                        <td class="py-2.5 px-2.5 text-center align-top">
                                            <input type="radio"
                                                   name="penerima_kuasa_id"
                                                   value="{{ $pegawai['id'] }}"
                                                   x-model="selectedId"
                                                   class="text-[#1d68d8] focus:ring-[#1d68d8] mt-0.5">
                                        </td>
                                        <td class="py-2.5 px-2.5 align-top">
                                            <span class="font-bold text-gray-900 block">{{ $pegawai['nama'] }}</span>
                                            <span class="text-[10px] font-mono text-gray-400 block">NIP. {{ $pegawai['nip'] }}</span>
                                        </td>
                                        <td class="py-2.5 px-2.5 font-mono text-gray-600 align-top whitespace-nowrap">
                                            {{ $pegawai['nik'] }}
                                        </td>
                                        <td class="py-2.5 px-2.5 text-gray-600 align-top whitespace-nowrap">
                                            {{ $pegawai['ttl'] }}
                                        </td>
                                        <td class="py-2.5 px-2.5 text-gray-700 align-top">
                                            {{ $pegawai['jabatan'] }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ================= RIGHT PANEL: PRATINJAU SURAT KUASA ================= -->
                <div class="xl:col-span-7 bg-white rounded-3xl border border-gray-200/80 shadow-xs p-5 sm:p-7 space-y-4">
                    <div class="no-print pb-3 border-b border-gray-100">
                        <h2 class="text-base font-bold text-gray-900">Pratinjau Surat Kuasa (BHP Surabaya)</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Format resmi Surat Kuasa yang siap dicetak dan ditandatangani Kepala Balai Harta Peninggalan Surabaya.
                        </p>
                    </div>

                    <article id="surat-kuasa-sheet" class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 font-serif text-[12.5px] leading-[1.6] text-slate-950 space-y-4">
                        @include('muda.partials.kop-surat')

                        <div class="text-center pt-2 font-sans">
                            <h3 class="text-[14px] font-extrabold uppercase underline underline-offset-4 tracking-wide">SURAT KUASA</h3>
                            <p class="text-[12px] font-bold mt-1">
                                Nomor: <span class="font-mono" x-text="nomorSuratKuasa || '-'"></span>
                            </p>
                        </div>

                        <p>Yang bertanda tangan di bawah ini:</p>

                        <!-- Pemberi Kuasa -->
                        <table class="w-full border-collapse text-[12px]">
                            <tbody>
                                <tr><td class="w-40 py-0.5">Nama</td><td class="w-4 py-0.5">:</td><td class="py-0.5 font-bold">{{ $kepalaBhp['nama'] }}</td></tr>
                                <tr><td class="py-0.5">Nomor Induk KTP</td><td class="py-0.5">:</td><td class="py-0.5 font-mono">{{ $kepalaBhp['nik'] }}</td></tr>
                                <tr><td class="py-0.5">Tempat/Tanggal Lahir</td><td class="py-0.5">:</td><td class="py-0.5">{{ $kepalaBhp['ttl'] }}</td></tr>
                                <tr><td class="py-0.5">Jenis Kelamin</td><td class="py-0.5">:</td><td class="py-0.5">{{ $kepalaBhp['jenis_kelamin'] }}</td></tr>
                                <tr><td class="py-0.5">Warga Negara</td><td class="py-0.5">:</td><td class="py-0.5">{{ $kepalaBhp['warga_negara'] }}</td></tr>
                                <tr class="align-top"><td class="py-0.5">Alamat</td><td class="py-0.5">:</td><td class="py-0.5">{{ $kepalaBhp['alamat'] }}</td></tr>
                                <tr><td class="py-0.5">Pekerjaan</td><td class="py-0.5">:</td><td class="py-0.5">{{ $kepalaBhp['pekerjaan'] }}</td></tr>
                                <tr><td class="py-0.5">Jabatan</td><td class="py-0.5">:</td><td class="py-0.5">{{ $kepalaBhp['jabatan'] }}</td></tr>
                            </tbody>
                        </table>

                        <p class="text-justify">
                            Dalam hal ini bertindak untuk dan atas nama Balai Harta Peninggalan Surabaya berdasarkan Surat Keputusan Menteri Hukum dan Hak Asasi Manusia RI Nomor: {{ $kepalaBhp['sk_pengangkatan'] }}, selanjutnya disebut sebagai <strong>Pemberi Kuasa</strong>.
                        </p>

                        <p>Dengan ini memberikan kuasa kepada:</p>

                        <!-- Penerima Kuasa (Dynamic) -->
                        <table class="w-full border-collapse text-[12px]">
                            <tbody>
                                <tr><td class="w-40 py-0.5">Nama</td><td class="w-4 py-0.5">:</td><td class="py-0.5 font-bold" x-text="selectedPegawai ? selectedPegawai.nama : ''"></td></tr>
                                <tr><td class="py-0.5">Nomor Induk KTP</td><td class="py-0.5">:</td><td class="py-0.5 font-mono" x-text="selectedPegawai ? selectedPegawai.nik : ''"></td></tr>
                                <tr><td class="py-0.5">Tempat/Tanggal Lahir</td><td class="py-0.5">:</td><td class="py-0.5" x-text="selectedPegawai ? selectedPegawai.ttl : ''"></td></tr>
                                <tr><td class="py-0.5">Jenis Kelamin</td><td class="py-0.5">:</td><td class="py-0.5" x-text="selectedPegawai ? selectedPegawai.jenis_kelamin : ''"></td></tr>
                                <tr><td class="py-0.5">Warga Negara</td><td class="py-0.5">:</td><td class="py-0.5" x-text="selectedPegawai ? selectedPegawai.warga_negara : ''"></td></tr>
                                <tr class="align-top"><td class="py-0.5">Alamat</td><td class="py-0.5">:</td><td class="py-0.5" x-text="selectedPegawai ? selectedPegawai.alamat : ''"></td></tr>
                                <tr><td class="py-0.5">Pekerjaan</td><td class="py-0.5">:</td><td class="py-0.5" x-text="selectedPegawai ? selectedPegawai.pekerjaan : ''"></td></tr>
                                <tr><td class="py-0.5">Jabatan</td><td class="py-0.5">:</td><td class="py-0.5" x-text="selectedPegawai ? selectedPegawai.jabatan : ''"></td></tr>
                            </tbody>
                        </table>

                        <p>Selanjutnya disebut sebagai <strong>Penerima Kuasa</strong>.</p>

                        <div class="text-center font-sans pt-1">
                            <h4 class="font-extrabold uppercase tracking-wider text-[13px]">KHUSUS</h4>
                        </div>

                        <p class="text-justify">
                            Untuk dan atas nama Pemberi Kuasa melakukan pembukaan dan pembacaan wasiat tertutup/rahasia mendiang
                            <strong x-text="namaPewasiat || '-'"></strong>
                            pada <strong x-text="hariTanggalPembukaan || '-'"></strong>
                            bertempat di <strong x-text="alamatPelaksanaan || '-'"></strong>
                            Untuk tujuan tersebut di atas Penerima Kuasa diberi hak untuk mengajukan pertanyaan-pertanyaan, membuka dan membacakan, menandatangani surat-surat/dokumen yang berkenaan dan melakukan segala tindakan hukum lainnya tanpa perkecualian.
                        </p>

                        <p>Demikian Surat Kuasa ini dibuat untuk dipergunakan sebagaimana mestinya.</p>

                        <!-- Signature Block -->
                        <div class="pt-4 space-y-3">
                            <p class="text-right">Sidoarjo, ... {{ now()->translatedFormat('F Y') }}</p>
                            <div class="grid grid-cols-2 gap-8 text-center">
                                <div>
                                    <p>Penerima Kuasa</p>
                                    <div class="h-16"></div>
                                    <p class="font-bold" x-text="selectedPegawai ? selectedPegawai.nama : '................................'"></p>
                                </div>
                                <div>
                                    <p>Pemberi Kuasa</p>
                                    <div class="h-16"></div>
                                    <p class="font-bold">{{ $kepalaBhp['nama'] }}</p>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>

            </div>

            <!-- Footer Action Bar -->
            <div class="no-print bg-white rounded-2xl border border-gray-200/80 shadow-xs px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <a href="{{ route('muda.jadwal.show', $permohonan->id) }}"
                   class="px-4 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 text-center">
                    &lt; Kembali ke Detail Jadwal
                </a>

                <div class="flex flex-wrap items-center justify-end gap-3">
                    <span x-show="!selectedPegawai" class="text-xs font-semibold text-amber-700">
                        Pilih Penerima Kuasa &amp; lengkapi rincian untuk mencetak.
                    </span>
                    <span x-show="printMessage" x-text="printMessage" class="text-xs font-semibold text-emerald-700"></span>

                    <button type="submit"
                            :disabled="!selectedPegawai"
                            :class="selectedPegawai ? 'border border-[#0c2a55] text-[#0c2a55] bg-white hover:bg-blue-50 cursor-pointer' : 'border border-gray-200 text-gray-400 bg-gray-100 cursor-not-allowed'"
                            class="px-4 py-2.5 rounded-xl text-xs font-bold transition">
                        Simpan Rincian Kuasa
                    </button>

                    <button type="button"
                            @click="handlePrint()"
                            :disabled="!selectedPegawai || isPrinting"
                            :class="selectedPegawai ? 'bg-[#0c2a55] hover:bg-[#103873] text-white shadow-xs cursor-pointer' : 'bg-gray-200 text-gray-400 cursor-not-allowed'"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24-1.076-.672-2.13-1.27-3.086m0 0A10.02 10.02 0 0112 4.5c4.76 0 8.746 3.324 9.77 7.784M12 4.5v15m0 0l-3-3m3 3l3-3" />
                        </svg>
                        <span>Print Surat Kuasa</span>
                    </button>
                </div>
            </div>

        </form>

    </div>
</x-portal-layout>
