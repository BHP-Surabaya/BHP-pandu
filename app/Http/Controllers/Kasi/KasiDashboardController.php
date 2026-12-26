<?php

namespace App\Http\Controllers\Kasi;

use App\Http\Controllers\Controller;
use App\Models\Permohonan;
use App\Services\AuditLogger;
use App\Services\WorkingDaySlaService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KasiDashboardController extends Controller
{
    public const MAX_FAIRNESS_GAP = 2;

    /**
     * Daftar petugas resmi per jenjang Kurator Keperdataan.
     *
     * @return array<string, array{label: string, max_select: int|null, members: list<string>}>
     */
    public static function kuratorTiers(): array
    {
        return [
            'pertama' => [
                'label' => 'KURATOR KEPERDATAAN PERTAMA',
                'max_select' => 1,
                'members' => ['Iman', 'Rahmat', 'Januar'],
            ],
            'muda' => [
                'label' => 'KURATOR KEPERDATAAN MUDA',
                'max_select' => 1,
                'members' => ['Lutfy', 'Kemal', 'Maya'],
            ],
            'madya' => [
                'label' => 'KURATOR KEPERDATAAN MADYA',
                'max_select' => 1,
                'members' => ['Inara', 'Lisa'],
            ],
        ];
    }

    /**
     * Hitung beban disposisi aktif real-time dan status pemerataan tiap petugas per jenjang.
     *
     * @return array{
     *     tiers: array<string, array{
     *         label: string,
     *         max_select: int|null,
     *         min_count: int,
     *         members: list<array{name: string, tier: string, active_count: int, diff: int, is_recommended: bool, is_overloaded: bool}>
     *     }>,
     *     auto_team: list<string>,
     *     member_index: array<string, array{name: string, tier: string, active_count: int, diff: int, is_recommended: bool, is_overloaded: bool}>
     * }
     */
    public static function buildKuratorWorkload(): array
    {
        $activePicStrings = Permohonan::whereNotIn('status', ['draft', 'selesai', 'ditolak'])
            ->whereNotNull('disposisi_pic')
            ->pluck('disposisi_pic');

        $tiers = [];
        $autoTeam = [];
        $memberIndex = [];

        foreach (self::kuratorTiers() as $tierKey => $tierConfig) {
            $counts = [];
            foreach ($tierConfig['members'] as $memberName) {
                $pattern = '/\b'.preg_quote($memberName, '/').'\b/i';
                $counts[$memberName] = $activePicStrings->filter(
                    fn (?string $picStr): bool => $picStr !== null && preg_match($pattern, $picStr) === 1
                )->count();
            }

            $minCount = $counts === [] ? 0 : min($counts);
            $members = [];
            $pickedAuto = false;

            foreach ($tierConfig['members'] as $memberName) {
                $activeCount = $counts[$memberName] ?? 0;
                $diff = $activeCount - $minCount;
                $isRecommended = $activeCount === $minCount;

                if ($isRecommended && ! $pickedAuto) {
                    $autoTeam[] = $memberName;
                    $pickedAuto = true;
                }

                $memberData = [
                    'name' => $memberName,
                    'tier' => $tierKey,
                    'active_count' => $activeCount,
                    'diff' => $diff,
                    'is_recommended' => $isRecommended,
                    'is_overloaded' => $diff > self::MAX_FAIRNESS_GAP,
                ];

                $members[] = $memberData;
                $memberIndex[strtolower($memberName)] = $memberData;
            }

            $tiers[$tierKey] = [
                'label' => $tierConfig['label'],
                'max_select' => $tierConfig['max_select'],
                'min_count' => $minCount,
                'members' => $members,
            ];
        }

        return [
            'tiers' => $tiers,
            'auto_team' => $autoTeam,
            'member_index' => $memberIndex,
        ];
    }

    /**
     * Query layanan baru yang siap didisposisikan oleh KASI (PNBP sudah lunas atau tanpa voucher).
     */
    private static function perluDisposisiQuery(): Builder
    {
        return Permohonan::whereIn('status', ['menunggu_verifikasi', 'disetujui_pertama', 'menunggu_disposisi'])
            ->whereNull('disposisi_pic')
            ->where(function (Builder $query): void {
                $query->whereDoesntHave('voucher')
                    ->orWhereHas('voucher', function (Builder $voucherQuery): void {
                        $voucherQuery->whereIn('status_pembayaran', ['lunas', 'sudah_bayar']);
                    });
            });
    }

    /**
     * Hitung jumlah layanan baru yang perlu didisposisikan oleh KASI.
     */
    public static function getPerluDisposisiCount(): int
    {
        WorkingDaySlaService::syncOverdueBendaharaVouchers();

        return self::perluDisposisiQuery()->count();
    }

    /**
     * Tampilkan halaman utama dashboard KASI (Kepala Seksi).
     */
    public function index(Request $request): View
    {
        WorkingDaySlaService::syncOverdueBendaharaVouchers();

        // 1. Layanan Baru (Belum Didisposisikan)
        $permohonanBaru = self::perluDisposisiQuery()
            ->with(['user', 'pewasiat', 'voucher'])
            ->latest()
            ->get();

        $layananBaru = $permohonanBaru->map(function (Permohonan $item) {
            return [
                'id' => $item->id,
                'nomor_layanan' => $item->nomor_permohonan ?: ('W15.AHU-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)),
                'jenis_layanan' => $item->jenis_layanan === 'skhw' ? 'SKHW' : 'Wasiat',
                'detail_layanan' => $item->jenis_layanan_label,
                'pemohon' => $item->user?->name ?? 'Pemohon',
                'tanggal_masuk' => $item->created_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y'),
                'waktu_masuk' => $item->created_at ? 'Pukul '.$item->created_at->format('H.i') : 'Pukul 10.00',
                'tipe_badge' => $item->jenis_layanan === 'skhw' ? 'sky' : 'purple',
                'status_verifikasi' => $item->status,
            ];
        })->all();

        // 2. Pemantauan SLA Aktif (hanya layanan yang sudah didisposisikan / berjalan dan belum close case)
        $permohonanSla = Permohonan::with(['user', 'pewasiat', 'voucher', 'auditLogs'])
            ->whereNotIn('status', ['draft', 'selesai', 'ditolak'])
            ->where(function (Builder $query): void {
                $query->whereNotNull('disposisi_pic')
                    ->orWhereIn('status', ['disetujui_pertama', 'proses_muda', 'proses_madya']);
            })
            ->latest('tanggal_disposisi')
            ->get();

        $pemantauanSla = $permohonanSla->map(function (Permohonan $item) {
            $sla = WorkingDaySlaService::computeKasiSla($item);
            $hariBerjalan = $sla['sla_hari_berjalan'];
            $sisaHari = $sla['sla_hari_tersisa'];
            $stage = $this->resolveStageProgress($item);

            $level = 'normal';
            $statusLabel = 'NORMAL';
            if ($sla['is_overdue']) {
                $level = 'danger';
                $statusLabel = 'TERLAMBAT';
            } elseif ($hariBerjalan >= 13) {
                $level = 'danger';
                $statusLabel = 'MENDESAK';
            } elseif ($hariBerjalan >= 8) {
                $level = 'warning';
                $statusLabel = 'PERHATIAN';
            }

            return [
                'id' => $item->id,
                'nomor_layanan' => $item->nomor_permohonan ?: ('W15.AHU-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)),
                'jenis_layanan' => $item->jenis_layanan === 'skhw' ? 'SKHW' : 'Wasiat',
                'detail_layanan' => $item->jenis_layanan_label,
                'pemohon' => $item->user?->name ?? 'Pemohon',
                'nama_pewasiat' => $item->pewasiat?->nama_lengkap ?? '-',
                'tanggal_disposisi' => $item->tanggal_disposisi?->translatedFormat('d M Y') ?? $item->created_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y'),
                'status_layanan' => $stage['label'],
                'stage_level' => $stage['level'],
                'stage_durasi' => $stage['durasi'],
                'pic' => $item->disposisi_pic ? explode(', ', $item->disposisi_pic) : ['Kurator Keperdataan Pertama'],
                'sla_hari' => $hariBerjalan,
                'sla_label' => "Hari ke-{$hariBerjalan}",
                'sla_sisa' => $sisaHari,
                'sla_status' => $statusLabel,
                'sla_level' => $level,
                'batas_waktu' => $sla['batas_sla'],
                'tipe_badge' => $item->jenis_layanan === 'skhw' ? 'sky' : 'purple',
                'catatan' => $item->disposisi_kasi ?? $item->catatan_petugas ?? 'Dalam proses telaah berkas',
            ];
        })->all();

        // 3. Disposisi Selesai (sudah didisposisikan)
        $disposisiSelesai = Permohonan::with(['user', 'pewasiat'])
            ->whereNotNull('disposisi_pic')
            ->latest('tanggal_disposisi')
            ->take(15)
            ->get()
            ->map(function (Permohonan $item) {
                return [
                    'id' => $item->id,
                    'nomor_layanan' => $item->nomor_permohonan ?: ('W15.AHU-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)),
                    'jenis_layanan' => $item->jenis_layanan === 'skhw' ? 'SKHW' : 'Wasiat',
                    'detail_layanan' => $item->jenis_layanan_label,
                    'pemohon' => $item->user?->name ?? 'Pemohon',
                    'tanggal_disposisi' => $item->tanggal_disposisi?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y'),
                    'pic' => $item->disposisi_pic ? explode(', ', $item->disposisi_pic) : ['Kurator Pertama'],
                    'prioritas' => ucfirst($item->disposisi_prioritas ?? 'Biasa'),
                    'tipe_badge' => $item->jenis_layanan === 'skhw' ? 'sky' : 'purple',
                    'status_layanan' => $item->status_label,
                ];
            })->all();

        // 4. Pemeriksaan Selesai (status: selesai)
        $pemeriksaanSelesai = Permohonan::with(['user', 'pewasiat', 'voucher'])
            ->where('status', 'selesai')
            ->latest('updated_at')
            ->take(15)
            ->get()
            ->map(function (Permohonan $item) {
                $startAt = WorkingDaySlaService::kasiSlaStartAt($item);
                $durasiHari = WorkingDaySlaService::elapsedWorkingDays($startAt, $item->updated_at ?? now());

                return [
                    'id' => $item->id,
                    'nomor_layanan' => $item->nomor_permohonan ?: ('W15.AHU-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)),
                    'jenis_layanan' => $item->jenis_layanan === 'skhw' ? 'SKHW' : 'Wasiat',
                    'detail_layanan' => $item->jenis_layanan_label,
                    'pemohon' => $item->user?->name ?? 'Pemohon',
                    'tanggal_selesai' => $item->updated_at?->translatedFormat('d M Y') ?? now()->translatedFormat('d M Y'),
                    'durasi_layanan' => "{$durasiHari} hari kalender",
                    'status' => 'Selesai',
                    'keterangan_hasil' => $item->nomor_berita_acara ? "BA: {$item->nomor_berita_acara}" : 'Layanan telah diselesaikan',
                    'tipe_badge' => $item->jenis_layanan === 'skhw' ? 'sky' : 'purple',
                ];
            })->all();

        // Filter pencarian jika ada
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $layananBaru = array_values(array_filter($layananBaru, function ($item) use ($search) {
                return str_contains(strtolower($item['nomor_layanan']), strtolower($search))
                    || str_contains(strtolower($item['pemohon']), strtolower($search));
            }));
        }

        $totalLayananBaru = count($layananBaru);
        $totalSla = count($pemantauanSla);

        $workload = self::buildKuratorWorkload();
        $kuratorTiers = $workload['tiers'];
        $autoBalancedTeam = $workload['auto_team'];
        $maxFairnessGap = self::MAX_FAIRNESS_GAP;

        $kuratorList = [
            'Kurator Keperdataan Pertama' => ['Iman, S.H.', 'Rahmat, S.H.', 'Januar, S.H.'],
            'Kurator Keperdataan Muda' => ['Lutfy, S.H.', 'Kemal, S.H.', 'Maya, S.H.'],
            'Kurator Keperdataan Madya' => ['Inara, S.H., M.H.', 'Lisa, S.H.'],
        ];
        $petugasList = ['Iman, S.H.', 'Rahmat, S.H.', 'Januar, S.H.', 'Lutfy, S.H.', 'Kemal, S.H.', 'Maya, S.H.', 'Inara, S.H., M.H.', 'Lisa, S.H.'];

        $stats = [
            'perlu_disposisi' => $totalLayananBaru,
            'sla_berjalan' => $totalSla,
            'sla_mendesak' => collect($pemantauanSla)->where('sla_level', 'danger')->count(),
            'sla_perhatian' => collect($pemantauanSla)->where('sla_level', 'warning')->count(),
            'sla_normal' => collect($pemantauanSla)->where('sla_level', 'normal')->count(),
            'total_selesai' => count($pemeriksaanSelesai),
        ];

        return view('kasi.dashboard', compact(
            'layananBaru',
            'pemantauanSla',
            'disposisiSelesai',
            'pemeriksaanSelesai',
            'totalLayananBaru',
            'totalSla',
            'kuratorList',
            'kuratorTiers',
            'autoBalancedTeam',
            'maxFairnessGap',
            'petugasList',
            'stats',
            'search'
        ));
    }

    /**
     * Tampilkan halaman riwayat layanan yang sudah selesai / ditutup (close case).
     */
    public function history(Request $request): View
    {
        $query = Permohonan::with(['user', 'pewasiat', 'voucher'])
            ->whereIn('status', ['selesai', 'ditolak'])
            ->latest('updated_at');

        if ($request->filled('q')) {
            $q = strtolower(trim((string) $request->query('q')));
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor_permohonan', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"));
            });
        }

        $permohonans = $query->get();

        $historyLayanan = $permohonans->map(function (Permohonan $item) {
            $created = $item->created_at ?? now();
            $selesai = $item->updated_at ?? now();
            $durasi = WorkingDaySlaService::elapsedWorkingDays(WorkingDaySlaService::kasiSlaStartAt($item), $selesai);

            return [
                'id' => $item->id,
                'nomor_layanan' => $item->nomor_permohonan ?: ('W15.AHU-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)),
                'jenis_layanan' => $item->jenis_layanan === 'skhw' ? 'SKHW' : 'Wasiat',
                'detail_layanan' => $item->jenis_layanan_label,
                'pemohon' => $item->user?->name ?? 'Pemohon',
                'tanggal_masuk' => $created->translatedFormat('d M Y'),
                'tanggal_masuk_iso' => $created->format('Y-m-d'),
                'tanggal_disposisi' => $item->tanggal_disposisi?->translatedFormat('d M Y') ?? $created->translatedFormat('d M Y'),
                'tanggal_disposisi_iso' => $item->tanggal_disposisi?->format('Y-m-d') ?? $created->format('Y-m-d'),
                'tanggal_selesai' => $selesai?->translatedFormat('d M Y') ?? '-',
                'tanggal_selesai_iso' => $selesai?->format('Y-m-d') ?? '',
                'durasi_layanan' => "{$durasi} hari kalender",
                'status' => $item->status_label,
                'keterangan_hasil' => $item->disposisi_pic ? "Disposisi ke: {$item->disposisi_pic}" : 'Menunggu tindakan',
                'tipe_badge' => $item->jenis_layanan === 'skhw' ? 'sky' : 'purple',
            ];
        })->all();

        $rawHistoryLayanan = $historyLayanan;

        if ($request->filled('start_date')) {
            $startDate = (string) $request->query('start_date');
            $dateField = $request->query('date_field', 'tanggal_masuk') === 'tanggal_selesai' ? 'tanggal_selesai_iso' : 'tanggal_disposisi_iso';
            $historyLayanan = array_values(array_filter($historyLayanan, function ($item) use ($startDate, $dateField) {
                return ! empty($item[$dateField]) && $item[$dateField] >= $startDate;
            }));
        }

        if ($request->filled('end_date')) {
            $endDate = (string) $request->query('end_date');
            $dateField = $request->query('date_field', 'tanggal_masuk') === 'tanggal_selesai' ? 'tanggal_selesai_iso' : 'tanggal_disposisi_iso';
            $historyLayanan = array_values(array_filter($historyLayanan, function ($item) use ($endDate, $dateField) {
                return ! empty($item[$dateField]) && $item[$dateField] <= $endDate;
            }));
        }

        $statsHistory = [
            'layanan_masuk' => count($historyLayanan),
            'jenis_skhw' => collect($historyLayanan)->where('jenis_layanan', 'SKHW')->count(),
            'jenis_wasiat' => collect($historyLayanan)->where('jenis_layanan', 'Wasiat')->count(),
            'sla_merah' => 0,
            'sla_kuning' => 0,
            'sla_hijau' => count($historyLayanan),
            'layanan_selesai' => collect($historyLayanan)->where('status', 'Selesai')->count(),
        ];

        return view('kasi.history', compact('historyLayanan', 'rawHistoryLayanan', 'statsHistory'));
    }

    /**
     * Proses disposisi layanan oleh Kasi ke Tim Petugas PIC (Pertama, Muda, Madya).
     *
     * @throws ValidationException
     */
    public function disposisi(Request $request, string|int $id): RedirectResponse
    {
        $validated = $request->validate([
            'pic' => ['required', 'array', 'size:3'],
            'pic.*' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'prioritas' => ['nullable', 'string', 'in:biasa,mendesak,sangat_mendesak'],
            'override_fairness' => ['nullable', 'boolean'],
        ], [
            'pic.required' => 'Tim petugas PIC wajib dipilih.',
            'pic.size' => 'Setiap tim disposisi wajib memilih tepat 1 Kurator Pertama, 1 Kurator Muda, dan 1 Kurator Madya.',
        ]);

        $permohonan = Permohonan::findOrFail($id);
        $workload = self::buildKuratorWorkload();
        $memberIndex = $workload['member_index'];

        $selectedByTier = [
            'pertama' => [],
            'muda' => [],
            'madya' => [],
        ];
        $overloadedMembers = [];

        foreach ($validated['pic'] as $rawPic) {
            $matchedMember = null;
            foreach ($memberIndex as $memberData) {
                if (preg_match('/\b'.preg_quote($memberData['name'], '/').'\b/i', $rawPic) === 1) {
                    $matchedMember = $memberData;
                    break;
                }
            }

            if ($matchedMember === null) {
                throw ValidationException::withMessages([
                    'pic' => "Petugas PIC \"{$rawPic}\" tidak terdaftar pada daftar Kurator Keperdataan.",
                ]);
            }

            if (! in_array($matchedMember['name'], $selectedByTier[$matchedMember['tier']], true)) {
                $selectedByTier[$matchedMember['tier']][] = $matchedMember['name'];

                if ($matchedMember['is_overloaded']) {
                    $overloadedMembers[] = $matchedMember;
                }
            }
        }

        foreach (['pertama', 'muda', 'madya'] as $tierKey) {
            if (count($selectedByTier[$tierKey]) !== 1) {
                throw ValidationException::withMessages([
                    'pic' => 'Setiap tim disposisi wajib memilih tepat 1 Kurator Pertama, 1 Kurator Muda, dan 1 Kurator Madya.',
                ]);
            }
        }

        $overrideFairness = $request->boolean('override_fairness');
        $catatan = trim((string) ($validated['catatan'] ?? ''));

        if ($overloadedMembers !== [] && (! $overrideFairness || $catatan === '')) {
            $overloadedNames = collect($overloadedMembers)
                ->map(fn (array $m): string => "{$m['name']} (+{$m['diff']} dari beban terendah)")
                ->implode(', ');

            throw ValidationException::withMessages([
                'pic' => "Petugas {$overloadedNames} melebihi batas selisih pemerataan (+".self::MAX_FAIRNESS_GAP.'). Pilih petugas dengan beban lebih rendah atau centang pengecualian beserta alasannya.',
                'catatan' => 'Alasan wajib diisi apabila memilih petugas di luar batas pemerataan beban.',
            ]);
        }

        $orderedPics = array_merge(
            $selectedByTier['pertama'],
            $selectedByTier['muda'],
            $selectedByTier['madya']
        );
        $picStr = implode(', ', $orderedPics);
        $prioritas = $validated['prioritas'] ?? 'biasa';
        $nextStatus = match ($permohonan->status) {
            'disetujui_pertama' => 'proses_muda',
            'draft', 'menunggu_disposisi', null, '' => 'menunggu_verifikasi',
            default => $permohonan->status,
        };

        $permohonan->update([
            'disposisi_pic' => $picStr,
            'disposisi_kasi' => $catatan !== '' ? $catatan : 'Telah didisposisikan oleh Kepala Seksi.',
            'disposisi_prioritas' => $prioritas,
            'tanggal_disposisi' => now(),
            'status' => $nextStatus,
        ]);

        $user = auth()->user();
        AuditLogger::log(
            action: 'disposisi_kasi',
            permohonan: $permohonan,
            description: "Kasi {$user->name} melakukan disposisi permohonan {$permohonan->nomor_permohonan} kepada tim PIC ({$picStr}) dengan prioritas {$prioritas}.",
            resource: $permohonan,
            details: [
                'pic' => $orderedPics,
                'tim' => $selectedByTier,
                'prioritas' => $prioritas,
                'override_fairness' => $overrideFairness,
            ]
        );

        return redirect()->route('kasi.dashboard')
            ->with('success', "Layanan {$permohonan->nomor_permohonan} berhasil didisposisikan ke Tim PIC: {$picStr}");
    }

    /**
     * Proses aksi konfirmasi tindak lanjut SLA.
     */
    public function tindakLanjut(Request $request, string|int $id): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_keterlambatan' => ['required_without:aksi', 'nullable', 'string', 'max:1000'],
            'komitmen_penyelesaian' => ['required_without:aksi', 'nullable', 'string', 'max:1000'],
            'aksi' => ['nullable', 'string', 'in:kirim_pengingat,perpanjang_sla,tandai_selesai'],
            'pesan' => ['nullable', 'string', 'max:500'],
        ]);

        $permohonan = Permohonan::findOrFail($id);
        $user = auth()->user();

        if (($validated['aksi'] ?? null) === 'tandai_selesai') {
            $permohonan->update(['status' => 'selesai']);

            AuditLogger::log(
                action: 'tindak_lanjut_sla_kasi',
                permohonan: $permohonan,
                description: "Kasi {$user->name} menandai layanan {$permohonan->nomor_permohonan} sebagai selesai melalui tindak lanjut SLA.",
                resource: $permohonan,
                details: ['aksi' => 'tandai_selesai']
            );

            return redirect()->route('kasi.dashboard')
                ->with('success', "Tindak lanjut {$permohonan->nomor_permohonan} berhasil: Status telah ditandai Selesai.");
        }

        if (! empty($validated['alasan_keterlambatan'])) {
            $permohonan->update([
                'disposisi_kasi' => "Alasan: {$validated['alasan_keterlambatan']}. Komitmen: {$validated['komitmen_penyelesaian']}",
            ]);
        }

        AuditLogger::log(
            action: 'tindak_lanjut_sla_kasi',
            permohonan: $permohonan,
            description: "Kasi {$user->name} menyimpan konfirmasi tindak lanjut SLA untuk permohonan {$permohonan->nomor_permohonan}.",
            resource: $permohonan,
            details: [
                'aksi' => $validated['aksi'] ?? 'konfirmasi_sla',
                'alasan_keterlambatan' => $validated['alasan_keterlambatan'] ?? null,
                'komitmen_penyelesaian' => $validated['komitmen_penyelesaian'] ?? null,
            ]
        );

        return redirect()->route('kasi.dashboard')
            ->with('success', "Konfirmasi tindak lanjut untuk {$permohonan->nomor_permohonan} berhasil disimpan.");
    }

    /**
     * Resolve the current Kurator stage (Pertama / Muda / Madya) and how long the application has been there.
     *
     * @return array{label: string, level: string, durasi: string}
     */
    private function resolveStageProgress(Permohonan $item): array
    {
        $logs = $item->auditLogs;

        if ($item->status === 'proses_madya') {
            $reactivatedLog = $logs->firstWhere('action', 'aktifkan_kembali_madya');
            $enteredMadyaLog = $reactivatedLog ?? $logs
                ->sortBy('created_at')
                ->first(fn ($log): bool => $log->action === 'jadwal_muda');
            $enteredAt = $enteredMadyaLog?->created_at
                ?? $item->updated_at
                ?? $item->tanggal_diverifikasi
                ?? $item->tanggal_disposisi
                ?? $item->created_at
                ?? now();

            return [
                'label' => 'Sampai Kurator Madya',
                'level' => 'madya',
                'durasi' => $this->formatStageDuration($enteredAt),
            ];
        }

        if (in_array($item->status, ['disetujui_pertama', 'proses_muda'], true)) {
            $enteredMudaLog = $logs
                ->sortBy('created_at')
                ->first(fn ($log): bool => in_array($log->action, [
                    'verifikasi_pertama',
                    'verifikasi_muda',
                    'keputusan_jadwal_muda',
                    'upload_persetujuan_jadwal_muda',
                ], true));
            $enteredAt = $item->tanggal_diverifikasi
                ?? $enteredMudaLog?->created_at
                ?? $item->updated_at
                ?? $item->tanggal_disposisi
                ?? $item->created_at
                ?? now();

            return [
                'label' => 'Sampai Kurator Muda',
                'level' => 'muda',
                'durasi' => $this->formatStageDuration($enteredAt),
            ];
        }

        if ($item->status === 'revisi') {
            $revisiLog = $logs->first(fn ($log): bool => in_array($log->action, [
                'verifikasi_madya',
                'verifikasi_muda',
                'verifikasi_pertama',
            ], true));
            $label = match ($revisiLog?->action) {
                'verifikasi_madya' => 'Sampai Kurator Madya (Revisi)',
                'verifikasi_muda' => 'Sampai Kurator Muda (Revisi)',
                default => 'Sampai Kurator Pertama (Revisi)',
            };
            $enteredAt = $revisiLog?->created_at
                ?? $item->tanggal_diverifikasi
                ?? $item->updated_at
                ?? $item->tanggal_disposisi
                ?? $item->created_at
                ?? now();

            return [
                'label' => $label,
                'level' => 'revisi',
                'durasi' => $this->formatStageDuration($enteredAt),
            ];
        }

        $enteredAt = $item->tanggal_disposisi ?? $item->created_at ?? now();

        return [
            'label' => 'Sampai Kurator Pertama',
            'level' => 'pertama',
            'durasi' => $this->formatStageDuration($enteredAt),
        ];
    }

    /**
     * Format elapsed time spent in the current stage in Indonesian.
     */
    private function formatStageDuration(CarbonInterface $enteredAt): string
    {
        $start = Carbon::instance($enteredAt);
        $now = now();

        if ($start->greaterThan($now)) {
            return 'Baru masuk (< 1 menit)';
        }

        $days = (int) floor($start->diffInDays($now));
        if ($days >= 1) {
            $remainingHours = (int) floor($start->copy()->addDays($days)->diffInHours($now));

            return $remainingHours > 0
                ? "Sudah {$days} hari {$remainingHours} jam"
                : "Sudah {$days} hari";
        }

        $hours = (int) floor($start->diffInHours($now));
        if ($hours >= 1) {
            return "Sudah {$hours} jam";
        }

        $minutes = (int) floor($start->diffInMinutes($now));
        if ($minutes >= 1) {
            return "Sudah {$minutes} menit";
        }

        return 'Baru masuk (< 1 menit)';
    }
}
