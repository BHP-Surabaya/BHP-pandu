/**
 * PanduBHP Surabaya — Built-in WebRTC Virtual Courtroom + Composite Server Recorder.
 * Uses Laravel HTTP signaling (cPanel-friendly) and sequential chunked MediaRecorder uploads.
 */

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function initialsOf(name) {
    const parts = String(name || 'P').trim().split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }
    return String(name || 'PM').slice(0, 2).toUpperCase();
}

function formatDuration(totalSeconds) {
    const s = Math.max(0, Math.floor(totalSeconds));
    const hrs = Math.floor(s / 3600);
    const mins = Math.floor((s % 3600) / 60);
    const secs = s % 60;
    const pad = (n) => String(n).padStart(2, '0');
    return hrs > 0 ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
}

class SidangRoomApp {
    constructor(config) {
        this.config = config;
        this.csrfToken = config.csrfToken;

        // Local media state
        this.localStream = null;
        this.cameraStream = null;
        this.screenStream = null;
        this.audioEnabled = true;
        this.videoEnabled = true;
        this.screenSharing = false;
        this.mediaWarning = null;

        // Room / WebRTC state
        this.joined = false;
        this.peerId = null;
        this.lastSignalId = 0;
        this.pollTimer = null;
        this.pollInFlight = false;
        this.participants = new Map(); // peer_id -> participant object
        this.peers = new Map(); // peer_id -> { pc, stream, queuedCandidates: [] }
        this.remoteVideoEls = new Map(); // peer_id -> HTMLVideoElement
        this.roomEnded = config.roomStatus === 'selesai';
        this.unreadChat = 0;

        // Recording state (Host only)
        this.isRecording = false;
        this.remoteRecordingActive = false;
        this.recordingId = null;
        this.uploadToken = null;
        this.mediaRecorder = null;
        this.recordCanvas = null;
        this.recordCtx = null;
        this.recordDrawInterval = null;
        this.recordAudioCtx = null;
        this.recordAudioDest = null;
        this.recordAudioSources = new Map();
        this.recordStartMs = 0;
        this.recordTimerInterval = null;
        this.chunkUploadQueue = Promise.resolve();
        this.chunksUploaded = 0;
        this.uploadedBytes = 0;

        this.bindElements();
        this.bindEvents();
        this.initLobbyPreview();
    }

    bindElements() {
        this.el = {
            lobbyView: document.getElementById('sidang-lobby-view'),
            roomView: document.getElementById('sidang-room-view'),
            endedOverlay: document.getElementById('sidang-ended-overlay'),
            endedMessage: document.getElementById('sidang-ended-message'),
            lobbyVideo: document.getElementById('lobby-local-video'),
            lobbyAvatar: document.getElementById('lobby-local-avatar'),
            lobbyWarning: document.getElementById('lobby-media-warning'),
            lobbyMicBtn: document.getElementById('lobby-toggle-mic'),
            lobbyCamBtn: document.getElementById('lobby-toggle-cam'),
            joinBtn: document.getElementById('btn-join-room'),
            reopenBtn: document.getElementById('btn-reopen-room'),

            videoGrid: document.getElementById('sidang-video-grid'),
            participantCount: document.getElementById('participant-count-badge'),
            participantList: document.getElementById('sidang-participants-list'),
            chatList: document.getElementById('sidang-chat-list'),
            chatForm: document.getElementById('sidang-chat-form'),
            chatInput: document.getElementById('sidang-chat-input'),
            chatUnreadBadge: document.getElementById('chat-unread-badge'),

            micBtn: document.getElementById('ctrl-toggle-mic'),
            camBtn: document.getElementById('ctrl-toggle-cam'),
            screenBtn: document.getElementById('ctrl-toggle-screen'),
            recordBtn: document.getElementById('ctrl-toggle-record'),
            recordBtnLabel: document.getElementById('ctrl-record-label'),
            leaveBtn: document.getElementById('ctrl-leave-room'),
            endBtn: document.getElementById('ctrl-end-room'),

            recStatusBanner: document.getElementById('recording-status-banner'),
            recTimerText: document.getElementById('recording-timer-text'),
            recUploadText: document.getElementById('recording-upload-text'),
            remoteRecIndicator: document.getElementById('remote-recording-indicator'),

            sideDrawer: document.getElementById('sidang-side-drawer'),
            drawerToggleBtn: document.getElementById('ctrl-toggle-drawer'),
            drawerCloseBtn: document.getElementById('btn-close-drawer'),
            tabButtons: document.querySelectorAll('[data-drawer-tab]'),
            tabPanels: document.querySelectorAll('[data-drawer-panel]'),

            guestLinkInput: document.getElementById('guest-link-input'),
            copyGuestBtn: document.getElementById('btn-copy-guest-link'),
            toggleGuestBtn: document.getElementById('btn-toggle-guest-link'),
            regenGuestBtn: document.getElementById('btn-regen-guest-link'),
            guestStatusBadge: document.getElementById('guest-link-status-badge'),

            recordingsList: document.getElementById('sidang-recordings-list'),
            toastContainer: document.getElementById('sidang-toast-container'),
        };
    }

