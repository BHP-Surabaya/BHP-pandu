<x-portal-layout>
    <x-slot name="title">
        Profil Akun - Balai Harta Peninggalan
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6"
         x-data="{ 
             activeTab: @js(
                 $errors->hasBag('twoFactorSetup') || $errors->hasBag('twoFactorReset') || $errors->hasBag('updatePassword') || request('tab') === 'security'
                     ? 'security'
                     : ($errors->hasBag('userDeletion') || request('tab') === 'account' ? 'account' : 'profile')
             ),
             photoPreview: null,
             hapusFoto: false,
             alamatKtp: @js(old('alamat_ktp', $user->alamat_ktp ?? '')),
             domisiliSamaKtp: @js($user->alamat_ktp && $user->alamat_ktp === $user->alamat_domisili ? true : false),
             alamatDomisili: @js(old('alamat_domisili', $user->alamat_domisili ?? '')),
             pekerjaan: @js(old('pekerjaan', ($user->status_akun === 'notaris' && (!$user->pekerjaan || strcasecmp($user->pekerjaan, 'perorangan') === 0)) ? 'Notaris' : (($user->status_akun === 'pengacara' && (!$user->pekerjaan || strcasecmp($user->pekerjaan, 'perorangan') === 0)) ? 'Pengacara' : ($user->pekerjaan ?? '')))),
             skFileName: '',
             skPpatFileName: '',
             baSumpahFileName: '',
             idCardFileName: '',
             cropModalOpen: false,
             cropperInstance: null,
             rawPhotoSource: null,
             handlePhotoUpload(event) {
                 const file = event.target.files[0];
                 if (!file) return;
                 this.hapusFoto = false;
                 const reader = new FileReader();
                 reader.onload = (e) => {
                     this.rawPhotoSource = e.target.result;
                     this.cropModalOpen = true;
                     this.$nextTick(() => {
                         this.initCropper();
                     });
                 };
                 reader.readAsDataURL(file);
             },
             initCropper() {
                 const image = this.$refs.cropperImage;
                 if (!image) return;
                 if (this.cropperInstance) {
                     this.cropperInstance.destroy();
                 }
                 if (window.Cropper) {
                     this.cropperInstance = new window.Cropper(image, {
                         aspectRatio: 1,
                         viewMode: 1,
                         dragMode: 'move',
                         autoCropArea: 0.9,
                         restore: false,
                         guides: true,
                         center: true,
                         highlight: false,
                         cropBoxMovable: true,
                         cropBoxResizable: true,
                         toggleDragModeOnDblclick: false,
                         preview: '.crop-preview-circle, .crop-preview-square'
                     });
                 }
             },
             zoomIn() {
                 if (this.cropperInstance) this.cropperInstance.zoom(0.1);
             },
             zoomOut() {
                 if (this.cropperInstance) this.cropperInstance.zoom(-0.1);
             },
             rotateLeft() {
                 if (this.cropperInstance) this.cropperInstance.rotate(-90);
             },
             rotateRight() {
                 if (this.cropperInstance) this.cropperInstance.rotate(90);
             },
             resetCrop() {
                 if (this.cropperInstance) this.cropperInstance.reset();
             },
             applyCrop() {
                 if (!this.cropperInstance) return;
                 const canvas = this.cropperInstance.getCroppedCanvas({
                     width: 600,
                     height: 600,
                     imageSmoothingQuality: 'high'
                 });
                 if (!canvas) return;
                 this.photoPreview = canvas.toDataURL('image/jpeg', 0.9);
                 canvas.toBlob((blob) => {
                     if (blob && this.$refs.photoInput) {
                         const file = new File([blob], 'avatar_' + Date.now() + '.jpg', { type: 'image/jpeg' });
                         const dataTransfer = new DataTransfer();
                         dataTransfer.items.add(file);
                         this.$refs.photoInput.files = dataTransfer.files;
                     }
                 }, 'image/jpeg', 0.9);
                 this.closeCropModal();
             },
             closeCropModal() {
                 this.cropModalOpen = false;
                 if (this.cropperInstance) {
                     this.cropperInstance.destroy();
                     this.cropperInstance = null;
                 }
                 this.rawPhotoSource = null;
                 if (!this.photoPreview && this.$refs.photoInput) {
                     this.$refs.photoInput.value = '';
                 }
             },
             removePhoto() {
                 this.photoPreview = null;
                 this.hapusFoto = true;
                 if (this.$refs.photoInput) {
                     this.$refs.photoInput.value = '';
                 }
             },
             syncDomisili() {
                 if (this.domisiliSamaKtp) {
                     this.alamatDomisili = this.alamatKtp;
                 }
             }
         }">
        
        <!-- ================= PAGE TITLE ================= -->
        <div>
            <h2 class="text-2xl font-bold text-[#0c2a55] tracking-tight">
                Pengaturan Profil Akun
            </h2>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                Kelola informasi data diri, legalitas profesi, dan keamanan akses akun Balai Harta Peninggalan Anda.
            </p>
        </div>

        <!-- ================= STATUS NOTIFIKASI ================= -->
        @if (session('status') === 'profile-updated')
            <div x-data="{ show: true }" x-show="show" x-transition class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm font-medium text-emerald-800 flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <p class="font-bold">Profil Berhasil Diperbarui!</p>
                        <p class="text-xs text-emerald-600">Seluruh perubahan data identitas Anda telah berhasil disimpan ke sistem.</p>
                    </div>
                </div>
                <button @click="show = false" class="text-emerald-500 hover:text-emerald-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        @if (session('status') === 'password-updated')
            <div x-data="{ show: true }" x-show="show" x-transition class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm font-medium text-emerald-800 flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <p class="font-bold">Kata Sandi Berhasil Diperbarui!</p>
                        <p class="text-xs text-emerald-600">Kata sandi baru Anda telah aktif. Gunakan sandi baru pada sesi login berikutnya.</p>
                    </div>
                </div>
                <button @click="show = false" class="text-emerald-500 hover:text-emerald-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        <!-- ================= KARTU IDENTITAS HEADER PROFIL ================= -->
        <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs p-5 sm:p-6 flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="flex flex-col sm:flex-row items-center sm:items-center gap-5 text-center sm:text-left w-full sm:w-auto">
                <!-- Avatar Initials / Photo with live preview -->
                <div class="relative shrink-0 w-16 h-16 sm:w-20 sm:h-20 rounded-2xl overflow-hidden shadow-md ring-4 ring-blue-50 bg-[#0c2a55] flex items-center justify-center">
                    <template x-if="photoPreview">
                        <img :src="photoPreview" alt="{{ $user->name }}" class="w-full h-full object-cover" />
                    </template>
                    <template x-if="!photoPreview && !hapusFoto && @js($user->foto_profil_url ? true : false)">
                        <img src="{{ $user->foto_profil_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover" />
                    </template>
                    <template x-if="(!photoPreview && hapusFoto) || (!photoPreview && !hapusFoto && @js(!$user->foto_profil_url))">
                        <span class="text-amber-300 font-extrabold text-2xl sm:text-3xl">
                            {{ $user->initials ?? 'US' }}
                        </span>
                    </template>
                </div>

                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                        <h1 class="text-xl sm:text-2xl font-bold text-[#0c2a55] tracking-tight">
                            {{ $user->name }}
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $user->status_akun === 'notaris' ? 'bg-amber-100 text-amber-800 border border-amber-200' : ($user->status_akun === 'pengacara' ? 'bg-indigo-100 text-indigo-800 border border-indigo-200' : 'bg-blue-100 text-[#0066d6] border border-blue-200') }}">
                            {{ $user->status_akun_label }}
                        </span>
                        @if ($user->isVerifikasiPending())
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 flex items-center gap-1.5 shadow-xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                Menunggu Verifikasi Master Admin (Pengajuan {{ ucfirst($user->jenis_akun) }})
                            </span>
                        @elseif ($user->status_verifikasi === 'ditolak')
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                Verifikasi Profesi Ditolak
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Akun Aktif
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-4 gap-y-1 text-xs text-gray-500">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            {{ $user->email }}
                        </span>
                        @if ($user->phone)
                            <span class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                {{ $user->phone }}
                            </span>
                        @endif
                        <span class="hidden sm:inline text-gray-300">•</span>
                        <span>Terdaftar: {{ $user->created_at ? $user->created_at->translatedFormat('d M Y') : '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        @if ($user->isVerifikasiPending())
            <!-- Banner Status Akun Perorangan Sebelum Verifikasi -->
            <div class="p-4 bg-amber-50/90 border border-amber-200/90 rounded-2xl flex items-start gap-3 shadow-xs">
                <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h4 class="text-xs sm:text-sm font-bold text-amber-950">Status Akun Anda Saat Ini: Akun Perorangan</h4>
                    <p class="text-xs text-amber-900/90 leading-relaxed">
                        Anda telah mendaftarkan pengajuan profesi <strong>{{ ucfirst($user->jenis_akun) }}</strong>. Pada saat akun belum diverifikasi oleh Master Admin, maka status akun Anda tetap sebagai <strong>Akun Perorangan</strong>. Dokumen Anda sedang dalam antrean verifikasi legalitas.
                    </p>
                </div>
            </div>
        @elseif ($user->status_verifikasi === 'ditolak')
            <!-- Banner Status Pengajuan Verifikasi Profesi Ditolak -->
            <div class="p-4 bg-red-50/90 border border-red-200/90 rounded-2xl flex items-start gap-3 shadow-xs">
                <div class="w-8 h-8 rounded-xl bg-red-100 text-red-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h4 class="text-xs sm:text-sm font-bold text-red-950">Pengajuan Verifikasi Profesi Ditolak</h4>
                    <p class="text-xs text-red-900/90 leading-relaxed">
                        Pengajuan verifikasi profesi <strong>{{ ucfirst((string) $user->jenis_akun) }}</strong> Anda ditolak oleh Master Admin. Akun Anda saat ini tetap aktif sebagai <strong>Akun Perorangan</strong>. Silakan unggah ulang berkas legalitas di bawah ini untuk mengajukan verifikasi ulang.
                    </p>
                    @if ($user->catatan_verifikasi)
                        <p class="text-xs font-semibold text-red-950 bg-white/80 border border-red-200 rounded-xl px-3 py-2 mt-2">
                            Catatan Master Admin: {{ $user->catatan_verifikasi }}
                        </p>
                    @endif
                </div>
            </div>
        @endif

        <!-- ================= NAVIGASI TAB MODEREN ================= -->
        <div class="flex border-b border-gray-200 gap-6 text-sm font-semibold">
            <button type="button" 
                    @click="activeTab = 'profile'"
                    :class="activeTab === 'profile' ? 'border-[#0066d6] text-[#0066d6] border-b-2 pb-3' : 'text-gray-500 hover:text-gray-700 pb-3 border-b-2 border-transparent'"
                    class="transition flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
                <span>Data Diri &amp; Profesi</span>
            </button>

            <button type="button" 
                    @click="activeTab = 'security'"
                    :class="activeTab === 'security' ? 'border-[#0066d6] text-[#0066d6] border-b-2 pb-3' : 'text-gray-500 hover:text-gray-700 pb-3 border-b-2 border-transparent'"
                    class="transition flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
                <span>Keamanan Sandi</span>
            </button>

            <button type="button" 
                    @click="activeTab = 'account'"
                    :class="activeTab === 'account' ? 'border-red-600 text-red-600 border-b-2 pb-3' : 'text-gray-500 hover:text-gray-700 pb-3 border-b-2 border-transparent'"
                    class="transition flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
                <span>Pengaturan Akun</span>
            </button>
        </div>

        <!-- ================= TAB 1: DATA DIRI & PROFESI ================= -->
        <div x-show="activeTab === 'profile'" x-cloak class="space-y-6">
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-[#0c2a55]">Informasi Data Identitas &amp; Profesi</h3>
                        <p class="text-xs text-gray-500">Perbarui data yang dibutuhkan untuk proses administrasi hukum di BHP.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6">
                    @csrf
                    @method('patch')

                    <!-- Foto Profil Upload Section -->
                    <div class="p-5 bg-gradient-to-r from-blue-50/60 via-slate-50/60 to-indigo-50/40 border border-blue-100 rounded-2xl flex flex-col sm:flex-row items-center gap-5 shadow-xs">
                        <!-- Preview Box -->
                        <div class="relative group shrink-0">
                            <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl overflow-hidden shrink-0 shadow-sm ring-4 ring-white border border-gray-200 bg-[#0c2a55] flex items-center justify-center">
                                <template x-if="photoPreview">
                                    <img :src="photoPreview" alt="Preview Foto Profil" class="w-full h-full object-cover" />
                                </template>
                                <template x-if="!photoPreview && !hapusFoto && @js($user->foto_profil_url ? true : false)">
                                    <img src="{{ $user->foto_profil_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover" />
                                </template>
                                <template x-if="(!photoPreview && hapusFoto) || (!photoPreview && !hapusFoto && @js(!$user->foto_profil_url))">
                                    <span class="text-amber-300 font-extrabold text-2xl sm:text-3xl">
                                        {{ $user->initials ?? 'US' }}
                                    </span>
                                </template>
                            </div>
                        </div>

                        <!-- Info & Action Buttons -->
                        <div class="flex-1 space-y-2.5 text-center sm:text-left w-full">
                            <div>
                                <h4 class="text-xs sm:text-sm font-bold text-[#0c2a55] flex items-center justify-center sm:justify-start gap-2">
                                    <span>Foto Profil Pengguna</span>
                                    <span class="text-[10px] px-2 py-0.5 rounded-full font-medium bg-blue-100 text-[#0066d6]">Opsional</span>
                                </h4>
                                <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5">
                                    Unggah foto formal Anda untuk identitas akun. Dilengkapi fitur crop &amp; penyesuaian posisi foto.
                                </p>
                            </div>

                            <!-- Hidden File Input -->
                            <input type="file" 
                                   id="foto_profil" 
                                   name="foto_profil" 
                                   accept="image/jpeg,image/png,image/jpg,image/webp" 
                                   class="hidden" 
                                   x-ref="photoInput"
                                   @change="handlePhotoUpload($event)" />
                            <input type="hidden" name="hapus_foto_profil" :value="hapusFoto ? '1' : '0'" />

                            <!-- Buttons -->
                            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5">
                                <button type="button" 
                                        @click="$refs.photoInput.click()" 
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-gray-50 border border-gray-300 hover:border-gray-400 text-gray-700 text-xs font-semibold rounded-xl shadow-xs transition cursor-pointer">
                                    <svg class="w-4 h-4 text-[#0066d6]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span x-text="photoPreview || (@js($user->foto_profil_url ? true : false) && !hapusFoto) ? 'Ganti Foto' : 'Pilih Foto'">Pilih Foto</span>
                                </button>

                                <button type="button" 
                                        x-show="rawPhotoSource && photoPreview"
                                        @click="cropModalOpen = true; $nextTick(() => { initCropper(); })" 
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-50 hover:bg-blue-100 border border-blue-200 text-[#0066d6] text-xs font-semibold rounded-xl shadow-xs transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>Sesuaikan / Crop Ulang</span>
                                </button>

                                <button type="button" 
                                        x-show="photoPreview || (@js($user->foto_profil_url ? true : false) && !hapusFoto)"
                                        @click="removePhoto()" 
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-red-50 border border-red-200 hover:border-red-300 text-red-600 text-xs font-semibold rounded-xl shadow-xs transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    <span>Hapus Foto</span>
                                </button>

                                <span x-show="photoPreview" class="text-[11px] text-emerald-600 font-semibold flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Foto siap disimpan
                                </span>
                                <span x-show="hapusFoto && !photoPreview" class="text-[11px] text-amber-600 font-semibold flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    Foto akan dihapus saat disimpan
                                </span>
                            </div>

                            @error('foto_profil')
                                <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Grid Data Diri Pokok -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Nama Lengkap -->
                        <div>
                            <label for="name" class="block text-xs font-semibold text-gray-700 mb-1">
                                Nama Lengkap <span class="text-red-500">*</span>
                            </label>
                            <input id="name" 
                                   name="name" 
                                   type="text" 
                                   value="{{ old('name', $user->name) }}" 
                                   required 
                                   class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('name') border-red-500 @enderror" />
                            @error('name')
                                <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Alamat Email -->
                        <div>
                            <label for="email" class="block text-xs font-semibold text-gray-700 mb-1">
                                Alamat Email <span class="text-red-500">*</span>
                            </label>
                            <input id="email" 
                                   name="email" 
                                   type="email" 
                                   value="{{ old('email', $user->email) }}" 
                                   required 
                                   class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('email') border-red-500 @enderror" />
                            @error('email')
                                <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- NIK -->
                        <div>
                            <label for="nik" class="block text-xs font-semibold text-gray-700 mb-1">
                                Nomor Induk Kependudukan (NIK)
                            </label>
                            @php
                                $displayNik = old('nik', $user->nik);
                                if (is_string($displayNik) && str_starts_with($displayNik, 'eyJ')) {
                                    try {
                                        while (str_starts_with($displayNik, 'eyJ')) {
                                            $displayNik = \Illuminate\Support\Facades\Crypt::decryptString($displayNik);
                                        }
                                    } catch (\Throwable) {
                                        $displayNik = '';
                                    }
                                }
                            @endphp
                            <input id="nik" 
                                   name="nik" 
                                   type="text" 
                                   maxlength="16"
                                   placeholder="16 digit angka NIK"
                                   value="{{ $displayNik }}" 
                                   class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('nik') border-red-500 @enderror" />
                            @error('nik')
                                <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Nomor WhatsApp / HP -->
                        <div>
                            <label for="phone" class="block text-xs font-semibold text-gray-700 mb-1">
                                Nomor WhatsApp / HP
                            </label>
                            <input id="phone" 
                                   name="phone" 
                                   type="text" 
                                   placeholder="Contoh: 081234567890"
                                   value="{{ old('phone', $user->phone) }}" 
                                   class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('phone') border-red-500 @enderror" />
                            @error('phone')
                                <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Pekerjaan / Profesi -->
                        <div class="sm:col-span-2">
                            <label for="pekerjaan" class="block text-xs font-semibold text-gray-700 mb-1">
                                Pekerjaan / Profesi
                            </label>
                            <input id="pekerjaan" 
                                   name="pekerjaan" 
                                   type="text" 
                                   x-model="pekerjaan"
                                   placeholder="Contoh: Notaris, Advokat, Wiraswasta, Pegawai Swasta, dll"
                                   class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('pekerjaan') border-red-500 @enderror" />
                            @error('pekerjaan')
                                <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Panel Khusus Notaris -->
                    <div x-show="pekerjaan === 'Notaris' || {{ $user->isNotaris() ? 'true' : 'false' }}" 
                         class="p-5 bg-blue-50/60 border border-blue-200/80 rounded-2xl space-y-4">
                        <div class="flex items-center gap-2.5 pb-2 border-b border-blue-200">
                            <div class="w-7 h-7 rounded-lg bg-[#0066d6] text-white flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-xs sm:text-sm font-bold text-[#0c2a55]">Kelengkapan Berkas SK Notaris &amp; BA Sumpah Notaris</h4>
                                <p class="text-[11px] text-gray-500">Legalitas profesi Notaris untuk verifikasi penerbitan akta dan layanan wasiat.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <!-- Berkas SK Notaris -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Berkas SK Notaris
                                </label>

                                @if ($user->sk_notaris)
                                    <div class="mb-3 p-3 bg-white rounded-xl border border-blue-200 flex items-center justify-between gap-3 shadow-xs">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-gray-800 truncate">SK Notaris Tersimpan</p>
                                                <p class="text-[10px] text-gray-500">Berkas tersimpan aman</p>
                                            </div>
                                        </div>
                                        <a href="{{ route('secure.user-dokumen.show', [$user->id, 'sk_notaris']) }}" 
                                           target="_blank" 
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0066d6] hover:bg-[#0055b8] text-white font-semibold text-xs transition shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                            <span>Buka Berkas</span>
                                        </a>
                                    </div>
                                @endif

                                <div class="relative">
                                    <input id="sk_notaris" 
                                           name="sk_notaris" 
                                           type="file" 
                                           accept=".pdf,application/pdf"
                                           @change="skFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                           class="hidden" />
                                    <label for="sk_notaris" 
                                           class="flex flex-col items-center justify-center px-4 py-3.5 border-2 border-dashed border-blue-300 hover:border-[#0066d6] bg-white rounded-xl cursor-pointer transition text-center hover:bg-blue-50/50">
                                        <svg class="w-6 h-6 text-[#0066d6] mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                        </svg>
                                        <span x-show="!skFileName" class="text-xs font-semibold text-gray-700">
                                            {{ $user->sk_notaris ? 'Unggah Berkas Baru Pengganti' : 'Pilih Berkas SK Notaris' }}
                                        </span>
                                        <span x-show="skFileName" x-text="skFileName" class="text-xs font-bold text-[#0066d6] break-all"></span>
                                        <span class="text-[10px] text-gray-400 mt-1">Format PDF (Maks. 25MB)</span>
                                    </label>
                                </div>
                                @error('sk_notaris')
                                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Berkas BA Sumpah Notaris -->
                            @php
                                $profileBaSumpahFile = $user->berita_acara_sumpah ?: $user->sk_ppat;
                                $profileBaSumpahType = $user->berita_acara_sumpah ? 'berita_acara_sumpah' : 'sk_ppat';
                            @endphp
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Berkas BA Sumpah Notaris
                                </label>

                                @if ($profileBaSumpahFile)
                                    <div class="mb-3 p-3 bg-white rounded-xl border border-blue-200 flex items-center justify-between gap-3 shadow-xs">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-gray-800 truncate">BA Sumpah Notaris Tersimpan</p>
                                                <p class="text-[10px] text-gray-500">Berkas tersimpan aman</p>
                                            </div>
                                        </div>
                                        <a href="{{ route('secure.user-dokumen.show', [$user->id, $profileBaSumpahType]) }}" 
                                           target="_blank" 
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0066d6] hover:bg-[#0055b8] text-white font-semibold text-xs transition shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                            <span>Buka Berkas</span>
                                        </a>
                                    </div>
                                @endif

                                <div class="relative">
                                    <input id="ba_sumpah_notaris" 
                                           name="ba_sumpah_notaris" 
                                           type="file" 
                                           accept=".pdf,application/pdf"
                                           @change="skPpatFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                           class="hidden" />
                                    <label for="ba_sumpah_notaris" 
                                           class="flex flex-col items-center justify-center px-4 py-3.5 border-2 border-dashed border-blue-300 hover:border-[#0066d6] bg-white rounded-xl cursor-pointer transition text-center hover:bg-blue-50/50">
                                        <svg class="w-6 h-6 text-[#0066d6] mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                        </svg>
                                        <span x-show="!skPpatFileName" class="text-xs font-semibold text-gray-700">
                                            {{ $profileBaSumpahFile ? 'Unggah Berkas Baru Pengganti' : 'Pilih Berkas BA Sumpah Notaris' }}
                                        </span>
                                        <span x-show="skPpatFileName" x-text="skPpatFileName" class="text-xs font-bold text-[#0066d6] break-all"></span>
                                        <span class="text-[10px] text-gray-400 mt-1">Format PDF (Maks. 25MB)</span>
                                    </label>
                                </div>
                                @error('ba_sumpah_notaris')
                                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Alamat Kantor Notaris -->
                            <div class="sm:col-span-2">
                                <label for="alamat_kantor" class="block text-xs font-semibold text-gray-700 mb-1">
                                    Alamat Kantor Notaris
                                </label>
                                <textarea id="alamat_kantor" 
                                          name="alamat_kantor" 
                                          rows="3" 
                                          placeholder="Alamat lengkap kantor notaris (Jalan, Nomor, Kecamatan, Kota/Kabupaten)"
                                          class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition resize-y @error('alamat_kantor') border-red-500 @enderror">{{ old('alamat_kantor', $user->alamat_kantor) }}</textarea>
                                @error('alamat_kantor')
                                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Panel Khusus Pengacara -->
                    <div x-show="pekerjaan === 'Pengacara' || {{ $user->isPengacara() ? 'true' : 'false' }}" 
                         class="p-5 bg-indigo-50/60 border border-indigo-200/80 rounded-2xl space-y-4">
                        <div class="flex items-center gap-2.5 pb-2 border-b border-indigo-200">
                            <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-xs sm:text-sm font-bold text-indigo-950">Kelengkapan Dokumen Pengacara / Advokat</h4>
                                <p class="text-[11px] text-gray-500">Legalitas Berita Acara Sumpah PT dan Kartu Identitas Advokat untuk verifikasi.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <!-- Berkas Berita Acara Sumpah PT -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    Berita Acara Sumpah Pengadilan Tinggi
                                </label>

                                @if ($user->berita_acara_sumpah)
                                    <div class="mb-3 p-3 bg-white rounded-xl border border-indigo-200 flex items-center justify-between gap-3 shadow-xs">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-gray-800 truncate">BA Sumpah PT Tersimpan</p>
                                                <p class="text-[10px] text-gray-500">Berkas tersimpan aman</p>
                                            </div>
                                        </div>
                                        <a href="{{ route('secure.user-dokumen.show', [$user->id, 'berita_acara_sumpah']) }}" 
                                           target="_blank" 
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs transition shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                            <span>Buka Berkas</span>
                                        </a>
                                    </div>
                                @endif

                                <div class="relative">
                                    <input id="berita_acara_sumpah" 
                                           name="berita_acara_sumpah" 
                                           type="file" 
                                           accept=".pdf,application/pdf"
                                           @change="baSumpahFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                           class="hidden" />
                                    <label for="berita_acara_sumpah" 
                                           class="flex flex-col items-center justify-center px-4 py-3.5 border-2 border-dashed border-indigo-300 hover:border-indigo-600 bg-white rounded-xl cursor-pointer transition text-center hover:bg-indigo-50/50">
                                        <svg class="w-6 h-6 text-indigo-600 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                        </svg>
                                        <span x-show="!baSumpahFileName" class="text-xs font-semibold text-gray-700">
                                            {{ $user->berita_acara_sumpah ? 'Unggah Berkas Baru Pengganti' : 'Pilih Berkas BA Sumpah PT' }}
                                        </span>
                                        <span x-show="baSumpahFileName" x-text="baSumpahFileName" class="text-xs font-bold text-indigo-600 break-all"></span>
                                        <span class="text-[10px] text-gray-400 mt-1">Format PDF (Maks. 25MB)</span>
                                    </label>
                                </div>
                                @error('berita_acara_sumpah')
                                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Berkas ID Card Pengacara -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">
                                    ID Card Pengacara / Advokat
                                </label>

                                @if ($user->id_card_pengacara)
                                    <div class="mb-3 p-3 bg-white rounded-xl border border-indigo-200 flex items-center justify-between gap-3 shadow-xs">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-gray-800 truncate">ID Card Tersimpan</p>
                                                <p class="text-[10px] text-gray-500">Berkas tersimpan aman</p>
                                            </div>
                                        </div>
                                        <a href="{{ route('secure.user-dokumen.show', [$user->id, 'id_card_pengacara']) }}" 
                                           target="_blank" 
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs transition shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                            <span>Buka Berkas</span>
                                        </a>
                                    </div>
                                @endif

                                <div class="relative">
                                    <input id="id_card_pengacara" 
                                           name="id_card_pengacara" 
                                           type="file" 
                                           accept=".pdf,application/pdf"
                                           @change="idCardFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                           class="hidden" />
                                    <label for="id_card_pengacara" 
                                           class="flex flex-col items-center justify-center px-4 py-3.5 border-2 border-dashed border-indigo-300 hover:border-indigo-600 bg-white rounded-xl cursor-pointer transition text-center hover:bg-indigo-50/50">
                                        <svg class="w-6 h-6 text-indigo-600 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                        </svg>
                                        <span x-show="!idCardFileName" class="text-xs font-semibold text-gray-700">
                                            {{ $user->id_card_pengacara ? 'Unggah Berkas Baru Pengganti' : 'Pilih Berkas ID Card' }}
                                        </span>
                                        <span x-show="idCardFileName" x-text="idCardFileName" class="text-xs font-bold text-indigo-600 break-all"></span>
                                        <span class="text-[10px] text-gray-400 mt-1">Format PDF (Maks. 25MB)</span>
                                    </label>
                                </div>
                                @error('id_card_pengacara')
                                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Alamat KTP & Domisili -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-3 border-t border-gray-100">
                        <!-- Alamat KTP -->
                        <div>
                            <label for="alamat_ktp" class="block text-xs font-semibold text-gray-700 mb-1">
                                Alamat Sesuai KTP
                            </label>
                            <textarea id="alamat_ktp" 
                                      name="alamat_ktp" 
                                      rows="3" 
                                      x-model="alamatKtp"
                                      @input="syncDomisili()"
                                      placeholder="Alamat lengkap sesuai identitas KTP"
                                      class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition resize-y @error('alamat_ktp') border-red-500 @enderror">{{ old('alamat_ktp', $user->alamat_ktp) }}</textarea>
                            @error('alamat_ktp')
                                <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Alamat Domisili -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="alamat_domisili" class="block text-xs font-semibold text-gray-700">
                                    Alamat Domisili Saat Ini
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs text-gray-600 hover:text-gray-900">
                                    <input type="checkbox" 
                                           x-model="domisiliSamaKtp" 
                                           @change="syncDomisili()"
                                           class="rounded border-gray-300 text-[#0066d6] focus:ring-[#0066d6] w-3.5 h-3.5">
                                    <span class="text-[11px] font-medium text-gray-500">Sama dengan KTP</span>
                                </label>
                            </div>
                            <textarea id="alamat_domisili" 
                                      name="alamat_domisili" 
                                      rows="3" 
                                      x-model="alamatDomisili"
                                      :readonly="domisiliSamaKtp"
                                      :class="{ 'bg-gray-100 text-gray-500 cursor-not-allowed': domisiliSamaKtp }"
                                      placeholder="Alamat tempat tinggal saat ini"
                                      class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition resize-y @error('alamat_domisili') border-red-500 @enderror">{{ old('alamat_domisili', $user->alamat_domisili) }}</textarea>
                            @error('alamat_domisili')
                                <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Tombol Simpan Perubahan -->
                    <div class="pt-4 border-t border-gray-100 flex items-center justify-end">
                        <button type="submit" 
                                class="inline-flex items-center gap-2 px-6 py-2.5 bg-[#0066d6] hover:bg-[#0055b8] text-white font-bold text-xs sm:text-sm rounded-xl shadow-sm transition hover:scale-[1.01] active:scale-[0.99] cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Simpan Perubahan Data</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= TAB 2: KEAMANAN KATA SANDI ================= -->
        <div x-show="activeTab === 'security'" x-cloak class="space-y-6">
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden max-w-2xl">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                    <h3 class="text-sm font-bold text-[#0c2a55]">Perbarui Kata Sandi</h3>
                    <p class="text-xs text-gray-500">Pastikan akun Anda menggunakan kata sandi yang aman dan tidak mudah ditebak.</p>
                </div>

                <form method="POST" action="{{ route('password.update') }}" class="p-6 space-y-4">
                    @csrf
                    @method('put')

                    <div>
                        <label for="current_password" class="block text-xs font-semibold text-gray-700 mb-1">
                            Kata Sandi Saat Ini <span class="text-red-500">*</span>
                        </label>
                        <input id="current_password" 
                               name="current_password" 
                               type="password" 
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('current_password', 'updatePassword') border-red-500 @enderror" />
                        @error('current_password', 'updatePassword')
                            <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-gray-700 mb-1">
                            Kata Sandi Baru <span class="text-red-500">*</span>
                        </label>
                        <input id="password" 
                               name="password" 
                               type="password" 
                               autocomplete="new-password"
                               placeholder="Minimal 8 karakter"
                               class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('password', 'updatePassword') border-red-500 @enderror" />
                        @error('password', 'updatePassword')
                            <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-gray-700 mb-1">
                            Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span>
                        </label>
                        <input id="password_confirmation" 
                               name="password_confirmation" 
                               type="password" 
                               autocomplete="new-password"
                               placeholder="Ulangi kata sandi baru"
                               class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('password_confirmation', 'updatePassword') border-red-500 @enderror" />
                        @error('password_confirmation', 'updatePassword')
                            <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex justify-end">
                        <button type="submit" 
                                class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#0066d6] hover:bg-[#0055b8] text-white font-bold text-xs sm:text-sm rounded-xl shadow-sm transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <span>Perbarui Kata Sandi</span>
                        </button>
                    </div>
                </form>
            </div>

            @if ($user->requiresGoogle2fa())
                <!-- Google Authenticator (2FA) Setup / Management -->
                <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden max-w-2xl"
                 x-data="{ showReset2fa: @js($errors->hasBag('twoFactorReset')), copied2fa: false }">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-[#0c2a55]">Autentikasi Dua Faktor (Google Authenticator)</h3>
                        <p class="text-xs text-gray-500">Setiap kali login ke akun PanduBHP, kode 6 digit dari Google Authenticator wajib dimasukkan.</p>
                    </div>
                    @if ($user->hasGoogle2faEnabled())
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Belum Setup
                        </span>
                    @endif
                </div>

                <div class="p-6 space-y-4">
                    @if (session('status') === 'two-factor-enabled')
                        <div class="text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl p-3">
                            Google Authenticator berhasil diaktifkan pada akun Anda.
                        </div>
                    @elseif (session('status') === 'two-factor-reset')
                        <div class="text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl p-3">
                            Perangkat Google Authenticator berhasil diperbarui.
                        </div>
                    @endif

                    @if (! $user->hasGoogle2faEnabled())
                        <div class="rounded-xl bg-amber-50/70 border border-amber-200 p-4 text-xs text-amber-900 space-y-1">
                            <p class="font-bold">Akun Anda belum terhubung dengan Google Authenticator.</p>
                            <p>Pindai QR Code di bawah menggunakan aplikasi Google Authenticator, lalu masukkan 6 digit kode untuk mengaktifkannya.</p>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-5 bg-gray-50 border border-gray-200 rounded-xl p-4">
                            <div class="bg-white p-2.5 rounded-xl border border-gray-200 shadow-xs shrink-0">
                                <div class="w-44 h-44 flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                                    {!! $twoFactorQrSvg !!}
                                </div>
                            </div>
                            <div class="space-y-2.5 w-full">
                                <p class="text-xs font-semibold text-gray-700">Kode Rahasia Manual:</p>
                                <div class="flex items-center justify-between gap-2 bg-white border border-gray-300 rounded-xl px-3 py-2">
                                    <code class="text-xs font-mono tracking-widest text-[#0c2a55] select-all">{{ $twoFactorSecret }}</code>
                                    <button type="button"
                                            @click="navigator.clipboard.writeText(@js($twoFactorSecret)); copied2fa = true; setTimeout(() => copied2fa = false, 2000)"
                                            class="px-2.5 py-1 text-[11px] font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition cursor-pointer shrink-0">
                                        <span x-show="!copied2fa">Salin</span>
                                        <span x-show="copied2fa" x-cloak class="text-emerald-600">Tersalin!</span>
                                    </button>
                                </div>
                                <p class="text-[11px] text-gray-500">Gunakan kode ini jika kamera tidak dapat memindai QR Code.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('profile.two-factor.enable') }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="two_factor_setup_code" class="block text-xs font-semibold text-gray-700 mb-1">
                                    Kode Verifikasi 6 Digit <span class="text-red-500">*</span>
                                </label>
                                <input id="two_factor_setup_code"
                                       name="code"
                                       type="text"
                                       inputmode="numeric"
                                       pattern="[0-9]{6}"
                                       maxlength="6"
                                       placeholder="000000"
                                       required
                                       class="w-full sm:w-56 px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-sm font-mono tracking-[0.35em] text-center text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('code', 'twoFactorSetup') border-red-500 @enderror" />
                                @error('code', 'twoFactorSetup')
                                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex justify-end pt-2 border-t border-gray-100">
                                <button type="submit"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#0066d6] hover:bg-[#0055b8] text-white font-bold text-xs sm:text-sm rounded-xl shadow-sm transition cursor-pointer">
                                    Aktifkan Google Authenticator
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-emerald-50/50 border border-emerald-200/80 rounded-xl p-4">
                            <div class="text-xs text-gray-700">
                                <p class="font-semibold text-emerald-900">Google Authenticator sudah terpasang di akun Anda.</p>
                                <p class="text-gray-500 mt-0.5">Diaktifkan pada {{ $user->google2fa_enabled_at?->translatedFormat('d F Y, H:i') }}</p>
                            </div>
                            <button type="button"
                                    @click="showReset2fa = !showReset2fa"
                                    class="px-3.5 py-2 text-xs font-semibold rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 transition cursor-pointer shrink-0">
                                <span x-text="showReset2fa ? 'Tutup Form Reset' : 'Ganti Perangkat / Reset'"></span>
                            </button>
                        </div>

                        <div x-show="showReset2fa" x-cloak class="space-y-4 pt-2 border-t border-gray-100">
                            <div class="flex flex-col sm:flex-row items-center gap-5 bg-gray-50 border border-gray-200 rounded-xl p-4">
                                <div class="bg-white p-2.5 rounded-xl border border-gray-200 shadow-xs shrink-0">
                                    <div class="w-44 h-44 flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                                        {!! $twoFactorQrSvg !!}
                                    </div>
                                </div>
                                <div class="space-y-2 w-full">
                                    <p class="text-xs font-semibold text-gray-700">Kode Rahasia Baru:</p>
                                    <div class="flex items-center justify-between gap-2 bg-white border border-gray-300 rounded-xl px-3 py-2">
                                        <code class="text-xs font-mono tracking-widest text-[#0c2a55] select-all">{{ $twoFactorSecret }}</code>
                                        <button type="button"
                                                @click="navigator.clipboard.writeText(@js($twoFactorSecret)); copied2fa = true; setTimeout(() => copied2fa = false, 2000)"
                                                class="px-2.5 py-1 text-[11px] font-semibold rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition cursor-pointer shrink-0">
                                            <span x-show="!copied2fa">Salin</span>
                                            <span x-show="copied2fa" x-cloak class="text-emerald-600">Tersalin!</span>
                                        </button>
                                    </div>
                                    <p class="text-[11px] text-gray-500">Pindai QR Code baru ini di perangkat baru Anda sebelum konfirmasi.</p>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('profile.two-factor.reset') }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="two_factor_reset_password" class="block text-xs font-semibold text-gray-700 mb-1">
                                        Kata Sandi Saat Ini <span class="text-red-500">*</span>
                                    </label>
                                    <input id="two_factor_reset_password"
                                           name="current_password"
                                           type="password"
                                           autocomplete="current-password"
                                           required
                                           placeholder="••••••••"
                                           class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('current_password', 'twoFactorReset') border-red-500 @enderror" />
                                    @error('current_password', 'twoFactorReset')
                                        <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="two_factor_reset_code" class="block text-xs font-semibold text-gray-700 mb-1">
                                        Kode OTP Baru (6 Digit) <span class="text-red-500">*</span>
                                    </label>
                                    <input id="two_factor_reset_code"
                                           name="code"
                                           type="text"
                                           inputmode="numeric"
                                           pattern="[0-9]{6}"
                                           maxlength="6"
                                           placeholder="000000"
                                           required
                                           class="w-full sm:w-56 px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-sm font-mono tracking-[0.35em] text-center text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#0066d6] focus:border-[#0066d6] transition @error('code', 'twoFactorReset') border-red-500 @enderror" />
                                    @error('code', 'twoFactorReset')
                                        <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="flex justify-end pt-2 border-t border-gray-100">
                                    <button type="submit"
                                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#0066d6] hover:bg-[#0055b8] text-white font-bold text-xs sm:text-sm rounded-xl shadow-sm transition cursor-pointer">
                                        Simpan Perangkat Baru
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
            @endif
        </div>

        <!-- ================= TAB 3: PENGATURAN & HAPUS AKUN ================= -->
        <div x-show="activeTab === 'account'" x-cloak class="space-y-6">
            <div class="bg-white rounded-2xl border border-red-200 shadow-xs overflow-hidden max-w-2xl">
                <div class="px-6 py-4 border-b border-red-100 bg-red-50/50 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-red-900">Hapus Akun Pengguna</h3>
                        <p class="text-xs text-red-600">Tindakan ini permanen dan akan menghapus seluruh data permohonan Anda.</p>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    <p class="text-xs text-gray-600 leading-relaxed">
                        Setelah akun Anda dihapus, semua data profil, histori berkas pengajuan wasiat, serta akses akun akan dibersihkan secara permanen. Pastikan Anda telah menyimpan dokumen atau arsip penting sebelum melanjutkan.
                    </p>

                    <div>
                        <button type="button" 
                                x-data=""
                                x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                                class="inline-flex items-center gap-2 px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Hapus Akun Saya Secara Permanen</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= MODAL CROP & PENYESUAIAN FOTO PROFIL ================= -->
        <div x-show="cropModalOpen" 
             x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto" 
             aria-labelledby="modal-crop-title" 
             role="dialog" 
             aria-modal="true">
            <!-- Backdrop -->
            <div x-show="cropModalOpen" 
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-[#0c2a55]/80 backdrop-blur-xs transition-opacity"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div x-show="cropModalOpen" 
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-2xl border border-gray-200">
                    
                    <!-- Modal Header -->
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-blue-100 text-[#0066d6] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 id="modal-crop-title" class="text-base font-bold text-[#0c2a55]">
                                    Sesuaikan &amp; Potong Foto Profil
                                </h3>
                                <p class="text-xs text-gray-500">
                                    Geser area kotak, perbesar, atau putar foto agar posisinya pas di dalam bingkai.
                                </p>
                            </div>
                        </div>
                        <button type="button" 
                                @click="closeCropModal()" 
                                class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 items-center">
                            <!-- Cropper Canvas Container -->
                            <div class="sm:col-span-2">
                                <div class="w-full h-72 sm:h-80 bg-slate-900 rounded-2xl overflow-hidden flex items-center justify-center relative shadow-inner">
                                    <template x-if="rawPhotoSource">
                                        <img x-ref="cropperImage" 
                                             :src="rawPhotoSource" 
                                             alt="Gambar untuk dipotong" 
                                             class="max-w-full block" 
                                             style="max-height: 320px;" />
                                    </template>
                                </div>
                                <p class="text-[11px] text-gray-500 text-center mt-2">
                                    Gunakan mouse / sentuhan untuk menggeser foto, atau scroll untuk zoom in / out.
                                </p>
                            </div>

                            <!-- Live Previews -->
                            <div class="flex flex-col items-center justify-center space-y-4 bg-slate-50/90 p-5 rounded-2xl border border-slate-200/80">
                                <span class="text-xs font-bold text-[#0c2a55] tracking-wide uppercase">
                                    Preview Hasil
                                </span>

                                <!-- Circle Preview -->
                                <div class="text-center space-y-1.5">
                                    <div class="crop-preview-circle w-24 h-24 rounded-full overflow-hidden mx-auto shadow-md ring-4 ring-white border-2 border-blue-400 bg-gray-200"></div>
                                    <p class="text-[11px] text-gray-600 font-medium">Bentuk Lingkaran</p>
                                </div>

                                <!-- Square Preview -->
                                <div class="text-center space-y-1.5">
                                    <div class="crop-preview-square w-16 h-16 rounded-2xl overflow-hidden mx-auto shadow-sm ring-2 ring-white border border-gray-300 bg-gray-200"></div>
                                    <p class="text-[11px] text-gray-400">Bentuk Persegi</p>
                                </div>
                            </div>
                        </div>

                        <!-- Tool Buttons (Zoom & Rotate) -->
                        <div class="flex flex-wrap items-center justify-between gap-3 p-3 bg-gray-50 rounded-xl border border-gray-200">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-semibold text-gray-600 mr-1">Zoom:</span>
                                <button type="button" 
                                        @click="zoomIn()" 
                                        title="Perbesar" 
                                        class="p-2 bg-white hover:bg-gray-100 border border-gray-200 rounded-lg text-gray-700 shadow-2xs transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                </button>
                                <button type="button" 
                                        @click="zoomOut()" 
                                        title="Perkecil" 
                                        class="p-2 bg-white hover:bg-gray-100 border border-gray-200 rounded-lg text-gray-700 shadow-2xs transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                                </button>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-semibold text-gray-600 mr-1">Putar:</span>
                                <button type="button" 
                                        @click="rotateLeft()" 
                                        title="Putar Kiri 90°" 
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-white hover:bg-gray-100 border border-gray-200 rounded-lg text-xs font-medium text-gray-700 shadow-2xs transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v2m0 0l-3-3m3 3l3-3M3 10l3-3M3 10l3 3"/></svg>
                                    -90°
                                </button>
                                <button type="button" 
                                        @click="rotateRight()" 
                                        title="Putar Kanan 90°" 
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-white hover:bg-gray-100 border border-gray-200 rounded-lg text-xs font-medium text-gray-700 shadow-2xs transition">
                                    +90°
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 10H11a5 5 0 00-5 5v2m0 0l3-3m-3 3l-3-3m17-7l-3-3m3 3l-3 3"/></svg>
                                </button>
                            </div>

                            <div>
                                <button type="button" 
                                        @click="resetCrop()" 
                                        class="inline-flex items-center gap-1 px-3 py-1.5 bg-white hover:bg-gray-100 border border-gray-200 rounded-lg text-xs font-medium text-gray-600 shadow-2xs transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    Reset Posisi
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex items-center justify-end gap-3">
                        <button type="button" 
                                @click="closeCropModal()" 
                                class="px-4 py-2.5 rounded-xl text-xs font-semibold text-gray-700 bg-white hover:bg-gray-100 border border-gray-300 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="button" 
                                @click="applyCrop()" 
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-[#0066d6] hover:bg-[#0052b3] shadow-md shadow-blue-500/20 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Terapkan &amp; Gunakan Foto</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Akun -->
    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 space-y-5">
            @csrf
            @method('delete')

            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900">
                        Konfirmasi Penghapusan Akun
                    </h2>
                    <p class="text-xs text-gray-500">
                        Ketik kata sandi Anda untuk memverifikasi bahwa Anda adalah pemilik sah akun ini.
                    </p>
                </div>
            </div>

            <div>
                <input id="password_delete"
                       name="password"
                       type="password"
                       class="w-full px-3.5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 transition"
                       placeholder="Masukkan kata sandi Anda..." />
                @error('password', 'userDeletion')
                    <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" 
                        x-on:click="$dispatch('close')" 
                        class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-xs rounded-xl transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-xl transition shadow-xs cursor-pointer">
                    Ya, Hapus Akun
                </button>
            </div>
        </form>
    </x-modal>

</x-portal-layout>
