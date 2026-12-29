<?php

namespace App\Http\Controllers;

use App\Models\Permohonan;
use App\Models\SidangParticipant;
use App\Models\SidangRecording;
use App\Models\SidangRoom;
use App\Models\SidangSignal;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SidangRoomController extends Controller
{
    /**
     * Tentukan apakah user internal berhak menjadi Host Ruang Sidang (Kurator Muda/Madya, Kepala BHP, KASI, Master Admin).
     */
    public static function canManageRoom(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->isKuratorMadya()
            || $user->isKuratorMuda()
            || $user->isKepalaBhp()
            || $user->isKasi()
            || $user->isMasterAdmin();
    }

    /**
     * Tentukan apakah user yang login berhak masuk ke Ruang Sidang sebuah permohonan.
     */
    public static function canJoinRoom(?User $user, Permohonan $permohonan): bool
    {
        if (! $user) {
            return false;
        }

        return $user->isBhpStaff() || (int) $permohonan->user_id === (int) $user->id;
    }

    /**
     * Tampilkan halaman Ruang Sidang Virtual untuk pengguna yang sudah login di PanduBHP.
     */
    public function show(Request $request, Permohonan $permohonan): View
    {
        $user = $request->user();
        abort_unless(self::canJoinRoom($user, $permohonan), 403, 'Anda tidak memiliki akses ke ruang sidang permohonan ini.');

        $permohonan->load(['user', 'pewasiat', 'sidangRecordings.recorder']);
        $isHost = self::canManageRoom($user);
        $room = SidangRoom::firstOrCreateForPermohonan($permohonan, $isHost ? $user : null);

        $roleLabel = $this->resolveUserRoleLabel($user);
        $backUrl = $this->resolveBackUrl($user, $permohonan);

        return view('sidang.room', [
            'room' => $room,
            'permohonan' => $permohonan,
            'displayName' => $user->name,
            'roleLabel' => $roleLabel,
            'isHost' => $isHost,
            'isGuest' => false,
            'canViewRecordings' => $user->isBhpStaff(),
            'iceServers' => $this->buildIceServers(),
            'guestUrl' => $isHost ? route('sidang.guest.show', $room->guest_token) : null,
            'backUrl' => $backUrl,
            'recordings' => $user->isBhpStaff() ? $permohonan->sidangRecordings->where('status', 'ready')->values() : collect(),
            'uploadPageUrl' => $user->isKuratorMadya() ? route('madya.layanan.upload.page', $permohonan->id) : null,
        ]);
    }

    /**
     * Tampilkan lobi atau ruang sidang tamu (Saksi / Ahli Waris) via link bertoken tanpa login.
     */
    public function guestShow(Request $request, string $token): View
    {
        $room = SidangRoom::with(['permohonan.pewasiat', 'permohonan.user'])
            ->where('guest_token', $token)
            ->firstOrFail();

        $permohonan = $room->permohonan;

        if (! $room->guest_access_enabled || $room->status === 'selesai') {
            return view('sidang.guest-lobby', [
                'room' => $room,
                'permohonan' => $permohonan,
                'blockedReason' => $room->status === 'selesai'
                    ? 'Sidang virtual untuk layanan ini telah berakhir.'
                    : 'Akses link undangan tamu sedang dinonaktifkan oleh petugas BHP Surabaya.',
            ]);
        }

        $guestSession = $request->session()->get("sidang_guest_rooms.{$room->id}");
        if (is_array($guestSession) && hash_equals($room->guest_token, (string) ($guestSession['token'] ?? ''))) {
            return view('sidang.room', [
                'room' => $room,
                'permohonan' => $permohonan,
                'displayName' => (string) $guestSession['display_name'],
                'roleLabel' => (string) $guestSession['role_label'],
                'isHost' => false,
                'isGuest' => true,
                'canViewRecordings' => false,
                'iceServers' => $this->buildIceServers(),
                'guestUrl' => null,
                'backUrl' => route('sidang.guest.show', $room->guest_token),
                'recordings' => collect(),
                'uploadPageUrl' => null,
            ]);
        }

        return view('sidang.guest-lobby', [
            'room' => $room,
            'permohonan' => $permohonan,
            'blockedReason' => null,
        ]);
    }

    /**
     * Proses masuk tamu (Saksi / Ahli Waris) ke ruang sidang menggunakan link bertoken.
     */
    public function guestEnter(Request $request, string $token): RedirectResponse
    {
        $room = SidangRoom::where('guest_token', $token)->firstOrFail();

        if (! $room->guest_access_enabled || $room->status === 'selesai') {
            return redirect()->route('sidang.guest.show', $token)
                ->with('error', 'Link tamu tidak aktif atau sidang sudah selesai.');
        }

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'min:2', 'max:100'],
            'guest_role' => ['required', 'string', 'in:Ahli Waris,Saksi,Keluarga Pewasiat,Kuasa / Pendamping'],
        ], [
            'display_name.required' => 'Masukkan nama lengkap Anda untuk daftar hadir ruang sidang.',
            'display_name.min' => 'Nama lengkap minimal 2 karakter.',
            'guest_role.required' => 'Pilih peran kehadiran Anda di ruang sidang.',
        ]);

        $request->session()->put("sidang_guest_rooms.{$room->id}", [
            'display_name' => trim($validated['display_name']),
            'role_label' => 'Tamu · '.$validated['guest_role'],
            'token' => $room->guest_token,
        ]);

        return redirect()->route('sidang.guest.show', $token);
    }

    /**
     * Daftarkan peserta (peer WebRTC) masuk ke ruang sidang.
     */
    public function join(Request $request, SidangRoom $room): JsonResponse
    {
        $context = $this->resolveParticipantContext($request, $room);

        if ($room->status === 'selesai') {
            return response()->json([
                'ok' => false,
                'error' => 'Ruang sidang sudah diakhiri oleh host.',
            ], 423);
        }

        $validated = $request->validate([
            'audio_enabled' => ['nullable', 'boolean'],
            'video_enabled' => ['nullable', 'boolean'],
        ]);

        $peerId = 'peer_'.Str::random(20);
        $now = now();

        if ($room->status === 'menunggu') {
            $roomUpdates = [
                'status' => 'berlangsung',
                'started_at' => $room->started_at ?? $now,
            ];
            if ($context['is_host'] && $context['user'] !== null) {
                $roomUpdates['host_user_id'] = $context['user']->id;
            }
            $room->update($roomUpdates);
        }

        $participant = SidangParticipant::create([
            'sidang_room_id' => $room->id,
            'peer_id' => $peerId,
            'user_id' => $context['user']?->id,
            'display_name' => $context['display_name'],
            'role_label' => $context['role_label'],
            'is_host' => $context['is_host'],
            'is_guest' => $context['is_guest'],
            'audio_enabled' => (bool) ($validated['audio_enabled'] ?? true),
            'video_enabled' => (bool) ($validated['video_enabled'] ?? true),
            'screen_sharing' => false,
            'joined_at' => $now,
            'last_seen_at' => $now,
        ]);

        $permohonan = $room->permohonan;
        AuditLogger::log(
            action: 'masuk_ruang_sidang',
            permohonan: $permohonan,
            description: "{$context['display_name']} ({$context['role_label']}) bergabung ke ruang sidang virtual {$room->room_code}.",
            resource: $room,
            details: [
                'room_code' => $room->room_code,
                'peer_id' => $peerId,
                'is_guest' => $context['is_guest'],
            ]
        );

        $lastSignalId = (int) SidangSignal::where('sidang_room_id', $room->id)->max('id');
        $recentChats = SidangSignal::where('sidang_room_id', $room->id)
            ->where('type', 'chat')
            ->latest('id')
            ->limit(30)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (SidangSignal $s): array => [
                'id' => $s->id,
                'from_peer_id' => $s->from_peer_id,
                'payload' => $s->payload,
                'created_at' => $s->created_at?->format('H:i'),
            ]);

        return response()->json([
            'ok' => true,
            'peer_id' => $participant->peer_id,
            'room_status' => $room->status,
            'participants' => $this->activeParticipantsPayload($room),
            'last_signal_id' => $lastSignalId,
            'chats' => $recentChats,
            'is_recording' => $room->recordings()->where('status', 'recording')->exists(),
        ]);
    }

    /**
     * Polling sinyal WebRTC baru, daftar peserta aktif, dan status ruang sidang.
     */
    public function poll(Request $request, SidangRoom $room): JsonResponse
    {
        $context = $this->resolveParticipantContext($request, $room);

        $validated = $request->validate([
            'peer_id' => ['required', 'string', 'max:64'],
            'after_id' => ['nullable', 'integer', 'min:0'],
            'audio_enabled' => ['nullable', 'boolean'],
            'video_enabled' => ['nullable', 'boolean'],
            'screen_sharing' => ['nullable', 'boolean'],
        ]);

        $participant = $this->resolveOwnedParticipant($room, $validated['peer_id'], $context);
        $afterId = (int) ($validated['after_id'] ?? 0);

        $updates = ['last_seen_at' => now()];
        if (array_key_exists('audio_enabled', $validated)) {
            $updates['audio_enabled'] = (bool) $validated['audio_enabled'];
        }
        if (array_key_exists('video_enabled', $validated)) {
            $updates['video_enabled'] = (bool) $validated['video_enabled'];
        }
        if (array_key_exists('screen_sharing', $validated)) {
            $updates['screen_sharing'] = (bool) $validated['screen_sharing'];
        }
        $participant->update($updates);

        $signals = SidangSignal::where('sidang_room_id', $room->id)
            ->where('id', '>', $afterId)
            ->where('from_peer_id', '!=', $participant->peer_id)
            ->where(function ($query) use ($participant): void {
                $query->whereNull('to_peer_id')
                    ->orWhere('to_peer_id', $participant->peer_id);
            })
            ->orderBy('id')
            ->limit(100)
            ->get();

        $nextAfterId = $signals->isNotEmpty() ? (int) $signals->last()->id : $afterId;

        return response()->json([
            'ok' => true,
            'room_status' => $room->status,
            'guest_access_enabled' => $room->guest_access_enabled,
            'is_recording' => $room->recordings()->where('status', 'recording')->exists(),
            'participants' => $this->activeParticipantsPayload($room),
            'signals' => $signals->map(fn (SidangSignal $s): array => [
                'id' => $s->id,
                'from_peer_id' => $s->from_peer_id,
                'to_peer_id' => $s->to_peer_id,
                'type' => $s->type,
                'payload' => $s->payload,
                'created_at' => $s->created_at?->format('H:i'),
            ])->values(),
            'last_signal_id' => $nextAfterId,
        ]);
    }

    /**
     * Kirim sinyal WebRTC (offer/answer/ice) atau pesan chat ke ruang sidang.
     */
    public function sendSignal(Request $request, SidangRoom $room): JsonResponse
    {
        $context = $this->resolveParticipantContext($request, $room);

        $validated = $request->validate([
            'from_peer_id' => ['required', 'string', 'max:64'],
            'to_peer_id' => ['nullable', 'string', 'max:64'],
            'type' => ['required', 'string', 'in:offer,answer,ice,chat'],
            'payload' => ['required', 'array'],
        ]);

        $participant = $this->resolveOwnedParticipant($room, $validated['from_peer_id'], $context);
        $payload = $validated['payload'];

        if ($validated['type'] === 'chat') {
            $message = trim((string) ($payload['message'] ?? ''));
            if ($message === '' || mb_strlen($message) > 1000) {
                return response()->json(['ok' => false, 'error' => 'Pesan chat wajib diisi (maksimal 1000 karakter).'], 422);
            }
            $payload = [
                'sender_name' => $participant->display_name,
                'sender_role' => $participant->role_label,
                'message' => $message,
            ];
            $validated['to_peer_id'] = null;
        } elseif (empty($validated['to_peer_id'])) {
            return response()->json(['ok' => false, 'error' => 'Target peer diperlukan untuk sinyal WebRTC.'], 422);
        }

        $signal = SidangSignal::create([
            'sidang_room_id' => $room->id,
            'from_peer_id' => $participant->peer_id,
            'to_peer_id' => $validated['to_peer_id'] ?? null,
            'type' => $validated['type'],
            'payload' => $payload,
            'created_at' => now(),
        ]);

        // Bersihkan sinyal WebRTC lama (> 5 menit) agar tabel tetap ringan di cPanel
        SidangSignal::where('sidang_room_id', $room->id)
            ->whereIn('type', ['offer', 'answer', 'ice'])
            ->where('created_at', '<', now()->subMinutes(5))
            ->delete();

        return response()->json([
            'ok' => true,
            'id' => $signal->id,
            'created_at' => $signal->created_at?->format('H:i'),
        ]);
    }

    /**
     * Tandai peserta keluar dari ruang sidang.
     */
    public function leave(Request $request, SidangRoom $room): JsonResponse
    {
        $context = $this->resolveParticipantContext($request, $room);

        $validated = $request->validate([
            'peer_id' => ['required', 'string', 'max:64'],
        ]);

        $participant = $this->resolveOwnedParticipant($room, $validated['peer_id'], $context);
        $participant->update(['left_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /**
     * Kelola link undangan tamu (aktif/nonaktifkan atau buat ulang token) — khusus Host.
     */
    public function manageGuestLink(Request $request, SidangRoom $room): JsonResponse
    {
        $this->ensureHost($request->user());

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:toggle,regenerate'],
        ]);

        if ($validated['action'] === 'toggle') {
            $room->update(['guest_access_enabled' => ! $room->guest_access_enabled]);
        } else {
            $room->update([
                'guest_token' => Str::random(48),
                'guest_access_enabled' => true,
            ]);
        }

        return response()->json([
            'ok' => true,
            'guest_access_enabled' => $room->guest_access_enabled,
            'guest_url' => route('sidang.guest.show', $room->guest_token),
        ]);
    }

    /**
     * Akhiri sesi ruang sidang untuk seluruh peserta — khusus Host.
     */
    public function endRoom(Request $request, SidangRoom $room): JsonResponse
    {
        $user = $request->user();
        $this->ensureHost($user);

        $room->update([
            'status' => 'selesai',
            'ended_at' => now(),
        ]);

        $room->participants()->whereNull('left_at')->update(['left_at' => now()]);

        SidangSignal::create([
            'sidang_room_id' => $room->id,
            'from_peer_id' => 'system',
            'to_peer_id' => null,
            'type' => 'room_ended',
            'payload' => ['ended_by' => $user->name],
            'created_at' => now(),
        ]);

        AuditLogger::log(
            action: 'akhiri_ruang_sidang',
            permohonan: $room->permohonan,
            description: "{$user->name} mengakhiri sesi ruang sidang virtual {$room->room_code}.",
            resource: $room
        );

        return response()->json(['ok' => true, 'status' => 'selesai']);
    }

    /**
     * Buka kembali ruang sidang jika diperlukan sesi lanjutan — khusus Host.
     */
    public function reopenRoom(Request $request, SidangRoom $room): JsonResponse
    {
        $user = $request->user();
        $this->ensureHost($user);

        if ($room->permohonan?->dokumen_terkunci) {
            return response()->json([
                'ok' => false,
                'error' => 'Berkas layanan ini telah dikunci sehingga ruang sidang tidak dapat dibuka kembali.',
            ], 403);
        }

        $room->update([
            'status' => 'menunggu',
            'ended_at' => null,
        ]);

        return response()->json(['ok' => true, 'status' => 'menunggu']);
    }

    /**
     * Mulai sesi perekaman video sidang ke penyimpanan server — khusus Host.
     */
    public function startRecording(Request $request, SidangRoom $room): JsonResponse
    {
        $user = $request->user();
        $this->ensureHost($user);

        $permohonan = $room->permohonan;
        if ($permohonan->dokumen_terkunci) {
            return response()->json([
                'ok' => false,
                'error' => 'Berkas layanan telah dikunci, tidak dapat merekam video baru.',
            ], 403);
        }

        $validated = $request->validate([
            'mime_type' => ['nullable', 'string', 'max:80'],
        ]);

        $mimeType = (string) ($validated['mime_type'] ?? 'video/webm');
        if (! str_starts_with($mimeType, 'video/')) {
            $mimeType = 'video/webm';
        }
        $extension = str_contains($mimeType, 'mp4') ? 'mp4' : 'webm';

        $nomor = $permohonan->nomor_permohonan ?: ('WST-'.str_pad((string) $permohonan->id, 5, '0', STR_PAD_LEFT));
        $fileName = 'sidang_'.$room->id.'_'.now()->format('Ymd_His').'_'.Str::lower(Str::random(6)).'.'.$extension;
        $relativePath = "rekaman_sidang/permohonan_{$permohonan->id}/{$fileName}";

        Storage::disk('local')->put($relativePath, '');

        $recording = SidangRecording::create([
            'sidang_room_id' => $room->id,
            'permohonan_id' => $permohonan->id,
            'recorded_by_user_id' => $user->id,
            'upload_token' => Str::random(48),
            'title' => "Rekaman Sidang {$nomor} (".now()->locale('id')->translatedFormat('d M Y, H.i').' WIB)',
            'file_path' => $relativePath,
            'mime_type' => $mimeType,
            'file_size_bytes' => 0,
            'duration_seconds' => 0,
            'chunks_received' => 0,
            'status' => 'recording',
            'started_at' => now(),
        ]);

        AuditLogger::log(
            action: 'mulai_rekaman_sidang',
            permohonan: $permohonan,
            description: "{$user->name} memulai perekaman video sidang virtual {$room->room_code}.",
            resource: $recording,
            details: ['recording_id' => $recording->id, 'file_path' => $relativePath]
        );

        return response()->json([
            'ok' => true,
            'recording_id' => $recording->id,
            'upload_token' => $recording->upload_token,
            'title' => $recording->title,
        ]);
    }

    /**
     * Terima potongan (chunk) video rekaman secara bertahap — ramah batas upload cPanel.
     */
    public function appendRecordingChunk(Request $request, SidangRoom $room, SidangRecording $recording): JsonResponse
    {
        $user = $request->user();
        $this->ensureHost($user);
        $this->ensureValidRecordingSession($room, $recording, (string) $request->input('upload_token', ''));

        if ($room->permohonan?->dokumen_terkunci) {
            return response()->json(['ok' => false, 'error' => 'Dokumen terkunci.'], 403);
        }

        $validated = $request->validate([
            'upload_token' => ['required', 'string', 'max:64'],
            'chunk' => ['required', 'file', 'max:20480'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        $fullPath = Storage::disk('local')->path((string) $recording->file_path);
        $chunkFile = $request->file('chunk');

        $source = fopen($chunkFile->getRealPath(), 'rb');
        $target = fopen($fullPath, 'ab');

        if ($source === false || $target === false) {
            if (is_resource($source)) {
                fclose($source);
            }
            if (is_resource($target)) {
                fclose($target);
            }

            return response()->json(['ok' => false, 'error' => 'Gagal menulis potongan rekaman ke penyimpanan server.'], 500);
        }

        try {
            flock($target, LOCK_EX);
            stream_copy_to_stream($source, $target);
            fflush($target);
            flock($target, LOCK_UN);
        } finally {
            fclose($source);
            fclose($target);
        }

        clearstatcache(true, $fullPath);
        $fileSize = (int) filesize($fullPath);

        $recording->update([
            'chunks_received' => $recording->chunks_received + 1,
            'file_size_bytes' => $fileSize,
            'duration_seconds' => max($recording->duration_seconds, (int) ($validated['duration_seconds'] ?? 0)),
        ]);

        return response()->json([
            'ok' => true,
            'chunks_received' => $recording->chunks_received,
            'file_size_bytes' => $fileSize,
            'formatted_file_size' => $recording->formatted_file_size,
        ]);
    }

    /**
     * Selesaikan dan simpan permanen rekaman video sidang — khusus Host.
     */
    public function finishRecording(Request $request, SidangRoom $room, SidangRecording $recording): JsonResponse
    {
        $user = $request->user();
        $this->ensureHost($user);
        $this->ensureValidRecordingSession($room, $recording, (string) $request->input('upload_token', ''));

        $validated = $request->validate([
            'upload_token' => ['required', 'string', 'max:64'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        $fullPath = $recording->file_path ? Storage::disk('local')->path($recording->file_path) : null;
        clearstatcache(true, (string) $fullPath);
        $fileSize = ($fullPath && is_file($fullPath)) ? (int) filesize($fullPath) : 0;

        if ($fileSize <= 0) {
            if ($recording->file_path && Storage::disk('local')->exists($recording->file_path)) {
                Storage::disk('local')->delete($recording->file_path);
            }
            $recording->update([
                'status' => 'failed',
                'ended_at' => now(),
                'file_size_bytes' => 0,
            ]);

            return response()->json([
                'ok' => false,
                'error' => 'Data video rekaman kosong sehingga tidak dapat disimpan.',
            ], 422);
        }

        $recording->update([
            'status' => 'ready',
            'file_size_bytes' => $fileSize,
            'duration_seconds' => max($recording->duration_seconds, (int) ($validated['duration_seconds'] ?? 0)),
            'ended_at' => now(),
        ]);

        AuditLogger::log(
            action: 'simpan_rekaman_sidang',
            permohonan: $room->permohonan,
            description: "{$user->name} menyelesaikan dan menyimpan rekaman video sidang ({$recording->formatted_file_size}, durasi {$recording->formatted_duration}) pada layanan {$room->permohonan->nomor_permohonan}.",
            resource: $recording,
            details: [
                'recording_id' => $recording->id,
                'file_size_bytes' => $fileSize,
                'duration_seconds' => $recording->duration_seconds,
                'chunks_received' => $recording->chunks_received,
            ]
        );

        return response()->json([
            'ok' => true,
            'recording' => [
                'id' => $recording->id,
                'title' => $recording->title,
                'formatted_duration' => $recording->formatted_duration,
                'formatted_file_size' => $recording->formatted_file_size,
                'stream_url' => route('secure.sidang-recording.stream', $recording->id),
                'download_url' => route('secure.sidang-recording.download', $recording->id),
            ],
        ]);
    }

    /**
     * Stream pemutaran rekaman video sidang (mendukung HTTP Range / seek) — KHUSUS staf internal BHP.
     */
    public function streamRecording(Request $request, SidangRecording $recording): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isBhpStaff(), 403, 'Akses ditolak: Rekaman sidang hanya dapat ditonton oleh pejabat/staf internal BHP Surabaya.');

        if ($recording->status !== 'ready' || empty($recording->file_path) || ! Storage::disk('local')->exists($recording->file_path)) {
            abort(404, 'Berkas rekaman video sidang tidak ditemukan.');
        }

        $rangeHeader = (string) $request->header('Range', '');
        if ($rangeHeader === '' || str_starts_with($rangeHeader, 'bytes=0-')) {
            AuditLogger::log(
                action: 'putar_rekaman_sidang',
                permohonan: $recording->permohonan,
                description: "{$user->name} ({$user->role}) memutar rekaman video sidang #{$recording->id}.",
                resource: $recording
            );
        }

        $fullPath = Storage::disk('local')->path($recording->file_path);

        return response()->file($fullPath, [
            'Content-Type' => $recording->mime_type ?: 'video/webm',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Unduh rekaman video sidang — KHUSUS staf internal BHP.
     */
    public function downloadRecording(Request $request, SidangRecording $recording): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isBhpStaff(), 403, 'Akses ditolak: Rekaman sidang hanya dapat diunduh oleh pejabat/staf internal BHP Surabaya.');

        if ($recording->status !== 'ready' || empty($recording->file_path) || ! Storage::disk('local')->exists($recording->file_path)) {
            abort(404, 'Berkas rekaman video sidang tidak ditemukan.');
        }

        AuditLogger::log(
            action: 'unduh_rekaman_sidang',
            permohonan: $recording->permohonan,
            description: "{$user->name} ({$user->role}) mengunduh rekaman video sidang #{$recording->id}.",
            resource: $recording
        );

        $fullPath = Storage::disk('local')->path($recording->file_path);
        $downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($recording->file_path)) ?: 'rekaman_sidang.webm';

        return response()->download($fullPath, $downloadName, [
            'Content-Type' => $recording->mime_type ?: 'video/webm',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Hapus rekaman video sidang dari halaman arsip Kurator Madya (terblokir jika dokumen dikunci).
     */
    public function deleteRecording(Request $request, SidangRecording $recording): RedirectResponse
    {
        $user = $request->user();
        $this->ensureHost($user);

        $permohonan = $recording->permohonan;
        if ($permohonan?->dokumen_terkunci) {
            return back()->with('error', 'Berkas layanan ini telah dikunci sehingga rekaman video tidak dapat dihapus.');
        }

        if ($recording->file_path && Storage::disk('local')->exists($recording->file_path)) {
            Storage::disk('local')->delete($recording->file_path);
        }

        $title = $recording->title;
        $recording->delete();

        AuditLogger::log(
            action: 'hapus_rekaman_sidang',
            permohonan: $permohonan,
            description: "{$user->name} menghapus rekaman video sidang '{$title}'.",
            resource: $permohonan
        );

        return back()->with('success', 'Rekaman video sidang berhasil dihapus.');
    }

    /**
     * Pastikan pemanggil adalah Host Ruang Sidang.
     */
    private function ensureHost(?User $user): void
    {
        abort_unless(self::canManageRoom($user), 403, 'Aksi ini hanya dapat dilakukan oleh Host Ruang Sidang BHP Surabaya.');
    }

    /**
     * Pastikan sesi rekaman cocok dengan ruang dan upload_token.
     */
    private function ensureValidRecordingSession(SidangRoom $room, SidangRecording $recording, string $uploadToken): void
    {
        abort_unless(
            (int) $recording->sidang_room_id === (int) $room->id
            && $recording->status === 'recording'
            && $uploadToken !== ''
            && hash_equals($recording->upload_token, $uploadToken),
            403,
            'Sesi unggah rekaman tidak valid atau sudah berakhir.'
        );
    }

    /**
     * Identifikasi peserta yang memanggil API ruang sidang (user login atau tamu sesi).
     *
     * @return array{user: ?User, display_name: string, role_label: string, is_host: bool, is_guest: bool}
     */
    private function resolveParticipantContext(Request $request, SidangRoom $room): array
    {
        $user = $request->user();
        if ($user) {
            abort_unless(self::canJoinRoom($user, $room->permohonan), 403, 'Anda tidak memiliki akses ke ruang sidang ini.');

            return [
                'user' => $user,
                'display_name' => $user->name,
                'role_label' => $this->resolveUserRoleLabel($user),
                'is_host' => self::canManageRoom($user),
                'is_guest' => false,
            ];
        }

        $guestSession = $request->session()->get("sidang_guest_rooms.{$room->id}");
        if (
            is_array($guestSession)
            && $room->guest_access_enabled
            && hash_equals($room->guest_token, (string) ($guestSession['token'] ?? ''))
        ) {
            return [
                'user' => null,
                'display_name' => (string) $guestSession['display_name'],
                'role_label' => (string) $guestSession['role_label'],
                'is_host' => false,
                'is_guest' => true,
            ];
        }

        abort(403, 'Sesi peserta ruang sidang tidak valid atau link tamu sudah dinonaktifkan.');
    }

    /**
     * Pastikan peer_id milik pemanggil saat ini pada ruang sidang tersebut.
     *
     * @param  array{user: ?User, display_name: string, role_label: string, is_host: bool, is_guest: bool}  $context
     */
    private function resolveOwnedParticipant(SidangRoom $room, string $peerId, array $context): SidangParticipant
    {
        $participant = SidangParticipant::where('sidang_room_id', $room->id)
            ->where('peer_id', $peerId)
            ->firstOrFail();

        if ($context['user'] !== null) {
            abort_unless((int) $participant->user_id === (int) $context['user']->id, 403, 'Peer ID tidak sesuai dengan akun Anda.');
        } else {
            abort_unless(
                $participant->is_guest && $participant->display_name === $context['display_name'],
                403,
                'Peer ID tidak sesuai dengan sesi tamu Anda.'
            );
        }

        return $participant;
    }

    /**
     * Daftar peserta yang sedang aktif (heartbeat dalam 20 detik terakhir).
     *
     * @return list<array<string, mixed>>
     */
    private function activeParticipantsPayload(SidangRoom $room): array
    {
        return SidangParticipant::where('sidang_room_id', $room->id)
            ->whereNull('left_at')
            ->where('last_seen_at', '>=', now()->subSeconds(20))
            ->orderBy('id')
            ->get()
            ->map(fn (SidangParticipant $p): array => [
                'peer_id' => $p->peer_id,
                'display_name' => $p->display_name,
                'role_label' => $p->role_label,
                'is_host' => $p->is_host,
                'is_guest' => $p->is_guest,
                'audio_enabled' => $p->audio_enabled,
                'video_enabled' => $p->video_enabled,
                'screen_sharing' => $p->screen_sharing,
            ])
            ->values()
            ->all();
    }

    /**
     * Susun konfigurasi ICE servers (STUN default + TURN opsional dari .env).
     *
     * @return list<array<string, mixed>>
     */
    private function buildIceServers(): array
    {
        $stunUrls = (array) config('services.webrtc.stun_urls', ['stun:stun.l.google.com:19302']);
        $servers = [];

        if ($stunUrls !== []) {
            $servers[] = ['urls' => array_values($stunUrls)];
        }

        $turnUrl = config('services.webrtc.turn_url');
        if (! empty($turnUrl)) {
            $turnConfig = ['urls' => $turnUrl];
            if (! empty(config('services.webrtc.turn_username'))) {
                $turnConfig['username'] = (string) config('services.webrtc.turn_username');
            }
            if (! empty(config('services.webrtc.turn_credential'))) {
                $turnConfig['credential'] = (string) config('services.webrtc.turn_credential');
            }
            $servers[] = $turnConfig;
        }

        return $servers;
    }

    /**
     * Susun label jabatan/peran yang rapi di tile video peserta.
     */
    private function resolveUserRoleLabel(User $user): string
    {
        if ($user->isKepalaBhp()) {
            return 'Kepala BHP Surabaya';
        }
        if ($user->isKuratorMadya()) {
            return 'Kurator Madya (Host)';
        }
        if ($user->isKuratorMuda()) {
            return 'Kurator Muda (Host)';
        }
        if ($user->isKasi()) {
            return 'Kepala Seksi';
        }
        if ($user->isKuratorPertama() || $user->isPetugas()) {
            return 'Kurator Pertama';
        }
        if ($user->isMasterAdmin()) {
            return 'Administrator BHP';
        }
        if ($user->isNotaris()) {
            return 'Pemohon · Notaris';
        }

        return 'Pemohon';
    }

    /**
     * Tentukan URL tombol Kembali sesuai peran pengguna.
     */
    private function resolveBackUrl(User $user, Permohonan $permohonan): string
    {
        if ($user->isKuratorMadya()) {
            return route('madya.layanan.upload.page', $permohonan->id);
        }
        if ($user->isKuratorMuda()) {
            return route('muda.jadwal.show', $permohonan->id);
        }
        if ($user->isKepalaBhp()) {
            return route('kepala.dashboard');
        }
        if ($user->isKasi()) {
            return route('kasi.dashboard');
        }

        return route('permohonan.index');
    }
}
