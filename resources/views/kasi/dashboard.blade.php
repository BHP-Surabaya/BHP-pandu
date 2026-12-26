<x-portal-layout>
    <x-slot:title>
        Disposisi &amp; Pemantauan Standar Waktu Layanan - Kepala Seksi BHP
    </x-slot:title>

    @php
        $kuratorTiers = $kuratorTiers ?? \App\Http\Controllers\Kasi\KasiDashboardController::buildKuratorWorkload()['tiers'];
        $autoBalancedTeam = $autoBalancedTeam ?? \App\Http\Controllers\Kasi\KasiDashboardController::buildKuratorWorkload()['auto_team'];
        $maxFairnessGap = $maxFairnessGap ?? \App\Http\Controllers\Kasi\KasiDashboardController::MAX_FAIRNESS_GAP;
    @endphp

    <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto space-y-7" x-data="{
        searchLayanan: '',
        filterSla: 'all',
        disposisiModalOpen: false,
        tindakLanjutModalOpen: false,
        selectedItem: null,
        selectedPics: [],
        overrideFairness: false,
        disposisiCatatan: '',
        alasanKeterlambatan: '',
        komitmenPenyelesaian: '',
        kuratorTiers: @js($kuratorTiers),
        autoBalancedTeam: @js($autoBalancedTeam),

        scrollToSection(id) {
            const el = document.getElementById(id);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        openDisposisiModal(item) {
            this.selectedItem = item;
            this.selectedPics = [];
            this.overrideFairness = false;
            this.disposisiCatatan = '';
            this.disposisiModalOpen = true;
        },

        autoSelectBalanced() {
            this.selectedPics = [...this.autoBalancedTeam];
            this.overrideFairness = false;
        },

        getTierSelectedCount(tierKey) {
            const members = (this.kuratorTiers[tierKey]?.members || []).map(m => m.name);
            return this.selectedPics.filter(name => members.includes(name)).length;
        },

        isTeamComplete() {
            return this.getTierSelectedCount('pertama') === 1
                && this.getTierSelectedCount('muda') === 1
                && this.getTierSelectedCount('madya') === 1;
        },

        hasOverloadedSelection() {
            for (const tier of Object.values(this.kuratorTiers)) {
                for (const member of tier.members) {
                    if (member.is_overloaded && this.selectedPics.includes(member.name)) {
                        return true;
                    }
                }
            }
            return false;
        },

        canSelectMember(member) {
            return !member.is_overloaded || this.overrideFairness || this.isPicSelected(member.name);
        },

        handleOverrideToggle() {
            if (!this.overrideFairness) {
                const overloadedNames = [];
                for (const tier of Object.values(this.kuratorTiers)) {
                    for (const member of tier.members) {
                        if (member.is_overloaded) {
                            overloadedNames.push(member.name);
                        }
                    }
                }
                this.selectedPics = this.selectedPics.filter(name => !overloadedNames.includes(name));
            }
        },

        toggleKurator(member, tier) {
            if (!this.canSelectMember(member)) {
                return;
            }

            const name = member.name;
            const tierMembers = (this.kuratorTiers[tier]?.members || []).map(m => m.name);

            if (this.selectedPics.includes(name)) {
                this.selectedPics = this.selectedPics.filter(p => p !== name);
            } else {
                this.selectedPics = this.selectedPics.filter(p => !tierMembers.includes(p));
                this.selectedPics.push(name);
            }
        },

        isPicSelected(name) {
            return this.selectedPics.includes(name);
        },

        openTindakLanjutModal(item) {
            this.selectedItem = item;
            this.alasanKeterlambatan = '';
            this.komitmenPenyelesaian = '';
            this.tindakLanjutModalOpen = true;
        }
    }">

        <!-- Header Page -->
        <div class="pb-4 border-b border-gray-200">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0c2a55] tracking-tight">
                Disposisi Layanan &amp; Pemantauan Standar Waktu Layanan
            </h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                Portal Pelayanan Kepala Seksi (KASI) Balai Harta Peninggalan Surabaya.
            </p>
        </div>

        <!-- Flash Message Notification -->
        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-start gap-3 shadow-sm" x-data="{ show: true }" x-show="show">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="flex-1 font-medium leading-relaxed">
                    {{ session('success') }}
                </div>
                <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
        @endif

        @if (session('info'))
            <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-sm flex items-start gap-3 shadow-sm" x-data="{ show: true }" x-show="show">
                <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="flex-1 font-medium leading-relaxed">
                    {{ session('info') }}
                </div>
                <button type="button" @click="show = false" class="text-blue-700 hover:text-blue-900">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-start gap-3 shadow-sm">
                <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.27A2 2 0 004.92 19h14.16a2 2 0 001.73-2.87l-7.1-12.27a2 2 0 00-3.42 0z" />
                </svg>
                <div class="flex-1 space-y-1">
                    <p class="font-bold">Disposisi tidak dapat disimpan:</p>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <!-- ======================================================== -->
        <!-- KARTU RINGKASAN DISPOSISI & SLA (MODEL SEJAJAR RAPI) -->
        <!-- ======================================================== -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            <!-- Card 1: Perlu Disposisi -->
            <div @click="scrollToSection('layanan-baru')" 
                 class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-4.5 shadow-xs hover:shadow-md hover:border-emerald-200 hover:-translate-y-0.5 transition-all duration-200 group cursor-pointer flex items-center gap-3.5 sm:gap-4">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100/80 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                </div>
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="text-3xl sm:text-4xl font-black text-gray-900 leading-none shrink-0 tracking-tight">
                        {{ $stats['perlu_disposisi'] ?? $totalLayananBaru }}
                    </span>
                    <div class="min-w-0 flex flex-col justify-center">
                        <span class="text-xs sm:text-sm font-bold text-gray-800 leading-snug truncate">
                            Perlu Disposisi
                        </span>
                        <span class="text-[11px] sm:text-xs font-semibold text-emerald-600 leading-snug truncate">
                            Layanan Baru
                        </span>
                    </div>
                </div>
            </div>

            <!-- Card 2: SLA Berjalan -->
            <div @click="filterSla = 'all'; scrollToSection('pemantauan-sla')" 
                 class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-4.5 shadow-xs hover:shadow-md hover:border-blue-200 hover:-translate-y-0.5 transition-all duration-200 group cursor-pointer flex items-center gap-3.5 sm:gap-4">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-blue-50 text-blue-600 border border-blue-100/80 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="text-3xl sm:text-4xl font-black text-gray-900 leading-none shrink-0 tracking-tight">
                        {{ $stats['sla_berjalan'] ?? $totalSla }}
                    </span>
                    <div class="min-w-0 flex flex-col justify-center">
                        <span class="text-xs sm:text-[13px] font-bold text-gray-800 leading-tight">
                            Standar Waktu Layanan Berjalan
                        </span>
                        <span class="text-[11px] sm:text-xs font-semibold text-blue-600 leading-snug mt-0.5">
                            Proses PIC
                        </span>
                    </div>
                </div>
            </div>

            <!-- Card 3: SLA Perhatian -->
            <div @click="filterSla = 'warning'; scrollToSection('pemantauan-sla')" 
                 class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-4.5 shadow-xs hover:shadow-md hover:border-amber-200 hover:-translate-y-0.5 transition-all duration-200 group cursor-pointer flex items-center gap-3.5 sm:gap-4">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-amber-50 text-amber-600 border border-amber-100/80 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="text-3xl sm:text-4xl font-black text-amber-600 leading-none shrink-0 tracking-tight">
                        {{ $stats['sla_perhatian'] ?? 0 }}
                    </span>
                    <div class="min-w-0 flex flex-col justify-center">
                        <span class="text-xs sm:text-[13px] font-bold text-gray-800 leading-tight">
                            Standar Waktu Layanan Perhatian
                        </span>
                        <span class="text-[11px] sm:text-xs font-bold text-amber-600 leading-snug mt-0.5">
                            Hari 8-12
                        </span>
                    </div>
                </div>
            </div>

            <!-- Card 4: SLA Mendesak -->
            <div @click="filterSla = 'danger'; scrollToSection('pemantauan-sla')" 
                 class="bg-white rounded-2xl border border-gray-100 p-4 sm:p-4.5 shadow-xs hover:shadow-md hover:border-rose-200 hover:-translate-y-0.5 transition-all duration-200 group cursor-pointer flex items-center gap-3.5 sm:gap-4">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-rose-50 text-rose-600 border border-rose-100/80 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="text-3xl sm:text-4xl font-black text-rose-600 leading-none shrink-0 tracking-tight">
                        {{ $stats['sla_mendesak'] ?? 0 }}
                    </span>
                    <div class="min-w-0 flex flex-col justify-center">
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs sm:text-[13px] font-bold text-gray-800 leading-tight">
                                Standar Waktu Layanan Mendesak
                            </span>
                            @if (($stats['sla_mendesak'] ?? 0) > 0)
                                <span class="relative flex h-2 w-2 shrink-0">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                                </span>
                            @endif
                        </div>
                        <span class="text-[11px] sm:text-xs font-bold text-rose-600 leading-snug mt-0.5">
                            Hari 13-14
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 1: LAYANAN BARU (BELUM DIDISPOSISIKAN) -->
        <section id="layanan-baru" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden scroll-mt-6">
            <!-- Header Section -->
            <div class="px-6 py-5 sm:px-7 sm:py-6 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-100">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                            Layanan Baru
                        </h2>
                        <span class="inline-flex items-center justify-center px-2.5 py-0.5 text-xs font-bold rounded-full bg-gray-100 text-gray-800">
                            {{ $totalLayananBaru }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1 font-normal">
                        Layanan masuk yang belum didisposisikan, urut dari terbaru
                    </p>
                </div>

                <!-- Search Input Bar -->
                <div class="w-full md:w-72">
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <!-- Search Icon -->
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input type="text" 
                               x-model="searchLayanan" 
                               placeholder="Cari layanan..." 
                               class="w-full pl-9 pr-3.5 py-2 bg-white border border-gray-200 rounded-lg text-xs text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#0d5c46]/20 focus:border-[#0d5c46] transition" />
                        <button x-show="searchLayanan.length > 0" 
                                @click="searchLayanan = ''" 
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                                style="display: none;">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Table Section -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/50">
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                NOMOR LAYANAN
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                JENIS LAYANAN
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                DETAIL LAYANAN
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                PEMOHON
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                TANGGAL MASUK
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400 text-center">
                                AKSI
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse ($layananBaru as $item)
                            <tr class="hover:bg-gray-50/60 transition group"
                                x-show="!searchLayanan || '{{ strtolower($item['nomor_layanan'].' '.$item['jenis_layanan'].' '.$item['detail_layanan'].' '.$item['pemohon']) }}'.includes(searchLayanan.toLowerCase())">
                                <!-- Nomor Layanan -->
                                <td class="py-4 px-6 font-semibold text-gray-900 whitespace-nowrap">
                                    {{ $item['nomor_layanan'] }}
                                </td>

                                <!-- Jenis Layanan Badge -->
                                <td class="py-4 px-6 whitespace-nowrap">
                                    @if ($item['jenis_layanan'] === 'SKHW')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#e0f2fe] text-[#0284c7] border border-[#bae6fd]">
                                            SKHW
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#f3e8ff] text-[#9333ea] border border-[#e9d5ff]">
                                            Wasiat
                                        </span>
                                    @endif
                                </td>

                                <!-- Detail Layanan -->
                                <td class="py-4 px-6 text-gray-700 whitespace-nowrap font-medium">
                                    {{ $item['detail_layanan'] }}
                                </td>

                                <!-- Pemohon -->
                                <td class="py-4 px-6 text-gray-900 font-semibold whitespace-nowrap">
                                    {{ $item['pemohon'] }}
                                </td>

                                <!-- Tanggal Masuk -->
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <div class="font-medium text-gray-900">{{ $item['tanggal_masuk'] }}</div>
                                    <div class="text-[11px] text-gray-400 font-normal">{{ $item['waktu_masuk'] }}</div>
                                </td>

                                <!-- Aksi Disposisikan Button (Wireframe Match) -->
                                <td class="py-4 px-6 text-center whitespace-nowrap">
                                    <button @click="openDisposisiModal({{ json_encode($item) }})" 
                                            type="button" 
                                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 bg-white hover:border-[#0d5c46] hover:text-[#0d5c46] hover:bg-emerald-50/50 text-gray-700 text-xs font-semibold shadow-2xs transition active:scale-95 cursor-pointer">
                                        <span>Disposisikan</span>
                                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-400">
                                    Tidak ada layanan baru yang menunggu disposisi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- SECTION 2: PEMANTAUAN SLA LAYANAN -->
        <section id="pemantauan-sla" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden scroll-mt-6">
            <!-- Header Section with SLA Legend (Interactive Filter) -->
            <div class="px-6 py-5 sm:px-7 sm:py-6 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-100">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight">
                            Pemantauan Standar Waktu Layanan
                        </h2>
                        <span class="inline-flex items-center justify-center px-2.5 py-0.5 text-xs font-bold rounded-full bg-gray-100 text-gray-700">
                            {{ $totalSla }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1 font-normal">
                        Layanan yang telah didisposisikan dan belum diselesaikan dalam standar waktu layanan 14 hari kalender
                    </p>
                </div>

                <!-- SLA Legend & Quick Filter Buttons (Tanpa Kategori Hijau 1-7 Hari) -->
                <div class="flex flex-wrap items-center gap-1.5 p-1 bg-gray-50/90 rounded-xl border border-gray-100 text-xs">
                    <button type="button" 
                            @click="filterSla = 'all'"
                            :class="filterSla === 'all' ? 'bg-white text-gray-900 font-bold shadow-2xs border-gray-200' : 'text-gray-500 hover:text-gray-900 border-transparent'"
                            class="px-3 py-1 rounded-lg border text-[11px] transition cursor-pointer">
                        Semua ({{ $totalSla }})
                    </button>
                    <button type="button" 
                            @click="filterSla = (filterSla === 'warning' ? 'all' : 'warning')"
                            :class="filterSla === 'warning' ? 'bg-amber-50 text-amber-800 font-bold border-amber-200 shadow-2xs' : 'text-gray-600 hover:text-gray-900 border-transparent'"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border text-[11px] transition cursor-pointer">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400 shrink-0"></span>
                        <span>8-12 hari</span>
                        <span class="text-[10px] text-amber-700 font-bold">({{ $stats['sla_perhatian'] ?? 0 }})</span>
                    </button>
                    <button type="button" 
                            @click="filterSla = (filterSla === 'danger' ? 'all' : 'danger')"
                            :class="filterSla === 'danger' ? 'bg-rose-50 text-rose-800 font-bold border-rose-200 shadow-2xs' : 'text-gray-600 hover:text-gray-900 border-transparent'"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border text-[11px] transition cursor-pointer">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span>
                        <span>13-14 hari</span>
                        <span class="text-[10px] text-rose-600 font-bold">({{ $stats['sla_mendesak'] ?? 0 }})</span>
                    </button>
                </div>
            </div>

            <!-- Table Section -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/50">
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                NOMOR LAYANAN
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                JENIS LAYANAN
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                PEMOHON
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                NAMA PEWASIAT
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                TANGGAL DISPOSISI
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                STATUS LAYANAN
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                PIC
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                STANDAR WAKTU LAYANAN
                            </th>
                            <th scope="col" class="py-3 px-6 text-[10px] font-bold uppercase tracking-wider text-gray-400 text-right">
                                TINDAKAN
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse ($pemantauanSla as $sla)
                            <tr class="hover:bg-gray-50/60 transition group"
                                x-show="filterSla === 'all' || filterSla === '{{ $sla['sla_level'] }}'">
                                <!-- Nomor Layanan -->
                                <td class="py-4 px-6 font-semibold text-gray-900 whitespace-nowrap">
                                    {{ $sla['nomor_layanan'] }}
                                </td>

                                <!-- Jenis Layanan Badge -->
                                <td class="py-4 px-6 whitespace-nowrap">
                                    @if ($sla['jenis_layanan'] === 'SKHW')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#e0f2fe] text-[#0284c7] border border-[#bae6fd]">
                                            SKHW
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#f3e8ff] text-[#9333ea] border border-[#e9d5ff]">
                                            Wasiat
                                        </span>
                                    @endif
                                </td>

                                <!-- Pemohon -->
                                <td class="py-4 px-6 text-gray-900 font-semibold whitespace-nowrap">
                                    {{ $sla['pemohon'] }}
                                </td>

                                <!-- Nama Pewasiat -->
                                <td class="py-4 px-6 text-gray-800 font-medium whitespace-nowrap">
                                    {{ $sla['nama_pewasiat'] ?? '-' }}
                                </td>

                                <!-- Tanggal Disposisi -->
                                <td class="py-4 px-6 text-gray-800 font-medium whitespace-nowrap">
                                    {{ $sla['tanggal_disposisi'] }}
                                </td>

                                <!-- Status Layanan Badge (Tahap Kurator & Lama di Tahap) -->
                                <td class="py-4 px-6 whitespace-nowrap">
                                    @php
                                        $statusLayanan = $sla['status_layanan'] ?? 'Sampai Kurator Pertama';
                                        $stageLevel = $sla['stage_level'] ?? 'pertama';
                                        $badgeClass = match ($stageLevel) {
                                            'madya' => 'bg-purple-50 text-purple-700 border-purple-200/80',
                                            'muda' => 'bg-blue-50 text-blue-700 border-blue-200/80',
                                            'revisi' => 'bg-rose-50 text-rose-700 border-rose-200/80',
                                            default => 'bg-amber-50 text-amber-700 border-amber-200/80',
                                        };
                                        $dotClass = match ($stageLevel) {
                                            'madya' => 'bg-purple-500',
                                            'muda' => 'bg-blue-500',
                                            'revisi' => 'bg-rose-500',
                                            default => 'bg-amber-500',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold border {{ $badgeClass }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                                        <span>{{ $statusLayanan }}</span>
                                    </span>
                                    <div class="text-[11px] font-medium text-gray-500 mt-1">
                                        {{ $sla['stage_durasi'] ?? 'Baru masuk (< 1 menit)' }}
                                    </div>
                                </td>

                                <!-- PIC Pills (Januar, Indra, etc.) -->
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @foreach ((array) $sla['pic'] as $picName)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-[11px] font-medium border border-gray-200/60">
                                                {{ $picName }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>

                                <!-- SLA Box Container (Color-coded based on days) -->
                                <td class="py-4 px-6 whitespace-nowrap">
                                    @if ($sla['sla_level'] === 'danger')
                                        <!-- Mendesak: 13-14 Hari (Red Tint) -->
                                        <div class="bg-[#fef2f2] border border-[#fecaca] rounded-lg px-3 py-1.5 min-w-[145px]">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-bold text-rose-700 text-xs">{{ $sla['sla_label'] }}</span>
                                                <span class="text-[9px] font-extrabold text-rose-700 tracking-wider uppercase">{{ $sla['sla_status'] }}</span>
                                            </div>
                                            <div class="text-[10px] text-rose-500 font-medium mt-0.5">
                                                Batas: {{ $sla['batas_waktu'] }}
                                            </div>
                                        </div>
                                    @elseif ($sla['sla_level'] === 'warning')
                                        <!-- Perhatian: 8-12 Hari (Amber Tint) -->
                                        <div class="bg-[#fffbeb] border border-[#fef3c7] rounded-lg px-3 py-1.5 min-w-[145px]">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-bold text-amber-800 text-xs">{{ $sla['sla_label'] }}</span>
                                                <span class="text-[9px] font-extrabold text-amber-700 tracking-wider uppercase">{{ $sla['sla_status'] }}</span>
                                            </div>
                                            <div class="text-[10px] text-amber-600 font-medium mt-0.5">
                                                Batas: {{ $sla['batas_waktu'] }}
                                            </div>
                                        </div>
                                    @else
                                        <!-- Normal: 1-7 Hari (Neutral Badge / Tanpa Warna Hijau) -->
                                        <div class="bg-slate-50 border border-slate-200/90 rounded-lg px-3 py-1.5 min-w-[145px]">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-bold text-slate-800 text-xs">{{ $sla['sla_label'] }}</span>
                                                <span class="text-[9px] font-extrabold text-slate-500 tracking-wider uppercase">{{ $sla['sla_status'] }}</span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 font-medium mt-0.5">
                                                Batas: {{ $sla['batas_waktu'] }}
                                            </div>
                                        </div>
                                    @endif
                                </td>

                                <!-- Tindakan Button -->
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <button @click="openTindakLanjutModal({{ json_encode($sla) }})" 
                                            type="button" 
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-gray-200 hover:border-[#0d5c46] hover:text-[#0d5c46] text-gray-700 text-xs font-semibold shadow-xs transition cursor-pointer">
                                        <span>Tindak Lanjut</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-gray-400">
                                    Tidak ada data standar waktu layanan aktif saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ======================================================== -->
        <!-- MODAL 1: PILIH PIC / FUNGSIONAL (Persis Gambar Wireframe) -->
        <!-- ======================================================== -->
        <div x-show="disposisiModalOpen" 
             x-transition:enter="transition ease-out duration-200" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="transition ease-in duration-150" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6" 
             style="display: none;">
            
            <div @click.away="disposisiModalOpen = false" 
                 class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-gray-100 transform transition-all space-y-6 max-h-[92vh] overflow-y-auto custom-scrollbar">
                
                <!-- Modal Header -->
                <div class="flex items-start justify-between pb-1">
                    <div>
                        <span class="text-[11px] font-bold tracking-widest text-[#0d5c46] uppercase">
                            PENUGASAN LAYANAN
                        </span>
                        <h3 class="text-xl sm:text-2xl font-black text-gray-900 tracking-tight mt-1">
                            Pilih PIC / Fungsional
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-500 font-normal mt-0.5">
                            Pilih Kurator Keperdataan yang bertanggung jawab.
                        </p>
                    </div>
                    <button @click="disposisiModalOpen = false" 
                            type="button" 
                            class="w-9 h-9 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-400 hover:text-gray-700 flex items-center justify-center transition cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Form Disposisi -->
                <form :action="'{{ url('/kasi/disposisi') }}/' + (selectedItem ? selectedItem.id : '')" method="POST" class="space-y-6">
                    @csrf

                    <!-- Hidden inputs for selected PICs -->
                    <template x-for="pic in selectedPics" :key="pic">
                        <input type="hidden" name="pic[]" :value="pic">
                    </template>

                    <!-- Card 1: Layanan yang Didisposisikan -->
                    <div class="bg-[#f4f9f7] border border-[#d2ebe3] rounded-2xl p-4 sm:p-5 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">
                                LAYANAN YANG DIDISPOSISIKAN
                            </span>
                            <h4 class="text-base sm:text-lg font-bold text-[#0d5c46] font-mono mt-0.5" 
                                x-text="selectedItem ? selectedItem.nomor_layanan : ''">
                            </h4>
                            <p class="text-xs text-gray-500 font-medium mt-0.5" 
                               x-text="selectedItem ? (selectedItem.pemohon + ' · ' + selectedItem.tanggal_masuk) : ''">
                            </p>
                        </div>
                        <div>
                            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold bg-white text-[#0d5c46] border border-[#d2ebe3] shadow-xs" 
                                  x-text="selectedItem ? selectedItem.jenis_layanan : 'SKHW'">
                            </span>
                        </div>
                    </div>

                    <!-- Card 2: Aturan Pembagian & Ketersediaan Petugas -->
                    <div class="bg-[#fffcf4] border border-[#fae2b8] rounded-2xl p-4 sm:p-5 text-xs text-[#785117] space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <h5 class="font-bold text-xs text-[#9a6721] tracking-wider uppercase">
                                ATURAN PEMBAGIAN TIM YANG ADIL
                            </h5>
                            <button type="button"
                                    @click="autoSelectBalanced()"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#0d5c46] hover:bg-[#094433] text-white text-xs font-bold shadow-2xs transition cursor-pointer shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                                </svg>
                                <span>Pilih Otomatis Seimbang</span>
                            </button>
                        </div>
                        <div class="space-y-1 text-xs text-[#785117] leading-relaxed font-normal">
                            <p><strong class="font-bold">a.</strong> Setiap tim disposisi <strong>wajib</strong> memilih <strong>tepat 1 orang</strong> per jenjang (<strong>Pertama</strong>, <strong>Muda</strong>, dan <strong>Madya</strong>).</p>
                            <p><strong class="font-bold">b.</strong> Selisih beban aktif dibatasi maksimal <strong>+{{ $maxFairnessGap }}</strong> dari petugas paling ringan di jenjangnya (pastikan tidak sedang cuti/sakit).</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border"
                                  :class="getTierSelectedCount('pertama') === 1 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-white text-amber-800 border-amber-200'">
                                <span x-text="getTierSelectedCount('pertama') === 1 ? '✓ Pertama (1)' : 'Pertama: Wajib 1'"></span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border"
                                  :class="getTierSelectedCount('muda') === 1 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-white text-amber-800 border-amber-200'">
                                <span x-text="getTierSelectedCount('muda') === 1 ? '✓ Muda (1)' : 'Muda: Wajib 1'"></span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border"
                                  :class="getTierSelectedCount('madya') === 1 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-white text-amber-800 border-amber-200'">
                                <span x-text="getTierSelectedCount('madya') === 1 ? '✓ Madya (1)' : 'Madya: Wajib 1'"></span>
                            </span>
                        </div>
                    </div>

                    @foreach ($kuratorTiers as $tierKey => $tier)
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-gray-700 tracking-wider uppercase">
                                    {{ $tier['label'] }}
                                </span>
                                <span class="text-xs font-medium text-gray-500">
                                    Wajib pilih 1
                                </span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                @foreach ($tier['members'] as $member)
                                    @php
                                        $memberJs = json_encode($member);
                                    @endphp
                                    <div @click="toggleKurator({{ $memberJs }}, '{{ $tierKey }}')"
                                         class="rounded-2xl border p-3.5 flex items-center gap-3 transition select-none"
                                         :class="isPicSelected('{{ $member['name'] }}')
                                             ? 'border-[#0d5c46] bg-[#f0f8f5] ring-1 ring-[#0d5c46] cursor-pointer'
                                             : (!canSelectMember({{ $memberJs }})
                                                 ? 'border-gray-200 bg-gray-50/90 opacity-60 cursor-not-allowed'
                                                 : 'border-gray-200/90 bg-white hover:border-gray-300 hover:bg-gray-50/50 cursor-pointer')">
                                        <div class="w-5 h-5 rounded-full border flex items-center justify-center transition shrink-0"
                                             :class="isPicSelected('{{ $member['name'] }}') ? 'bg-[#0d5c46] border-[#0d5c46] text-white' : 'border-gray-300 bg-white'">
                                            <svg x-show="isPicSelected('{{ $member['name'] }}')" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-1.5">
                                                <p class="font-bold text-sm text-gray-900 leading-tight truncate">{{ $member['name'] }}</p>
                                                @if ($member['is_recommended'])
                                                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-700 shrink-0">
                                                        Rekomendasi
                                                    </span>
                                                @elseif ($member['is_overloaded'])
                                                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800 shrink-0">
                                                        +{{ $member['diff'] }} beban
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-gray-500 font-normal mt-0.5">
                                                {{ $member['active_count'] }} disposisi aktif
                                            </p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <!-- Pengecualian Pemerataan & Catatan Disposisi -->
                    <div class="rounded-2xl border border-gray-200/90 bg-gray-50/70 p-4 space-y-3">
                        <label class="flex items-start gap-2.5 cursor-pointer select-none">
                            <input type="checkbox"
                                   name="override_fairness"
                                   value="1"
                                   x-model="overrideFairness"
                                   @change="handleOverrideToggle()"
                                   class="mt-0.5 w-4 h-4 rounded border-gray-300 text-[#0d5c46] focus:ring-[#0d5c46]" />
                            <span class="text-xs text-gray-700 leading-relaxed">
                                <strong class="font-semibold text-gray-900">Buka pengecualian pemerataan</strong>
                                (aktifkan bila petugas dengan beban lebih ringan sedang sakit, cuti, atau berhalangan; wajib isi alasan di bawah).
                            </span>
                        </label>
                        <div>
                            <label for="disposisi_catatan" class="block text-xs font-semibold text-gray-700 mb-1">
                                Catatan Disposisi
                                <span x-show="overrideFairness && hasOverloadedSelection()" class="text-rose-600">(Wajib diisi sebagai alasan pengecualian)</span>
                                <span x-show="!(overrideFairness && hasOverloadedSelection())" class="text-gray-400 font-normal">(Opsional)</span>
                            </label>
                            <textarea id="disposisi_catatan"
                                      name="catatan"
                                      x-model="disposisiCatatan"
                                      rows="2"
                                      :required="overrideFairness && hasOverloadedSelection()"
                                      placeholder="Tambahkan arahan untuk tim atau alasan pengecualian jika petugas lain cuti/sakit..."
                                      class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs text-gray-800 placeholder-gray-400 focus:border-[#0d5c46] focus:ring-2 focus:ring-[#0d5c46]/20 transition"></textarea>
                        </div>
                    </div>

                    <!-- Modal Action Buttons (Footer) -->
                    <div class="border-t border-gray-100 pt-5 mt-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p class="text-xs font-medium"
                           :class="isTeamComplete() ? 'text-emerald-700' : 'text-amber-700'"
                           x-text="isTeamComplete()
                               ? (hasOverloadedSelection() && !disposisiCatatan.trim()
                                   ? 'Isi alasan catatan disposisi untuk pengecualian pemerataan.'
                                   : 'Tim lengkap (Pertama, Muda, dan Madya sudah terpilih).')
                               : 'Tim belum lengkap: wajib pilih tepat 1 Pertama, 1 Muda, dan 1 Madya.'">
                        </p>
                        <div class="flex items-center justify-end gap-3 shrink-0">
                            <button @click="disposisiModalOpen = false" 
                                    type="button" 
                                    class="px-6 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" 
                                    :disabled="!isTeamComplete() || (hasOverloadedSelection() && (!overrideFairness || !disposisiCatatan.trim()))"
                                    class="px-6 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-1.5"
                                    :class="isTeamComplete() && !(hasOverloadedSelection() && (!overrideFairness || !disposisiCatatan.trim())) ? 'bg-[#0d5c46] hover:bg-[#094433] text-white shadow-sm active:scale-95 cursor-pointer' : 'bg-[#87b2a5]/60 text-white cursor-not-allowed'">
                                <span>Simpan Disposisi</span>
                                <span>(<span x-text="selectedPics.length"></span>)</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL 2: KONFIRMASI PENYELESAIAN LAYANAN (Tindak Lanjut) -->
        <!-- ======================================================== -->
        <div x-show="tindakLanjutModalOpen" 
             x-transition:enter="transition ease-out duration-200" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="transition ease-in duration-150" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6" 
             style="display: none;">
            
            <div @click.away="tindakLanjutModalOpen = false" 
                 class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-gray-100 transform transition-all space-y-6 max-h-[92vh] overflow-y-auto custom-scrollbar">
                
                <!-- Modal Header -->
                <div class="flex items-start justify-between pb-1">
                    <div>
                        <span class="text-[11px] font-bold tracking-widest text-[#c2410c] uppercase">
                            TINDAK LANJUT STANDAR WAKTU LAYANAN
                        </span>
                        <h3 class="text-xl sm:text-2xl font-black text-gray-900 tracking-tight mt-1">
                            Konfirmasi Penyelesaian Layanan
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-400 font-normal mt-0.5">
                            Catat alasan dan komitmen penyelesaian dari PIC.
                        </p>
                    </div>
                    <button @click="tindakLanjutModalOpen = false" 
                            type="button" 
                            class="w-9 h-9 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-400 hover:text-gray-700 flex items-center justify-center transition cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Form Tindak Lanjut -->
                <form :action="'{{ url('/kasi/tindak-lanjut') }}/' + (selectedItem ? selectedItem.id : '')" method="POST" class="space-y-5">
                    @csrf

                    <!-- Card Info Layanan & SLA Berjalan -->
                    <div class="bg-[#f8faf9] border border-gray-200/80 rounded-2xl p-4 sm:p-5 space-y-3.5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">
                                    NOMOR LAYANAN
                                </span>
                                <h4 class="text-base sm:text-lg font-bold text-[#0d5c46] font-mono mt-0.5" 
                                    x-text="selectedItem ? selectedItem.nomor_layanan : ''">
                                </h4>
                                <p class="text-xs text-gray-500 font-medium mt-0.5">
                                    <span x-text="selectedItem ? selectedItem.detail_layanan : ''"></span> · <span x-text="selectedItem ? selectedItem.pemohon : ''"></span>
                                </p>
                            </div>
                            <div>
                                <div class="bg-[#fae8e8] border border-[#f5d0d0] rounded-xl px-4 py-2 text-center min-w-[125px]">
                                    <span class="text-[9px] font-bold text-rose-800/80 uppercase tracking-wider block">
                                        STANDAR WAKTU LAYANAN BERJALAN
                                    </span>
                                    <span class="text-sm font-extrabold text-rose-800 mt-0.5 block" 
                                          x-text="selectedItem ? selectedItem.sla_label : 'Hari ke-14'">
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Divider & PIC Chips & Status Layanan -->
                        <div class="border-t border-gray-200/60 pt-3 flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">PIC:</span>
                                <template x-for="picName in (selectedItem && selectedItem.pic ? selectedItem.pic : ['Januar', 'Inara'])" :key="picName">
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg bg-white border border-gray-200 text-gray-700 text-xs font-semibold shadow-2xs" 
                                          x-text="picName">
                                    </span>
                                </template>
                            </div>
                            <template x-if="selectedItem && selectedItem.status_layanan">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-gray-100 text-gray-700 border border-gray-200"
                                      x-text="selectedItem.status_layanan + (selectedItem.stage_durasi ? ' · ' + selectedItem.stage_durasi : '')">
                                </span>
                            </template>
                        </div>
                    </div>

                    <!-- Input 1: Alasan Keterlambatan -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">
                            Alasan keterlambatan <span class="text-rose-500 font-bold">*</span>
                        </label>
                        <textarea name="alasan_keterlambatan" 
                                  x-model="alasanKeterlambatan" 
                                  rows="4" 
                                  required 
                                  class="w-full text-xs sm:text-sm rounded-2xl border-gray-200 focus:border-[#0d5c46] focus:ring focus:ring-[#0d5c46]/20 p-4 transition text-gray-800 placeholder-gray-400" 
                                  placeholder="Tuliskan kendala atau alasan layanan belum diselesaikan..."></textarea>
                    </div>

                    <!-- Input 2: Komitmen Penyelesaian oleh PIC -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">
                            Komitmen penyelesaian oleh PIC <span class="text-rose-500 font-bold">*</span>
                        </label>
                        <textarea name="komitmen_penyelesaian" 
                                  x-model="komitmenPenyelesaian" 
                                  rows="4" 
                                  required 
                                  class="w-full text-xs sm:text-sm rounded-2xl border-gray-200 focus:border-[#0d5c46] focus:ring focus:ring-[#0d5c46]/20 p-4 transition text-gray-800 placeholder-gray-400" 
                                  placeholder="Tuliskan rencana dan target penyelesaian layanan..."></textarea>
                    </div>

                    <!-- Modal Action Buttons (Footer matching wireframe) -->
                    <div class="border-t border-gray-100 pt-5 mt-6 flex items-center justify-end gap-3">
                        <button @click="tindakLanjutModalOpen = false" 
                                type="button" 
                                class="px-6 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" 
                                class="px-6 py-2.5 rounded-xl bg-[#87b2a5] hover:bg-[#6c9c8e] text-white text-sm font-semibold shadow-sm transition active:scale-95 cursor-pointer">
                            Simpan Tindak Lanjut
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-portal-layout>
