<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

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

        if ($request->hasFile('sk_notaris')) {
            if ($request->user()->sk_notaris) {
                Storage::disk('public')->delete($request->user()->sk_notaris);
            }
            $validated['sk_notaris'] = $request->file('sk_notaris')->store('sk_notaris', 'public');
        }

        if ($request->hasFile('ba_sumpah_notaris')) {
            if ($request->user()->berita_acara_sumpah) {
                Storage::disk('local')->delete($request->user()->berita_acara_sumpah);
                Storage::disk('public')->delete($request->user()->berita_acara_sumpah);
            }
            $validated['berita_acara_sumpah'] = $request->file('ba_sumpah_notaris')->store('berita_acara_sumpah', 'local');
            unset($validated['ba_sumpah_notaris']);
        }

        if ($request->hasFile('sk_ppat')) {
            if ($request->user()->sk_ppat) {
                Storage::disk('public')->delete($request->user()->sk_ppat);
            }
            $validated['sk_ppat'] = $request->file('sk_ppat')->store('sk_ppat', 'public');
        }

        if ($request->hasFile('berita_acara_sumpah')) {
            if ($request->user()->berita_acara_sumpah) {
                Storage::disk('public')->delete($request->user()->berita_acara_sumpah);
            }
            $validated['berita_acara_sumpah'] = $request->file('berita_acara_sumpah')->store('berita_acara_sumpah', 'public');
        }

        if ($request->hasFile('id_card_pengacara')) {
            if ($request->user()->id_card_pengacara) {
                Storage::disk('public')->delete($request->user()->id_card_pengacara);
            }
            $validated['id_card_pengacara'] = $request->file('id_card_pengacara')->store('id_card_pengacara', 'public');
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

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