    bindEvents() {
        this.el.lobbyMicBtn?.addEventListener('click', () => this.toggleAudio());
        this.el.lobbyCamBtn?.addEventListener('click', () => this.toggleVideo());
        this.el.joinBtn?.addEventListener('click', () => this.joinRoom());
        this.el.reopenBtn?.addEventListener('click', () => this.reopenRoom());

        this.el.micBtn?.addEventListener('click', () => this.toggleAudio());
        this.el.camBtn?.addEventListener('click', () => this.toggleVideo());
        this.el.screenBtn?.addEventListener('click', () => this.toggleScreenShare());
        this.el.recordBtn?.addEventListener('click', () => this.toggleRecording());
        this.el.leaveBtn?.addEventListener('click', () => this.leaveRoom(true));
        this.el.endBtn?.addEventListener('click', () => this.endRoomForAll());

        this.el.drawerToggleBtn?.addEventListener('click', () => this.toggleDrawer());
        this.el.drawerCloseBtn?.addEventListener('click', () => this.closeDrawer());

        this.el.tabButtons.forEach((btn) => {
            btn.addEventListener('click', () => this.switchDrawerTab(btn.dataset.drawerTab));
        });

        this.el.chatForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.sendChatMessage();
        });

        this.el.copyGuestBtn?.addEventListener('click', () => this.copyGuestLink());
        this.el.toggleGuestBtn?.addEventListener('click', () => this.manageGuestLink('toggle'));
        this.el.regenGuestBtn?.addEventListener('click', () => this.manageGuestLink('regenerate'));

        window.addEventListener('beforeunload', () => {
            if (this.joined && this.peerId) {
                const body = new URLSearchParams({
                    _token: this.csrfToken,
                    peer_id: this.peerId,
                });
                navigator.sendBeacon(this.config.urls.leave, body);
            }
        });
    }

    showToast(message, type = 'info') {
        if (!this.el.toastContainer) return;
        const colors = {
            success: 'bg-emerald-600 text-white border-emerald-500',
            error: 'bg-rose-600 text-white border-rose-500',
            warning: 'bg-amber-600 text-white border-amber-500',
            info: 'bg-slate-800 text-white border-slate-700',
        };
        const toast = document.createElement('div');
        toast.className = `px-4 py-2.5 rounded-xl border shadow-xl text-xs font-semibold flex items-center gap-2 transition-all ${colors[type] || colors.info}`;
        toast.textContent = message;
        this.el.toastContainer.appendChild(toast);
        setTimeout(() => {
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    async apiPost(url, payload = {}) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': this.csrfToken,
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            throw new Error(data.error || data.message || `HTTP ${res.status}`);
        }
        return data;
    }

    async initLobbyPreview() {
        if (this.roomEnded) {
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.audioEnabled = false;
            this.videoEnabled = false;
            this.setMediaWarning('Browser tidak mendukung akses kamera/mikrofon langsung (pastikan akses melalui HTTPS atau localhost). Anda tetap dapat bergabung dalam mode simak.');
            this.syncControlButtons();
            return;
        }

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true },
            });
            this.cameraStream = stream;
            this.localStream = stream;
            this.audioEnabled = true;
            this.videoEnabled = true;
        } catch (err) {
            try {
                const audioOnly = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
                this.cameraStream = audioOnly;
                this.localStream = audioOnly;
                this.audioEnabled = true;
                this.videoEnabled = false;
                this.setMediaWarning('Kamera tidak tersedia atau izin kamera ditolak. Anda bergabung dengan mode audio saja.');
            } catch (err2) {
                this.localStream = new MediaStream();
                this.audioEnabled = false;
                this.videoEnabled = false;
                this.setMediaWarning('Izin kamera & mikrofon belum diaktifkan. Anda tetap dapat masuk dalam mode simak dan chat.');
            }
        }

        if (this.el.lobbyVideo && this.localStream) {
            this.el.lobbyVideo.srcObject = this.localStream;
        }
        this.syncControlButtons();
    }

    setMediaWarning(text) {
        this.mediaWarning = text;
        if (this.el.lobbyWarning) {
            this.el.lobbyWarning.textContent = text;
            this.el.lobbyWarning.classList.remove('hidden');
        }
    }

    toggleAudio() {
        const tracks = this.localStream ? this.localStream.getAudioTracks() : [];
        if (tracks.length === 0) {
            this.showToast('Mikrofon tidak terdeteksi pada perangkat ini.', 'warning');
            return;
        }
        this.audioEnabled = !this.audioEnabled;
        tracks.forEach((t) => {
            t.enabled = this.audioEnabled;
        });
        this.syncControlButtons();
        this.updateLocalTileMeta();
    }

    toggleVideo() {
        if (this.screenSharing) {
            this.showToast('Hentikan berbagi layar terlebih dahulu untuk mengubah kamera.', 'info');
            return;
        }
        const tracks = this.localStream ? this.localStream.getVideoTracks() : [];
        if (tracks.length === 0) {
            this.showToast('Kamera tidak terdeteksi pada perangkat ini.', 'warning');
            return;
        }
        this.videoEnabled = !this.videoEnabled;
        tracks.forEach((t) => {
            t.enabled = this.videoEnabled;
        });
        this.syncControlButtons();
        this.updateLocalTileMeta();
    }

    syncControlButtons() {
        const setLobbyStyle = (btn, active) => {
            if (!btn) return;
            btn.classList.toggle('bg-white/95', active);
            btn.classList.toggle('hover:bg-white', active);
            btn.classList.toggle('text-[#0c2a55]', active);
            btn.classList.toggle('border-gray-200', active);
            btn.classList.toggle('bg-rose-600', !active);
            btn.classList.toggle('hover:bg-rose-700', !active);
            btn.classList.toggle('text-white', !active);
            btn.classList.toggle('border-rose-600', !active);
        };

        const setBarStyle = (btn, active) => {
            if (!btn) return;
            btn.classList.toggle('bg-slate-100', active);
            btn.classList.toggle('hover:bg-slate-200', active);
            btn.classList.toggle('text-slate-800', active);
            btn.classList.toggle('border-slate-200', active);
            btn.classList.toggle('bg-rose-600', !active);
            btn.classList.toggle('hover:bg-rose-700', !active);
            btn.classList.toggle('text-white', !active);
            btn.classList.toggle('border-rose-600', !active);
        };

        setLobbyStyle(this.el.lobbyMicBtn, this.audioEnabled);
        setLobbyStyle(this.el.lobbyCamBtn, this.videoEnabled);
        setBarStyle(this.el.micBtn, this.audioEnabled);
        setBarStyle(this.el.camBtn, this.videoEnabled);

        if (this.el.lobbyAvatar && this.el.lobbyVideo) {
            const hasActiveVideo = this.videoEnabled && this.localStream && this.localStream.getVideoTracks().length > 0;
            this.el.lobbyAvatar.classList.toggle('hidden', hasActiveVideo);
            this.el.lobbyVideo.classList.toggle('opacity-0', !hasActiveVideo);
        }

        if (this.el.screenBtn) {
            this.el.screenBtn.classList.toggle('bg-[#1d68d8]', this.screenSharing);
            this.el.screenBtn.classList.toggle('text-white', this.screenSharing);
            this.el.screenBtn.classList.toggle('border-[#1d68d8]', this.screenSharing);
            this.el.screenBtn.classList.toggle('bg-slate-100', !this.screenSharing);
            this.el.screenBtn.classList.toggle('text-slate-800', !this.screenSharing);
            this.el.screenBtn.classList.toggle('border-slate-200', !this.screenSharing);
        }
    }

    async joinRoom() {
        if (this.joined || !this.el.joinBtn) return;
        this.el.joinBtn.disabled = true;
        this.el.joinBtn.textContent = 'Menghubungkan ke Ruang Sidang...';

        try {
            const data = await this.apiPost(this.config.urls.join, {
                audio_enabled: this.audioEnabled,
                video_enabled: this.videoEnabled,
            });

            this.peerId = data.peer_id;
            this.lastSignalId = data.last_signal_id || 0;
            this.joined = true;

            this.el.lobbyView?.classList.add('hidden');
            this.el.roomView?.classList.remove('hidden');

            this.ensureLocalTile();
            this.syncParticipants(data.participants || []);
            (data.chats || []).forEach((c) => this.appendChatBubble(c));
            this.updateRemoteRecordingIndicator(Boolean(data.is_recording));

            this.startPolling();
            this.showToast('Berhasil terhubung ke Ruang Sidang Virtual BHP Surabaya.', 'success');
        } catch (err) {
            this.showToast(err.message || 'Gagal masuk ke ruang sidang.', 'error');
            this.el.joinBtn.disabled = false;
            this.el.joinBtn.textContent = 'Masuk Ruang Sidang Sekarang';
        }
    }

    async reopenRoom() {
        try {
            await this.apiPost(this.config.urls.reopen, {});
            window.location.reload();
        } catch (err) {
            this.showToast(err.message || 'Gagal membuka kembali ruang sidang.', 'error');
        }
    }

    startPolling() {
        if (this.pollTimer) clearInterval(this.pollTimer);
        this.pollOnce();
        this.pollTimer = setInterval(() => this.pollOnce(), 1300);
    }

    async pollOnce() {
        if (!this.joined || !this.peerId || this.pollInFlight) return;
        this.pollInFlight = true;

        try {
            const data = await this.apiPost(this.config.urls.poll, {
                peer_id: this.peerId,
                after_id: this.lastSignalId,
                audio_enabled: this.audioEnabled,
                video_enabled: this.videoEnabled,
                screen_sharing: this.screenSharing,
            });

            if (typeof data.last_signal_id === 'number' && data.last_signal_id > this.lastSignalId) {
                this.lastSignalId = data.last_signal_id;
            }

            if (data.room_status === 'selesai') {
                this.handleRoomEnded('Host telah mengakhiri sesi ruang sidang.');
                return;
            }

            this.updateRemoteRecordingIndicator(Boolean(data.is_recording));
            this.syncParticipants(data.participants || []);

            for (const signal of data.signals || []) {
                await this.handleSignal(signal);
            }
        } catch (err) {
            // Abaikan error jaringan sesaat agar polling otomatis mencoba lagi
            console.warn('Sidang poll warning:', err);
        } finally {
            this.pollInFlight = false;
        }
    }

    syncParticipants(list) {
        const activeIds = new Set();

        for (const p of list) {
            activeIds.add(p.peer_id);
            this.participants.set(p.peer_id, p);

            if (p.peer_id !== this.peerId) {
                this.ensureRemoteTile(p);
                this.updateRemoteTileMeta(p);

                if (!this.peers.has(p.peer_id)) {
                    const shouldOffer = this.peerId > p.peer_id;
                    this.createPeerConnection(p.peer_id, shouldOffer);
                }
            }
        }

        // Bersihkan peserta yang sudah keluar
        for (const existingPeerId of Array.from(this.participants.keys())) {
            if (existingPeerId !== this.peerId && !activeIds.has(existingPeerId)) {
                this.participants.delete(existingPeerId);
                this.closePeer(existingPeerId);
            }
        }

        this.renderParticipantsDrawer();
        this.updateGridLayout();
    }

    createPeerConnection(remotePeerId, initiateOffer) {
        const pc = new RTCPeerConnection({
            iceServers: this.config.iceServers || [{ urls: ['stun:stun.l.google.com:19302'] }],
        });

        const peerState = {
            pc,
            stream: new MediaStream(),
            queuedCandidates: [],
        };
        this.peers.set(remotePeerId, peerState);

        if (this.localStream) {
            this.localStream.getTracks().forEach((track) => {
                pc.addTrack(track, this.localStream);
            });
        }

        pc.onicecandidate = (event) => {
            if (event.candidate) {
                this.apiPost(this.config.urls.signal, {
                    from_peer_id: this.peerId,
                    to_peer_id: remotePeerId,
                    type: 'ice',
                    payload: { candidate: event.candidate.toJSON() },
                }).catch(() => {});
            }
        };

        pc.ontrack = (event) => {
            const incomingStream = event.streams && event.streams[0];
            if (incomingStream) {
                peerState.stream = incomingStream;
            } else {
                peerState.stream.addTrack(event.track);
            }

            const videoEl = this.remoteVideoEls.get(remotePeerId);
            if (videoEl) {
                videoEl.srcObject = peerState.stream;
                videoEl.play().catch(() => {});
            }

            if (this.isRecording) {
                this.attachStreamToAudioMixer(remotePeerId, peerState.stream);
            }
        };

        pc.onconnectionstatechange = () => {
            const badge = document.getElementById(`conn-badge-${remotePeerId}`);
            if (badge) {
                if (pc.connectionState === 'connected') {
                    badge.className = 'w-2 h-2 rounded-full bg-emerald-400';
                    badge.title = 'Tersambung';
                } else if (pc.connectionState === 'connecting') {
                    badge.className = 'w-2 h-2 rounded-full bg-amber-400 animate-pulse';
                    badge.title = 'Menyambungkan...';
                } else if (pc.connectionState === 'failed' || pc.connectionState === 'disconnected') {
                    badge.className = 'w-2 h-2 rounded-full bg-rose-500';
                    badge.title = 'Koneksi terputus';
                }
            }
        };

        if (initiateOffer) {
            pc.createOffer({ offerToReceiveAudio: true, offerToReceiveVideo: true })
                .then((offer) => pc.setLocalDescription(offer).then(() => offer))
                .then((offer) =>
                    this.apiPost(this.config.urls.signal, {
                        from_peer_id: this.peerId,
                        to_peer_id: remotePeerId,
                        type: 'offer',
                        payload: { sdp: offer.sdp, type: offer.type },
                    })
                )
                .catch((err) => console.warn('Offer error:', err));
        }

        return peerState;
    }

    async handleSignal(signal) {
        if (signal.type === 'room_ended') {
            const endedBy = signal.payload?.ended_by || 'Host';
            this.handleRoomEnded(`${endedBy} telah mengakhiri ruang sidang virtual.`);
            return;
        }

        if (signal.type === 'chat') {
            this.appendChatBubble(signal);
            return;
        }

        const remotePeerId = signal.from_peer_id;
        let peerState = this.peers.get(remotePeerId);

        if (signal.type === 'offer') {
            if (!peerState) {
                peerState = this.createPeerConnection(remotePeerId, false);
            }
            const pc = peerState.pc;
            await pc.setRemoteDescription(new RTCSessionDescription(signal.payload));
            for (const cand of peerState.queuedCandidates) {
                await pc.addIceCandidate(new RTCIceCandidate(cand)).catch(() => {});
            }
            peerState.queuedCandidates = [];

            const answer = await pc.createAnswer();
            await pc.setLocalDescription(answer);

            await this.apiPost(this.config.urls.signal, {
                from_peer_id: this.peerId,
                to_peer_id: remotePeerId,
                type: 'answer',
                payload: { sdp: answer.sdp, type: answer.type },
            });
        } else if (signal.type === 'answer' && peerState) {
            const pc = peerState.pc;
            if (pc.signalingState === 'have-local-offer') {
                await pc.setRemoteDescription(new RTCSessionDescription(signal.payload));
                for (const cand of peerState.queuedCandidates) {
                    await pc.addIceCandidate(new RTCIceCandidate(cand)).catch(() => {});
                }
                peerState.queuedCandidates = [];
            }
        } else if (signal.type === 'ice' && signal.payload?.candidate) {
            if (!peerState) {
                peerState = this.createPeerConnection(remotePeerId, false);
            }
            if (peerState.pc.remoteDescription && peerState.pc.remoteDescription.type) {
                await peerState.pc.addIceCandidate(new RTCIceCandidate(signal.payload.candidate)).catch(() => {});
            } else {
                peerState.queuedCandidates.push(signal.payload.candidate);
            }
        }
    }

    closePeer(remotePeerId) {
        const peerState = this.peers.get(remotePeerId);
        if (peerState) {
            try {
                peerState.pc.close();
            } catch {}
            this.peers.delete(remotePeerId);
        }
        const tile = document.getElementById(`tile-${remotePeerId}`);
        if (tile) tile.remove();
        this.remoteVideoEls.delete(remotePeerId);

        const audioNode = this.recordAudioSources.get(remotePeerId);
        if (audioNode) {
            try {
                audioNode.disconnect();
            } catch {}
            this.recordAudioSources.delete(remotePeerId);
        }
    }

    ensureLocalTile() {
        if (!this.el.videoGrid || document.getElementById('tile-local')) return;

        const tile = document.createElement('div');
        tile.id = 'tile-local';
        tile.className = 'relative rounded-2xl overflow-hidden bg-slate-900 border border-slate-700/80 shadow-xl aspect-video flex items-center justify-center group';
        tile.innerHTML = `
            <video id="video-local" autoplay muted playsinline class="w-full h-full object-cover"></video>
            <div id="avatar-local" class="absolute inset-0 flex flex-col items-center justify-center bg-gradient-to-br from-[#0c2a55] to-slate-900 hidden">
                <div class="w-20 h-20 rounded-full bg-blue-500/20 border-2 border-blue-400/50 text-white font-extrabold text-2xl flex items-center justify-center shadow-lg">
                    ${escapeHtml(initialsOf(this.config.displayName))}
                </div>
                <span class="text-xs text-blue-200 mt-2 font-medium">Kamera Nonaktif</span>
            </div>
            <div class="absolute top-3 left-3 flex items-center gap-1.5">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-600/90 text-white backdrop-blur-xs">Anda</span>
                ${this.config.isHost ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/90 text-slate-950 backdrop-blur-xs">Host</span>' : ''}
            </div>
            <div class="absolute bottom-3 left-3 right-3 flex items-center justify-between gap-2">
                <div class="px-2.5 py-1 rounded-lg bg-slate-950/75 backdrop-blur-xs text-white text-xs font-semibold truncate max-w-[85%]">
                    <span>${escapeHtml(this.config.displayName)}</span>
                    <span class="text-slate-300 font-normal ml-1.5 text-[11px]">· ${escapeHtml(this.config.roleLabel)}</span>
                </div>
                <span id="local-mic-muted" class="hidden px-2 py-1 rounded-lg bg-rose-600/90 text-white text-[10px] font-bold">Mati</span>
            </div>
        `;
        this.el.videoGrid.appendChild(tile);

        const videoEl = document.getElementById('video-local');
        if (videoEl && this.localStream) {
            videoEl.srcObject = this.localStream;
        }
        this.updateLocalTileMeta();
        this.updateGridLayout();
    }

    updateLocalTileMeta() {
        const avatar = document.getElementById('avatar-local');
        const videoEl = document.getElementById('video-local');
        const micMuted = document.getElementById('local-mic-muted');

        const showVideo = this.screenSharing || (this.videoEnabled && this.localStream && this.localStream.getVideoTracks().length > 0);
        if (avatar) avatar.classList.toggle('hidden', showVideo);
        if (videoEl) {
            videoEl.classList.toggle('opacity-0', !showVideo);
            videoEl.classList.toggle('object-contain', this.screenSharing);
            videoEl.classList.toggle('object-cover', !this.screenSharing);
        }
        if (micMuted) micMuted.classList.toggle('hidden', this.audioEnabled);
    }

    ensureRemoteTile(participant) {
        if (!this.el.videoGrid || document.getElementById(`tile-${participant.peer_id}`)) return;

        const tile = document.createElement('div');
        tile.id = `tile-${participant.peer_id}`;
        tile.className = 'relative rounded-2xl overflow-hidden bg-slate-900 border border-slate-700/80 shadow-xl aspect-video flex items-center justify-center';
        tile.innerHTML = `
            <video id="video-${participant.peer_id}" autoplay playsinline class="w-full h-full object-cover"></video>
            <div id="avatar-${participant.peer_id}" class="absolute inset-0 flex flex-col items-center justify-center bg-gradient-to-br from-slate-800 to-slate-950">
                <div class="w-20 h-20 rounded-full bg-slate-700/80 border-2 border-slate-500/50 text-white font-extrabold text-2xl flex items-center justify-center">
                    ${escapeHtml(initialsOf(participant.display_name))}
                </div>
                <span class="text-xs text-slate-300 mt-2 font-medium">${escapeHtml(participant.display_name)}</span>
            </div>
            <div class="absolute top-3 left-3 flex items-center gap-1.5">
                <span id="conn-badge-${participant.peer_id}" class="w-2 h-2 rounded-full bg-amber-400 animate-pulse" title="Menyambungkan..."></span>
                ${participant.is_host ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/90 text-slate-950">Host</span>' : ''}
                ${participant.is_guest ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-500/90 text-white">Tamu</span>' : ''}
            </div>
            <div class="absolute bottom-3 left-3 right-3 flex items-center justify-between gap-2">
                <div class="px-2.5 py-1 rounded-lg bg-slate-950/75 backdrop-blur-xs text-white text-xs font-semibold truncate max-w-[85%]">
                    <span>${escapeHtml(participant.display_name)}</span>
                    <span class="text-slate-300 font-normal ml-1.5 text-[11px]">· ${escapeHtml(participant.role_label)}</span>
                </div>
                <span id="muted-${participant.peer_id}" class="hidden px-2 py-1 rounded-lg bg-rose-600/90 text-white text-[10px] font-bold">Mati</span>
            </div>
        `;
        this.el.videoGrid.appendChild(tile);

        const videoEl = document.getElementById(`video-${participant.peer_id}`);
        this.remoteVideoEls.set(participant.peer_id, videoEl);

        const existingPeer = this.peers.get(participant.peer_id);
        if (existingPeer && existingPeer.stream) {
            videoEl.srcObject = existingPeer.stream;
        }
    }

    updateRemoteTileMeta(participant) {
        const avatar = document.getElementById(`avatar-${participant.peer_id}`);
        const videoEl = this.remoteVideoEls.get(participant.peer_id);
        const mutedBadge = document.getElementById(`muted-${participant.peer_id}`);

        const showVideo = Boolean(participant.video_enabled || participant.screen_sharing);
        if (avatar) avatar.classList.toggle('hidden', showVideo);
        if (videoEl) {
            videoEl.classList.toggle('object-contain', Boolean(participant.screen_sharing));
            videoEl.classList.toggle('object-cover', !participant.screen_sharing);
        }
        if (mutedBadge) mutedBadge.classList.toggle('hidden', Boolean(participant.audio_enabled));
    }

    updateGridLayout() {
        if (!this.el.videoGrid) return;
        const count = this.el.videoGrid.children.length;

        this.el.videoGrid.classList.remove('grid-cols-1', 'md:grid-cols-2', 'lg:grid-cols-3', 'max-w-4xl', 'mx-auto');
        if (count <= 1) {
            this.el.videoGrid.classList.add('grid-cols-1', 'max-w-4xl', 'mx-auto');
        } else if (count <= 4) {
            this.el.videoGrid.classList.add('grid-cols-1', 'md:grid-cols-2');
        } else {
            this.el.videoGrid.classList.add('grid-cols-1', 'md:grid-cols-2', 'lg:grid-cols-3');
        }
    }

    renderParticipantsDrawer() {
        const list = Array.from(this.participants.values());
        if (this.el.participantCount) {
            this.el.participantCount.textContent = String(Math.max(1, list.length));
        }
        if (!this.el.participantList) return;

        this.el.participantList.innerHTML = list
            .map(
                (p) => `
                <div class="flex items-center justify-between gap-2.5 p-2.5 rounded-xl bg-slate-50 border border-gray-200/80">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-blue-50 border border-blue-200 text-[#1d68d8] font-bold text-xs flex items-center justify-center shrink-0">
                            ${escapeHtml(initialsOf(p.display_name))}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-gray-900 truncate">
                                ${escapeHtml(p.display_name)} ${p.peer_id === this.peerId ? '<span class="text-[#1d68d8] font-semibold">(Anda)</span>' : ''}
                            </p>
                            <p class="text-[10px] text-gray-500 truncate">${escapeHtml(p.role_label)}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0 text-[10px] font-bold">
                        <span class="px-1.5 py-0.5 rounded-md border ${p.audio_enabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}">${p.audio_enabled ? 'Mic' : 'Mute'}</span>
                        <span class="px-1.5 py-0.5 rounded-md border ${p.video_enabled || p.screen_sharing ? 'bg-blue-50 text-[#1d68d8] border-blue-200' : 'bg-gray-100 text-gray-500 border-gray-200'}">${p.screen_sharing ? 'Layar' : p.video_enabled ? 'Cam' : 'Off'}</span>
                    </div>
                </div>
            `
            )
            .join('');
    }

    async toggleScreenShare() {
        if (this.screenSharing) {
            await this.stopScreenShare();
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
            this.showToast('Browser tidak mendukung berbagi layar.', 'warning');
            return;
        }

        try {
            const screenStream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: false });
            const screenTrack = screenStream.getVideoTracks()[0];
            if (!screenTrack) return;

            this.screenStream = screenStream;
            this.screenSharing = true;

            screenTrack.onended = () => {
                this.stopScreenShare();
            };

            await this.replaceOutgoingVideoTrack(screenTrack);

            const localVideo = document.getElementById('video-local');
            if (localVideo) {
                localVideo.srcObject = new MediaStream([screenTrack, ...(this.localStream ? this.localStream.getAudioTracks() : [])]);
            }

            this.syncControlButtons();
            this.updateLocalTileMeta();
            this.showToast('Berbagi layar aktif.', 'info');
        } catch (err) {
            if (err.name !== 'NotAllowedError') {
                this.showToast('Gagal memulai berbagi layar.', 'error');
            }
        }
    }

    async stopScreenShare() {
        if (!this.screenSharing) return;
        this.screenSharing = false;

        if (this.screenStream) {
            this.screenStream.getTracks().forEach((t) => t.stop());
            this.screenStream = null;
        }

        const camTrack = this.cameraStream ? this.cameraStream.getVideoTracks()[0] : null;
        if (camTrack) {
            camTrack.enabled = this.videoEnabled;
            await this.replaceOutgoingVideoTrack(camTrack);
        }

        const localVideo = document.getElementById('video-local');
        if (localVideo && this.localStream) {
            localVideo.srcObject = this.localStream;
        }

        this.syncControlButtons();
        this.updateLocalTileMeta();
    }

    async replaceOutgoingVideoTrack(newTrack) {
        for (const peerState of this.peers.values()) {
            const sender = peerState.pc.getSenders().find((s) => s.track && s.track.kind === 'video');
            if (sender) {
                await sender.replaceTrack(newTrack).catch(() => {});
            } else if (this.localStream) {
                peerState.pc.addTrack(newTrack, this.localStream);
            }
        }
    }

    // ==================== BUILT-IN COMPOSITE SERVER RECORDING ====================

    async toggleRecording() {
        if (!this.config.isHost) return;
        if (this.isRecording) {
            await this.stopRecording();
        } else {
            await this.startRecording();
        }
    }

    pickRecordingMimeType() {
        const candidates = [
            'video/webm;codecs=vp9,opus',
            'video/webm;codecs=vp8,opus',
            'video/webm',
            'video/mp4',
        ];
        for (const mime of candidates) {
            if (window.MediaRecorder && MediaRecorder.isTypeSupported(mime)) {
                return mime;
            }
        }
        return 'video/webm';
    }

    async startRecording() {
        if (!window.MediaRecorder) {
            this.showToast('Browser Anda tidak mendukung fitur perekaman video langsung.', 'error');
            return;
        }
        if (this.config.dokumenTerkunci) {
            this.showToast('Berkas layanan sudah dikunci sehingga tidak dapat merekam video baru.', 'error');
            return;
        }

        const mimeType = this.pickRecordingMimeType();

        try {
            const startResp = await this.apiPost(this.config.urls.recordingStart, { mime_type: mimeType });
            this.recordingId = startResp.recording_id;
            this.uploadToken = startResp.upload_token;
            this.chunksUploaded = 0;
            this.uploadedBytes = 0;
            this.chunkUploadQueue = Promise.resolve();

            // Siapkan canvas komposit 1280x720 (grid semua peserta + watermark resmi BHP)
            this.recordCanvas = document.createElement('canvas');
            this.recordCanvas.width = 1280;
            this.recordCanvas.height = 720;
            this.recordCtx = this.recordCanvas.getContext('2d');

            this.recordDrawInterval = setInterval(() => this.drawRecordingFrame(), 1000 / 20);
            this.drawRecordingFrame();

            // Siapkan Web Audio mixer untuk menggabungkan audio lokal + seluruh peserta jarak jauh
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            this.recordAudioCtx = new AudioCtx();
            this.recordAudioDest = this.recordAudioCtx.createMediaStreamDestination();
            this.recordAudioSources.clear();

            if (this.localStream) {
                this.attachStreamToAudioMixer('local', this.localStream);
            }
            for (const [remoteId, peerState] of this.peers.entries()) {
                if (peerState.stream) {
                    this.attachStreamToAudioMixer(remoteId, peerState.stream);
                }
            }

            const canvasStream = this.recordCanvas.captureStream(20);
            const combinedTracks = [
                ...canvasStream.getVideoTracks(),
                ...this.recordAudioDest.stream.getAudioTracks(),
            ];
            const compositeStream = new MediaStream(combinedTracks);

            this.mediaRecorder = new MediaRecorder(compositeStream, {
                mimeType,
                videoBitsPerSecond: 1400000,
            });

            this.mediaRecorder.ondataavailable = (event) => {
                if (event.data && event.data.size > 0) {
                    this.enqueueChunkUpload(event.data);
                }
            };

            this.isRecording = true;
            this.recordStartMs = Date.now();
            this.mediaRecorder.start(10000); // Kirim potongan otomatis tiap 10 detik (aman untuk limit cPanel)

            this.updateRecordingUi(true);
            this.recordTimerInterval = setInterval(() => {
                if (this.el.recTimerText) {
                    const sec = Math.floor((Date.now() - this.recordStartMs) / 1000);
                    this.el.recTimerText.textContent = formatDuration(sec);
                }
            }, 1000);

            this.showToast('Perekaman sidang dimulai — video otomatis disimpan bertahap ke server.', 'success');
        } catch (err) {
            this.showToast(err.message || 'Gagal memulai perekaman sidang.', 'error');
            this.cleanupRecordingResources();
        }
    }

    attachStreamToAudioMixer(key, stream) {
        if (!this.recordAudioCtx || !this.recordAudioDest || !stream) return;
        if (stream.getAudioTracks().length === 0) return;
        if (this.recordAudioSources.has(key)) return;

        try {
            const source = this.recordAudioCtx.createMediaStreamSource(stream);
            source.connect(this.recordAudioDest);
            this.recordAudioSources.set(key, source);
        } catch (err) {
            console.warn('Audio mixer attach skipped for', key, err);
        }
    }

    drawRecordingFrame() {
        if (!this.recordCtx || !this.recordCanvas) return;
        const ctx = this.recordCtx;
        const W = this.recordCanvas.width;
        const H = this.recordCanvas.height;

        // Latar belakang studio
        ctx.fillStyle = '#071226';
        ctx.fillRect(0, 0, W, H);

        // Header Watermark Resmi BHP Surabaya
        const headerH = 54;
        ctx.fillStyle = '#0c2a55';
        ctx.fillRect(0, 0, W, headerH);
        ctx.fillStyle = '#1d68d8';
        ctx.fillRect(0, headerH - 2, W, 2);

        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 18px sans-serif';
        ctx.fillText(`PANDU BHP SURABAYA · SIDANG VIRTUAL · ${this.config.nomorPermohonan}`, 20, 33);

        const nowLabel = new Date().toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        }) + ' WIB';
        ctx.fillStyle = '#bfdbfe';
        ctx.font = '600 15px monospace';
        const timeWidth = ctx.measureText(nowLabel).width;
        ctx.fillText(nowLabel, W - timeWidth - 24, 33);

        // Kumpulkan semua sumber video aktif (lokal + remote)
        const tiles = [
            {
                video: document.getElementById('video-local'),
                name: this.config.displayName,
                role: this.config.roleLabel,
                hasVideo: this.screenSharing || this.videoEnabled,
            },
        ];

        for (const [peerId, videoEl] of this.remoteVideoEls.entries()) {
            const p = this.participants.get(peerId);
            tiles.push({
                video: videoEl,
                name: p?.display_name || 'Peserta',
                role: p?.role_label || '',
                hasVideo: Boolean(p?.video_enabled || p?.screen_sharing),
            });
        }

        const count = tiles.length;
        const cols = count === 1 ? 1 : count <= 4 ? 2 : 3;
        const rows = Math.ceil(count / cols);
        const pad = 16;
        const areaTop = headerH + pad;
        const areaW = W - pad * (cols + 1);
        const areaH = H - headerH - pad * (rows + 1);
        const cellW = areaW / cols;
        const cellH = areaH / rows;

        tiles.forEach((tile, idx) => {
            const col = idx % cols;
            const row = Math.floor(idx / cols);
            const x = pad + col * (cellW + pad);
            const y = areaTop + row * (cellH + pad);

            ctx.fillStyle = '#0f172a';
            ctx.fillRect(x, y, cellW, cellH);

            const v = tile.video;
            if (tile.hasVideo && v && v.readyState >= 2 && v.videoWidth > 0 && v.videoHeight > 0) {
                const vRatio = v.videoWidth / v.videoHeight;
                const cRatio = cellW / cellH;
                let sx = 0, sy = 0, sw = v.videoWidth, sh = v.videoHeight;
                if (vRatio > cRatio) {
                    sw = v.videoHeight * cRatio;
                    sx = (v.videoWidth - sw) / 2;
                } else {
                    sh = v.videoWidth / cRatio;
                    sy = (v.videoHeight - sh) / 2;
                }
                ctx.drawImage(v, sx, sy, sw, sh, x, y, cellW, cellH);
            } else {
                // Avatar placeholder saat kamera nonaktif
                ctx.fillStyle = '#1e293b';
                ctx.beginPath();
                ctx.arc(x + cellW / 2, y + cellH / 2 - 10, Math.min(cellW, cellH) * 0.16, 0, Math.PI * 2);
                ctx.fill();
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 28px sans-serif';
                const init = initialsOf(tile.name);
                const iw = ctx.measureText(init).width;
                ctx.fillText(init, x + cellW / 2 - iw / 2, y + cellH / 2);
            }

            // Border tile & label peserta
            ctx.strokeStyle = '#334155';
            ctx.lineWidth = 2;
            ctx.strokeRect(x, y, cellW, cellH);

            ctx.fillStyle = 'rgba(2, 6, 23, 0.78)';
            ctx.fillRect(x + 10, y + cellH - 36, Math.min(cellW - 20, 360), 26);
            ctx.fillStyle = '#f8fafc';
            ctx.font = 'bold 13px sans-serif';
            ctx.fillText(`${tile.name}${tile.role ? ' · ' + tile.role : ''}`.slice(0, 44), x + 18, y + cellH - 19);
        });
    }

    enqueueChunkUpload(blob) {
        const recordingId = this.recordingId;
        const uploadToken = this.uploadToken;
        const durationSeconds = Math.max(1, Math.floor((Date.now() - this.recordStartMs) / 1000));

        this.chunkUploadQueue = this.chunkUploadQueue.then(async () => {
            if (!recordingId || !uploadToken) return;
            const formData = new FormData();
            formData.append('upload_token', uploadToken);
            formData.append('duration_seconds', String(durationSeconds));
            formData.append('chunk', blob, `chunk_${Date.now()}.webm`);

            const chunkUrl = this.config.urls.recordingChunkTemplate.replace('__RECORDING_ID__', String(recordingId));
            const res = await fetch(chunkUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: formData,
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.ok) {
                this.chunksUploaded = data.chunks_received || this.chunksUploaded + 1;
                this.uploadedBytes = data.file_size_bytes || this.uploadedBytes + blob.size;
                if (this.el.recUploadText) {
                    this.el.recUploadText.textContent = `Tersimpan otomatis (${this.chunksUploaded} bagian · ${data.formatted_file_size || ''})`;
                }
            }
        }).catch((err) => {
            console.error('Chunk upload error:', err);
        });
    }

    async stopRecording() {
        if (!this.isRecording || !this.mediaRecorder) return;

        const durationSeconds = Math.max(1, Math.floor((Date.now() - this.recordStartMs) / 1000));
        const recordingId = this.recordingId;
        const uploadToken = this.uploadToken;

        if (this.el.recordBtnLabel) {
            this.el.recordBtnLabel.textContent = 'Menyimpan...';
        }

        await new Promise((resolve) => {
            this.mediaRecorder.onstop = () => resolve();
            try {
                this.mediaRecorder.stop();
            } catch {
                resolve();
            }
        });

        // Tunggu seluruh potongan terakhir selesai diunggah ke server
        await this.chunkUploadQueue;

        try {
            const finishUrl = this.config.urls.recordingFinishTemplate.replace('__RECORDING_ID__', String(recordingId));
            const finishResp = await this.apiPost(finishUrl, {
                upload_token: uploadToken,
                duration_seconds: durationSeconds,
            });

            if (finishResp.ok && finishResp.recording) {
                this.prependSavedRecording(finishResp.recording);
                this.showToast(`Rekaman sidang tersimpan ke sistem (${finishResp.recording.formatted_file_size}).`, 'success');
            }
        } catch (err) {
            this.showToast(err.message || 'Gagal menyelesaikan penyimpanan rekaman.', 'error');
        } finally {
            this.cleanupRecordingResources();
            this.updateRecordingUi(false);
        }
    }

    cleanupRecordingResources() {
        this.isRecording = false;
        this.recordingId = null;
        this.uploadToken = null;

        if (this.recordDrawInterval) {
            clearInterval(this.recordDrawInterval);
            this.recordDrawInterval = null;
        }
        if (this.recordTimerInterval) {
            clearInterval(this.recordTimerInterval);
            this.recordTimerInterval = null;
        }
        if (this.recordAudioCtx) {
            this.recordAudioCtx.close().catch(() => {});
            this.recordAudioCtx = null;
            this.recordAudioDest = null;
            this.recordAudioSources.clear();
        }
        this.mediaRecorder = null;
    }

    updateRecordingUi(active) {
        if (this.el.recStatusBanner) {
            this.el.recStatusBanner.classList.toggle('hidden', !active);
            this.el.recStatusBanner.classList.toggle('inline-flex', active);
        }
        if (this.el.recordBtn) {
            this.el.recordBtn.classList.toggle('bg-rose-600', active);
            this.el.recordBtn.classList.toggle('hover:bg-rose-700', active);
            this.el.recordBtn.classList.toggle('text-white', active);
            this.el.recordBtn.classList.toggle('border-rose-600', active);
            this.el.recordBtn.classList.toggle('bg-slate-100', !active);
            this.el.recordBtn.classList.toggle('hover:bg-slate-200', !active);
            this.el.recordBtn.classList.toggle('text-slate-800', !active);
            this.el.recordBtn.classList.toggle('border-slate-200', !active);
        }
        if (this.el.recordBtnLabel) {
            this.el.recordBtnLabel.textContent = active ? 'Stop & Simpan' : 'Rekam';
        }
        if (!active && this.el.recTimerText) {
            this.el.recTimerText.textContent = '00:00';
        }
    }

    updateRemoteRecordingIndicator(active) {
        this.remoteRecordingActive = active;
        if (this.el.remoteRecIndicator) {
            this.el.remoteRecIndicator.classList.toggle('hidden', !active || this.isRecording);
        }
    }

    prependSavedRecording(rec) {
        if (!this.el.recordingsList) return;
        const emptyEl = this.el.recordingsList.querySelector('[data-empty-recordings]');
        if (emptyEl) emptyEl.remove();

        const card = document.createElement('div');
        card.className = 'p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2';
        card.innerHTML = `
            <div class="flex items-start justify-between gap-2">
                <p class="text-xs font-bold text-gray-900 leading-snug">${escapeHtml(rec.title)}</p>
                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 border border-emerald-200 text-[10px] font-bold shrink-0">Baru</span>
            </div>
            <p class="text-[11px] text-gray-600">Durasi ${escapeHtml(rec.formatted_duration)} · ${escapeHtml(rec.formatted_file_size)}</p>
            <div class="flex items-center gap-2 pt-1">
                <a href="${escapeHtml(rec.stream_url)}" target="_blank" class="px-2.5 py-1 rounded-lg bg-[#1d68d8] hover:bg-blue-700 text-white text-[11px] font-bold">Putar</a>
                <a href="${escapeHtml(rec.download_url)}" class="px-2.5 py-1 rounded-lg bg-white hover:bg-gray-100 border border-gray-200 text-gray-700 text-[11px] font-semibold">Unduh</a>
            </div>
        `;
        this.el.recordingsList.prepend(card);
    }

    // ==================== CHAT, DRAWER & GUEST LINK ====================

    async sendChatMessage() {
        if (!this.el.chatInput || !this.joined || !this.peerId) return;
        const msg = this.el.chatInput.value.trim();
        if (!msg) return;

        this.el.chatInput.value = '';
        try {
            const resp = await this.apiPost(this.config.urls.signal, {
                from_peer_id: this.peerId,
                type: 'chat',
                payload: { message: msg },
            });
            this.appendChatBubble({
                from_peer_id: this.peerId,
                payload: {
                    sender_name: this.config.displayName,
                    sender_role: this.config.roleLabel,
                    message: msg,
                },
                created_at: resp.created_at || new Date().toTimeString().slice(0, 5),
            });
        } catch (err) {
            this.showToast(err.message || 'Pesan gagal dikirim.', 'error');
        }
    }

    appendChatBubble(signal) {
        if (!this.el.chatList) return;
        const isSelf = signal.from_peer_id === this.peerId;
        const bubble = document.createElement('div');
        bubble.className = `flex flex-col ${isSelf ? 'items-end' : 'items-start'}`;
        bubble.innerHTML = `
            <span class="text-[10px] text-gray-400 mb-0.5 px-1">
                ${escapeHtml(signal.payload?.sender_name || 'Peserta')} · ${escapeHtml(signal.created_at || '')}
            </span>
            <div class="max-w-[90%] px-3 py-2 rounded-2xl text-xs leading-relaxed break-words ${
                isSelf ? 'bg-[#1d68d8] text-white rounded-br-sm shadow-2xs' : 'bg-white text-gray-800 border border-gray-200 rounded-bl-sm shadow-2xs'
            }">
                ${escapeHtml(signal.payload?.message || '')}
            </div>
        `;
        this.el.chatList.appendChild(bubble);
        this.el.chatList.scrollTop = this.el.chatList.scrollHeight;

        const drawerClosed = this.el.sideDrawer?.classList.contains('hidden');
        if (!isSelf && drawerClosed) {
            this.unreadChat++;
            if (this.el.chatUnreadBadge) {
                this.el.chatUnreadBadge.textContent = String(this.unreadChat);
                this.el.chatUnreadBadge.classList.remove('hidden');
            }
        }
    }

    toggleDrawer() {
        if (!this.el.sideDrawer) return;
        const opening = this.el.sideDrawer.classList.contains('hidden');
        this.el.sideDrawer.classList.toggle('hidden', !opening);
        if (opening) {
            this.unreadChat = 0;
            this.el.chatUnreadBadge?.classList.add('hidden');
        }
    }

    closeDrawer() {
        this.el.sideDrawer?.classList.add('hidden');
    }

    switchDrawerTab(tabName) {
        this.el.tabButtons.forEach((btn) => {
            const active = btn.dataset.drawerTab === tabName;
            btn.classList.toggle('bg-[#0c2a55]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-gray-600', !active);
            btn.classList.toggle('hover:bg-gray-200/70', !active);
        });
        this.el.tabPanels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.drawerPanel !== tabName);
        });
    }

    async copyGuestLink() {
        const url = this.el.guestLinkInput?.value;
        if (!url) return;
        try {
            await navigator.clipboard.writeText(url);
            this.showToast('Link undangan tamu berhasil disalin!', 'success');
        } catch {
            this.el.guestLinkInput.select();
            document.execCommand('copy');
            this.showToast('Link undangan tamu berhasil disalin!', 'success');
        }
    }

    async manageGuestLink(action) {
        try {
            const resp = await this.apiPost(this.config.urls.guestLink, { action });
            if (this.el.guestLinkInput && resp.guest_url) {
                this.el.guestLinkInput.value = resp.guest_url;
            }
            if (this.el.guestStatusBadge) {
                this.el.guestStatusBadge.textContent = resp.guest_access_enabled ? 'Aktif' : 'Nonaktif';
                this.el.guestStatusBadge.className = resp.guest_access_enabled
                    ? 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200'
                    : 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200';
            }
            this.showToast(
                action === 'regenerate'
                    ? 'Link tamu baru dibuat — link lama otomatis tidak berlaku.'
                    : resp.guest_access_enabled
                      ? 'Link undangan tamu diaktifkan.'
                      : 'Link undangan tamu dinonaktifkan.',
                'info'
            );
        } catch (err) {
            this.showToast(err.message || 'Gagal memperbarui link tamu.', 'error');
        }
    }

    async leaveRoom(redirect = true) {
        if (this.isRecording) {
            await this.stopRecording();
        }
        if (this.pollTimer) {
            clearInterval(this.pollTimer);
            this.pollTimer = null;
        }
        if (this.joined && this.peerId) {
            await this.apiPost(this.config.urls.leave, { peer_id: this.peerId }).catch(() => {});
        }
        this.joined = false;
        this.stopAllMedia();

        if (redirect && this.config.backUrl) {
            window.location.href = this.config.backUrl;
        }
    }

    async endRoomForAll() {
        if (!this.config.isHost) return;
        if (!confirm('Akhiri sesi ruang sidang untuk seluruh peserta? Jika perekaman sedang berjalan, video akan otomatis disimpan terlebih dahulu.')) {
            return;
        }

        if (this.isRecording) {
            await this.stopRecording();
        }

        try {
            await this.apiPost(this.config.urls.endRoom, {});
            this.handleRoomEnded('Sesi sidang telah Anda akhiri dan seluruh peserta dikeluarkan.');
        } catch (err) {
            this.showToast(err.message || 'Gagal mengakhiri ruang sidang.', 'error');
        }
    }

    handleRoomEnded(message) {
        if (this.pollTimer) {
            clearInterval(this.pollTimer);
            this.pollTimer = null;
        }
        this.joined = false;
        this.roomEnded = true;
        this.stopAllMedia();

        if (this.el.endedMessage) {
            this.el.endedMessage.textContent = message;
        }
        this.el.endedOverlay?.classList.remove('hidden');
    }

    stopAllMedia() {
        for (const peerId of Array.from(this.peers.keys())) {
            this.closePeer(peerId);
        }
        if (this.localStream) {
            this.localStream.getTracks().forEach((t) => t.stop());
        }
        if (this.screenStream) {
            this.screenStream.getTracks().forEach((t) => t.stop());
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const configEl = document.getElementById('sidang-room-config');
    if (!configEl) return;
    try {
        const config = JSON.parse(configEl.textContent || '{}');
        window.__sidangRoomApp = new SidangRoomApp(config);
    } catch (err) {
        console.error('Failed to bootstrap SidangRoomApp:', err);
    }
});
