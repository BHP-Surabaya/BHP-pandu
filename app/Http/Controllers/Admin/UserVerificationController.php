<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\TwoFactorRecoveryController;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UserVerificationController extends Controller
{
    /**
     * Display a listing of user verification requests and active accounts.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $search = $request->query('search', '');
        $userType = $request->query('user_type', 'all');

        if (! in_array($userType, ['all', 'perorangan', 'notaris', 'pengacara'], true)) {
            $userType = 'all';
        }

        $query = User::query()->where('role', '!=', 'master_admin');

        // Apply status filter
        if ($status === 'menunggu_verifikasi') {
            $query->where('status_verifikasi', 'menunggu_verifikasi');
        } elseif ($status === 'notaris') {
            $query->where('status_akun', 'notaris');
        } elseif ($status === 'pengacara') {
            $query->where('status_akun', 'pengacara');
        } elseif ($status === 'perorangan') {
            $query->where(function ($q) {
                $q->where('status_akun', 'perorangan')
                    ->orWhereNull('status_akun');
            })->where('status_verifikasi', '!=', 'menunggu_verifikasi');
        } elseif ($status === 'ditolak') {
            $query->where('status_verifikasi', 'ditolak');
        } elseif ($status === 'terverifikasi') {
            $query->where('status_verifikasi', 'terverifikasi');
        } elseif ($status === 'pegawai') {
            $query->where('role', '!=', 'pemohon');
        }

        // Apply search filter
        if (! empty($search)) {
            $exactNikHash = preg_match('/^[0-9]{16}$/', $search) ? User::hashNik($search) : null;
            $partialNikUserIds = [];
            if ($exactNikHash === null && preg_match('/^[0-9]{3,15}$/', $search)) {
                User::query()
                    ->select(['id', 'nik'])
                    ->whereNotNull('nik')
                    ->chunkById(200, function ($chunk) use ($search, &$partialNikUserIds) {
                        foreach ($chunk as $u) {
                            if (str_contains((string) $u->nik, $search)) {
                                $partialNikUserIds[] = $u->id;
                            }
                        }
                    });
            }

            $query->where(function ($q) use ($search, $exactNikHash, $partialNikUserIds) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pekerjaan', 'like', "%{$search}%");

                if ($exactNikHash !== null) {
                    $q->orWhere('nik_hash', $exactNikHash);
                } elseif (! empty($partialNikUserIds)) {
                    $q->orWhereIn('id', $partialNikUserIds);
                }
            });
        }

        $accountQuery = (clone $query)->where('role', 'pemohon');

        if ($userType === 'perorangan') {
            $accountQuery->where(function ($query) {
                $query->where('status_akun', 'perorangan')->orWhereNull('status_akun');
            });
        } elseif (in_array($userType, ['notaris', 'pengacara'], true)) {
            $accountQuery->where('status_akun', $userType);
        }

        $users = $accountQuery
            ->latest()
            ->paginate(10, ['*'], 'users_page')
            ->withQueryString();
        $employees = (clone $query)
            ->where('role', '!=', 'pemohon')
            ->latest()
            ->paginate(10, ['*'], 'employees_page')
            ->withQueryString();

        // Calculate statistics for active accounts & pending verifications
        $stats = [
            'total_user' => User::where('role', 'pemohon')->count(),
            'total_pegawai' => User::whereNotIn('role', ['pemohon', 'master_admin'])->count(),
            'total_semua' => User::where('role', '!=', 'master_admin')->count(),
            'total_notaris' => User::where('role', 'pemohon')->where('status_akun', 'notaris')->count(),
            'total_pengacara' => User::where('role', 'pemohon')->where('status_akun', 'pengacara')->count(),
            'total_perorangan' => User::where('role', 'pemohon')
                ->where(function ($q) {
                    $q->where('status_akun', 'perorangan')->orWhereNull('status_akun');
                })->count(),
            'total_pending' => User::where('role', 'pemohon')->where('status_verifikasi', 'menunggu_verifikasi')->count(),
        ];

        return view('admin.verifikasi.index', compact('users', 'employees', 'stats', 'status', 'search', 'userType'));
    }

    /**
     * Display the specified user verification detail.
     */
    public function show(User $user): View
    {
        return view('admin.verifikasi.show', compact('user'));
    }

    /**
     * Approve the user profession verification request.
     */
    public function approve(Request $request, User $user): RedirectResponse
    {
        if ($user->isBhpStaff() || $user->isKasubbag()) {
            return back()->with('error', 'Status akun pegawai internal BHP tidak dapat diubah melalui verifikasi pemohon.');
        }

        $targetStatusAkun = in_array($user->jenis_akun, ['notaris', 'pengacara'], true) ? $user->jenis_akun : 'perorangan';

        $updatePayload = [
            'status_akun' => $targetStatusAkun,
            'status_verifikasi' => 'terverifikasi',
            'verified_at' => now(),
            'catatan_verifikasi' => $request->input('catatan_verifikasi', 'Pengajuan verifikasi disetujui oleh Master Admin.'),
        ];

        if ($targetStatusAkun === 'notaris' && ($user->pekerjaan === 'Perorangan' || blank($user->pekerjaan))) {
            $updatePayload['pekerjaan'] = 'Notaris';
        } elseif ($targetStatusAkun === 'pengacara' && ($user->pekerjaan === 'Perorangan' || blank($user->pekerjaan))) {
            $updatePayload['pekerjaan'] = 'Pengacara';
        }

        $user->update($updatePayload);

        return redirect()->route('admin.verifikasi.index')
            ->with('status', "Akun {$user->name} berhasil disetujui dan ditingkatkan menjadi {$user->status_akun_label}.");
    }

    /**
     * Reject the user profession verification request with a note.
     */
    public function reject(Request $request, User $user): RedirectResponse
    {
        if ($user->isBhpStaff() || $user->isKasubbag()) {
            return back()->with('error', 'Status akun pegawai internal BHP tidak dapat ditolak melalui verifikasi pemohon.');
        }

        $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan_verifikasi.required' => 'Mohon sertakan alasan penolakan atau kekurangan berkas.',
            'catatan_verifikasi.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $user->update([
            'status_akun' => 'perorangan',
            'status_verifikasi' => 'ditolak',
            'catatan_verifikasi' => $request->catatan_verifikasi,
        ]);

        return redirect()->route('admin.verifikasi.index')
            ->with('status', "Pengajuan verifikasi akun {$user->name} telah ditolak dengan catatan yang dikirimkan.");
    }

    /**
     * Move / switch user account status directly (e.g. Perorangan <-> Notaris <-> Pengacara).
     */
    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->isBhpStaff() || $user->isKasubbag()) {
            return back()->with('error', 'Status akun pegawai internal BHP tidak dapat diubah melalui menu pemohon.');
        }

        $validated = $request->validate([
            'status_akun' => ['required', 'string', 'in:perorangan,notaris,pengacara'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
        ], [
            'status_akun.required' => 'Pilih status akun tujuan.',
            'status_akun.in' => 'Status akun yang dipilih tidak valid.',
        ]);

        $targetStatus = $validated['status_akun'];
        $oldStatusLabel = $user->status_akun_label;

        $updatePayload = [
            'status_akun' => $targetStatus,
            'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? 'Status akun dipindahkan oleh Master Admin.',
        ];

        if (in_array($targetStatus, ['notaris', 'pengacara'], true)) {
            $updatePayload['jenis_akun'] = $targetStatus;
            $updatePayload['status_verifikasi'] = 'terverifikasi';
            $updatePayload['verified_at'] = now();
            if ($user->pekerjaan === 'Perorangan' || blank($user->pekerjaan)) {
                $updatePayload['pekerjaan'] = ucfirst($targetStatus);
            }
        } else {
            // Perorangan
            $updatePayload['status_verifikasi'] = 'terverifikasi';
            if (in_array($user->pekerjaan, ['Notaris', 'Pengacara'], true)) {
                $updatePayload['pekerjaan'] = 'Perorangan';
            }
        }

        $user->update($updatePayload);

        return back()->with('status', "Status akun {$user->name} berhasil dipindahkan dari {$oldStatusLabel} menjadi {$user->status_akun_label}.");
    }

    /**
     * Reset a pemohon user's Google Authenticator MFA so they can re-enroll on next login.
     */
    public function resetMfa(Request $request, User $user): RedirectResponse
    {
        if ($user->isBhpStaff() || $user->isKasubbag()) {
            return back()->with('error', 'Akun pegawai internal BHP tidak menggunakan Google Authenticator MFA.');
        }

        if (! $user->hasGoogle2faEnabled()) {
            return back()->with('error', "Akun {$user->name} belum mengaktifkan Google Authenticator MFA.");
        }

        $user->forceFill([
            'google2fa_secret' => null,
            'google2fa_enabled_at' => null,
        ])->save();

        Cache::forget(TwoFactorRecoveryController::cacheKey($user->id));

        $admin = $request->user();
        AuditLogger::log(
            action: 'admin_reset_mfa',
            description: "Master Admin {$admin?->name} mereset Google Authenticator (MFA) untuk akun {$user->name}.",
            resource: $user,
            details: ['target_user_id' => $user->id],
        );

        return back()->with('status', "Google Authenticator (MFA) akun {$user->name} berhasil direset. Pemohon akan diminta memindai QR Code baru saat login berikutnya.");
    }

    /**
     * Delete the specified user account and associated documents.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->isMasterAdmin() || $user->id === auth()->id()) {
            return back()->with('error', 'Akun Master Admin tidak dapat dihapus.');
        }

        $userName = $user->name;

        if ($user->foto_profil) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        // Clean up stored files if any
        $filesToDelete = array_filter([
            $user->sk_notaris,
            $user->sk_ppat,
            $user->berita_acara_sumpah,
            $user->id_card_pengacara,
        ]);

        foreach ($filesToDelete as $filePath) {
            Storage::disk('local')->delete($filePath);
            Storage::disk('public')->delete($filePath);
        }

        $user->delete();

        return redirect()->route('admin.verifikasi.index')
            ->with('status', "Akun {$userName} berhasil dihapus dari sistem.");
    }
}
