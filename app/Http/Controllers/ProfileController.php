<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\GoogleAuthenticatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly GoogleAuthenticatorService $authenticator,
    ) {}

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $twoFactorSecret = null;
        $twoFactorQrSvg = null;

        if ($user->requiresGoogle2fa()) {
            $sessionKey = $user->hasGoogle2faEnabled() ? 'profile:2fa_reset_secret' : 'profile:2fa_setup_secret';

            $twoFactorSecret = $request->session()->get($sessionKey);
            if (! is_string($twoFactorSecret) || $twoFactorSecret === '') {
                $twoFactorSecret = $this->authenticator->generateSecret();
                $request->session()->put($sessionKey, $twoFactorSecret);
            }

            $twoFactorQrUri = $this->authenticator->getOtpAuthUri(
                (string) config('app.name', 'PanduBHP'),
                $user->email,
                $twoFactorSecret
            );

            $twoFactorQrSvg = $this->authenticator->renderQrCodeSvg($twoFactorQrUri, 180);
        }

        return view('profile.edit', [
            'user' => $user,
            'twoFactorSecret' => $twoFactorSecret,
            'twoFactorQrSvg' => $twoFactorQrSvg,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Cegah pegawai internal mengubah jabatan/pekerjaan sendiri (mencegah eskalasi jenjang Kurator)
        if ($request->user()->isBhpStaff() || $request->user()->isKasubbag()) {
            unset($validated['pekerjaan']);
        }

        if ($request->hasFile('foto_profil')) {
            if ($request->user()->foto_profil) {
                Storage::disk('public')->delete($request->user()->foto_profil);
            }
            $validated['foto_profil'] = $request->file('foto_profil')->store('foto_profil', 'public');
        } elseif ($request->boolean('hapus_foto_profil')) {
            if ($request->user()->foto_profil) {
                Storage::disk('public')->delete($request->user()->foto_profil);
            }
            $validated['foto_profil'] = null;
        }

        $uploadedLegalDocument = false;

        if ($request->hasFile('sk_notaris')) {
            $this->deleteUserPrivateDocument($request->user()->sk_notaris);
            $validated['sk_notaris'] = $request->file('sk_notaris')->store('sk_notaris', 'local');
            $uploadedLegalDocument = true;
        }

        if ($request->hasFile('ba_sumpah_notaris')) {
            $this->deleteUserPrivateDocument($request->user()->berita_acara_sumpah);
            $validated['berita_acara_sumpah'] = $request->file('ba_sumpah_notaris')->store('berita_acara_sumpah', 'local');
            unset($validated['ba_sumpah_notaris']);
            $uploadedLegalDocument = true;
        }

        if ($request->hasFile('sk_ppat')) {
            $this->deleteUserPrivateDocument($request->user()->sk_ppat);
            $validated['sk_ppat'] = $request->file('sk_ppat')->store('sk_ppat', 'local');
            $uploadedLegalDocument = true;
        }

        if ($request->hasFile('berita_acara_sumpah')) {
            $this->deleteUserPrivateDocument($request->user()->berita_acara_sumpah);
            $validated['berita_acara_sumpah'] = $request->file('berita_acara_sumpah')->store('berita_acara_sumpah', 'local');
            $uploadedLegalDocument = true;
        }

        if ($request->hasFile('id_card_pengacara')) {
            $this->deleteUserPrivateDocument($request->user()->id_card_pengacara);
            $validated['id_card_pengacara'] = $request->file('id_card_pengacara')->store('id_card_pengacara', 'local');
            $uploadedLegalDocument = true;
        }

        if (
            $uploadedLegalDocument
            && $request->user()->status_verifikasi === 'ditolak'
            && in_array($request->user()->jenis_akun, ['notaris', 'pengacara'], true)
        ) {
            $validated['status_verifikasi'] = 'menunggu_verifikasi';
        }

        $request->user()->fill($validated);

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->foto_profil) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        foreach ([$user->sk_notaris, $user->sk_ppat, $user->berita_acara_sumpah, $user->id_card_pengacara] as $docPath) {
            $this->deleteUserPrivateDocument($docPath);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Remove a user verification document from both private and legacy public disks.
     */
    private function deleteUserPrivateDocument(?string $path): void
    {
        if (! $path) {
            return;
        }

        Storage::disk('local')->delete($path);
        Storage::disk('public')->delete($path);
    }
}
