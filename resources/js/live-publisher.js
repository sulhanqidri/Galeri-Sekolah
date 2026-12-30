const initializeLivePublisher = () => {
    const root = document.querySelector('[data-live-operator]');

    if (!root || root.dataset.initialized === 'true') return;
    root.dataset.initialized = 'true';

    const $ = (selector) => root.querySelector(selector);
    const preview = $('[data-live-preview]');
    const previewEmpty = $('[data-live-preview-empty]');
    const cameraSelect = $('[data-live-camera]');
    const microphoneSelect = $('[data-live-microphone]');
    const qualitySelect = $('[data-live-quality]');
    const fpsSelect = $('[data-live-fps]');
    const accessButton = $('[data-live-access]');
    const startButton = $('[data-live-start]');
    const stopButton = $('[data-live-stop]');
    const cameraToggle = $('[data-live-camera-toggle]');
    const microphoneToggle = $('[data-live-microphone-toggle]');
    const flipButton = $('[data-live-flip]');
    const refreshButton = $('[data-live-refresh]');
    const statusLabel = $('[data-live-status]');
    const statusBadge = $('[data-live-badge]');
    const errorBox = $('[data-live-error]');
    const errorTitle = $('[data-live-error-title]');
    const errorDescription = $('[data-live-error-description]');
    const stats = {
        source: $('[data-live-stat-source]'),
        encoded: $('[data-live-stat-encoded]'),
        fps: $('[data-live-stat-fps]'),
        bitrate: $('[data-live-stat-bitrate]'),
        network: $('[data-live-stat-network]'),
        limitation: $('[data-live-stat-limitation]'),
        available: $('[data-live-stat-available]'),
        encoder: $('[data-live-stat-encoder]'),
        packets: $('[data-live-stat-packets]'),
    };

    const state = {
        devices: [],
        stream: null,
        peer: null,
        videoSender: null,
        audioSender: null,
        resourceUrl: null,
        isStarting: false,
        isStopping: false,
        statsTimer: null,
        previousVideo: null,
        previousAudio: null,
        facingMode: 'environment',
        token: null,
        disposed: false,
    };

    const resolutions = {
        auto: { width: 1280, height: 720 },
        '480p': { width: 854, height: 480 },
        '720p': { width: 1280, height: 720 },
        '1080p': { width: 1920, height: 1080 },
    };

    const setStatus = (message, tone = 'neutral') => {
        statusLabel.textContent = message;
        statusBadge.textContent = tone === 'live' ? 'LIVE' : tone === 'warning' ? 'Perhatian' : tone === 'error' ? 'Error' : 'Siap';
        statusBadge.className = 'inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold';

        if (tone === 'live') {
            statusBadge.classList.add('bg-red-50', 'text-red-700');
        } else if (tone === 'warning' || tone === 'error') {
            statusBadge.classList.add('bg-amber-50', 'text-amber-800');
        } else {
            statusBadge.classList.add('bg-[#E7F4ED]', 'text-[#1F5C3D]');
        }
    };

    const showError = (title, description) => {
        errorTitle.textContent = title;
        errorDescription.textContent = description;
        errorBox.classList.remove('hidden');
    };

    const clearError = () => errorBox.classList.add('hidden');

    const explainMediaError = (error, context = 'camera') => {
        const name = error && error.name ? error.name : '';

        if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
            return {
                title: 'Izin perangkat belum diberikan',
                description: 'Izinkan akses ' + (context === 'microphone' ? 'mikrofon' : 'kamera') + ' pada browser, lalu coba lagi.',
            };
        }

        if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
            return {
                title: context === 'microphone' ? 'Mikrofon tidak ditemukan' : 'Kamera tidak ditemukan',
                description: 'Sambungkan perangkat yang didukung, pastikan dikenali sistem operasi, lalu muat ulang daftar perangkat.',
            };
        }

        if (name === 'NotReadableError' || name === 'TrackStartError') {
            return {
                title: 'Perangkat sedang digunakan',
                description: 'Tutup aplikasi lain yang sedang memakai perangkat ini, kemudian coba lagi.',
            };
        }

        if (name === 'OverconstrainedError' || name === 'ConstraintNotSatisfiedError') {
            return {
                title: 'Pengaturan perangkat tidak didukung',
                description: 'Resolusi, FPS, atau perangkat yang dipilih tidak tersedia. Pilih kualitas yang lebih rendah atau kamera lain.',
            };
        }

        if (name === 'NotSupportedError' || name === 'SecurityError') {
            return {
                title: 'Browser tidak mendukung akses perangkat',
                description: 'Gunakan browser modern melalui HTTPS dan pastikan izin kamera serta mikrofon tidak diblokir.',
            };
        }

        if (name === 'AbortError') {
            return {
                title: 'Akses perangkat dibatalkan',
                description: 'Coba aktifkan kamera kembali. Jika masalah berulang, muat ulang halaman.',
            };
        }

        return {
            title: 'Perangkat tidak dapat diakses',
            description: 'Periksa koneksi perangkat, izin browser, dan apakah kamera atau mikrofon sedang digunakan aplikasi lain.',
        };
    };

    const formatRate = (bitsPerSecond) => {
        if (!Number.isFinite(bitsPerSecond) || bitsPerSecond <= 0) return '—';
        if (bitsPerSecond >= 1000000) return (bitsPerSecond / 1000000).toFixed(2) + ' Mbps';
        return Math.round(bitsPerSecond / 1000) + ' Kbps';
    };

    const formatRtt = (seconds) => {
        if (!Number.isFinite(seconds) || seconds <= 0) return '—';
        return Math.round(seconds * 1000) + ' ms';
    };

    const createPreferredSender = (peer, track, kind, preferredMime) => {
        const transceiver = peer.addTransceiver(track, {
            direction: 'sendonly',
            streams: [state.stream],
        });

        if (typeof transceiver.setCodecPreferences === 'function'
            && typeof RTCRtpSender !== 'undefined'
            && typeof RTCRtpSender.getCapabilities === 'function') {
            const capabilities = RTCRtpSender.getCapabilities(kind);
            const codecs = capabilities ? capabilities.codecs : [];
            const preferred = codecs.filter((codec) => codec.mimeType.toLowerCase() === preferredMime);
            const remaining = codecs.filter((codec) => codec.mimeType.toLowerCase() !== preferredMime);

            if (preferred.length > 0) {
                transceiver.setCodecPreferences([...preferred, ...remaining]);
            }
        }

        return transceiver.sender;
    };

    const currentVideoTrack = () => state.stream ? state.stream.getVideoTracks().find((track) => track.readyState === 'live') || null : null;
    const currentAudioTrack = () => state.stream ? state.stream.getAudioTracks().find((track) => track.readyState === 'live') || null : null;

    const updateControls = () => {
        const hasVideo = Boolean(currentVideoTrack());
        const hasAudio = Boolean(currentAudioTrack());
        const publishing = Boolean(state.peer) && !state.isStopping;

        accessButton.disabled = state.disposed || state.isStarting || state.isStopping || publishing || hasVideo;
        startButton.disabled = state.disposed || !hasVideo || state.isStarting || state.isStopping || publishing;
        stopButton.disabled = state.disposed || !publishing || state.isStarting || state.isStopping;
        if (typeof RTCPeerConnection === 'undefined') startButton.disabled = true;
        cameraToggle.disabled = state.disposed || !hasVideo;
        microphoneToggle.disabled = state.disposed || !hasAudio;
        flipButton.disabled = state.disposed || !hasVideo || state.isStarting || state.isStopping;
        cameraSelect.disabled = state.disposed || state.isStarting || state.isStopping;
        microphoneSelect.disabled = state.disposed || state.isStarting || state.isStopping;
        qualitySelect.disabled = state.disposed || state.isStarting || state.isStopping;
        fpsSelect.disabled = state.disposed || state.isStarting || state.isStopping;
        refreshButton.disabled = state.disposed;
    };

    const populateSelect = (select, devices, placeholder, selectedValue, fallbackLabel) => {
        const fragment = document.createDocumentFragment();
        const first = document.createElement('option');
        first.value = '';
        first.textContent = placeholder;
        fragment.appendChild(first);

        devices.forEach((device, index) => {
            const option = document.createElement('option');
            option.value = device.deviceId;
            option.textContent = device.label || (fallbackLabel + ' ' + (index + 1));
            fragment.appendChild(option);
        });

        select.replaceChildren(fragment);
        if (selectedValue && devices.some((device) => device.deviceId === selectedValue)) {
            select.value = selectedValue;
        } else if (select === cameraSelect && devices.length === 1) {
            select.value = devices[0].deviceId;
        }
    };

    const refreshDevices = async () => {
        if (!navigator.mediaDevices || typeof navigator.mediaDevices.enumerateDevices !== 'function') return;

        try {
            const previousCamera = cameraSelect.value || currentVideoTrack()?.getSettings().deviceId || '';
            const previousMicrophone = microphoneSelect.value || currentAudioTrack()?.getSettings().deviceId || '';
            state.devices = await navigator.mediaDevices.enumerateDevices();

            const cameras = state.devices.filter((device) => device.kind === 'videoinput');
            const microphones = state.devices.filter((device) => device.kind === 'audioinput');

            populateSelect(cameraSelect, cameras, 'Pilih kamera', previousCamera, 'Kamera');
            populateSelect(microphoneSelect, microphones, 'Mikrofon bawaan / otomatis', previousMicrophone, 'Mikrofon');

            if (cameras.length === 0) {
                setStatus('Belum ada kamera yang terdeteksi.');
            } else if (!currentVideoTrack()) {
                setStatus(cameras.length + ' kamera terdeteksi. Aktifkan kamera untuk melihat preview.');
            }

            updateControls();
        } catch (error) {
            showError('Daftar perangkat tidak dapat dibaca', 'Periksa izin browser dan muat ulang daftar perangkat.');
        }
    };

    const buildVideoConstraints = (options = {}) => {
        const quality = resolutions[qualitySelect.value] || resolutions.auto;
        const fps = Math.max(1, Number(fpsSelect.value) || 30);
        const constraints = {
            width: { ideal: quality.width },
            height: { ideal: quality.height },
            frameRate: { ideal: fps, max: fps },
        };

        if (options.facingMode) {
            constraints.facingMode = { ideal: options.facingMode };
        } else {
            const deviceId = options.deviceId !== undefined ? options.deviceId : cameraSelect.value;
            if (deviceId) constraints.deviceId = { exact: deviceId };
        }

        return constraints;
    };

    const buildAudioConstraints = (deviceId = microphoneSelect.value) => {
        const constraints = {
            echoCancellation: true,
            noiseSuppression: true,
            autoGainControl: true,
        };

        if (deviceId) constraints.deviceId = { exact: deviceId };
        return constraints;
    };

    const attachVideoTrack = async (newTrack) => {
        const oldTracks = state.stream ? state.stream.getVideoTracks() : [];

        if (state.videoSender) {
            await state.videoSender.replaceTrack(newTrack);
        } else if (state.peer) {
            state.videoSender = createPreferredSender(state.peer, newTrack, 'video', 'video/h264');
        }

        oldTracks.forEach((track) => {
            state.stream.removeTrack(track);
            if (track !== newTrack) track.stop();
        });

        if (!state.stream) state.stream = new MediaStream();
        state.stream.addTrack(newTrack);
        newTrack.addEventListener('ended', () => {
            if (state.stream && currentVideoTrack() === null) {
                setStatus('Kamera terputus. Sambungkan kembali atau pilih kamera lain.', 'warning');
                showError('Kamera terputus', 'Perangkat kamera dilepas atau berhenti. Pilih kamera lain untuk melanjutkan.');
                updateControls();
            }
        }, { once: true });

        preview.srcObject = state.stream;
        previewEmpty?.classList.add('hidden');
        preview.play().catch(() => {});
        updateControls();
    };

    const switchVideoTrack = async (options = {}) => {
        if (!state.stream) return;

        const oldTrack = currentVideoTrack();
        const constraints = buildVideoConstraints(options);
        const candidateStream = await navigator.mediaDevices.getUserMedia({
            video: constraints,
            audio: false,
        });
        const newTrack = candidateStream.getVideoTracks()[0];

        if (!newTrack) throw new Error('Browser tidak mengembalikan track video.');

        if (oldTrack) newTrack.enabled = oldTrack.enabled;

        try {
            await attachVideoTrack(newTrack);
        } catch (error) {
            newTrack.stop();
            throw error;
        }

        const settings = newTrack.getSettings();
        state.facingMode = settings.facingMode || state.facingMode;

        if (settings.deviceId) {
            await refreshDevices();
            cameraSelect.value = settings.deviceId;
        }

        clearError();
        setStatus(state.peer ? 'Kamera diganti. Siaran tetap berjalan.' : 'Preview kamera siap.');
    };

    const switchAudioTrack = async (deviceId = microphoneSelect.value) => {
        if (!state.stream) return;

        const candidateStream = await navigator.mediaDevices.getUserMedia({
            video: false,
            audio: buildAudioConstraints(deviceId),
        });
        const newTrack = candidateStream.getAudioTracks()[0];

        if (!newTrack) throw new Error('Browser tidak mengembalikan track audio.');

        const oldTrack = currentAudioTrack();
        if (oldTrack) newTrack.enabled = oldTrack.enabled;

        try {
            if (state.audioSender) {
                await state.audioSender.replaceTrack(newTrack);
            } else if (state.peer) {
                state.audioSender = createPreferredSender(state.peer, newTrack, 'audio', 'audio/opus');
            }

            state.stream.getAudioTracks().forEach((track) => {
                state.stream.removeTrack(track);
                if (track !== newTrack) track.stop();
            });

            state.stream.addTrack(newTrack);
        } catch (error) {
            newTrack.stop();
            throw error;
        }

        if (newTrack.getSettings().deviceId) {
            await refreshDevices();
            microphoneSelect.value = newTrack.getSettings().deviceId;
        }

        clearError();
        setStatus('Mikrofon siap digunakan.');
        updateControls();
    };

    const requestAccess = async () => {
        if (!window.isSecureContext) {
            showError('Koneksi aman diperlukan', 'Buka halaman Live melalui HTTPS agar browser dapat mengakses kamera dan mikrofon.');
            setStatus('Browser tidak berada dalam secure context.', 'error');
            return;
        }

        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            showError('Akses kamera tidak tersedia', 'Browser atau perangkat ini tidak menyediakan API kamera. Coba browser modern yang mendukung WebRTC.');
            setStatus('Fitur kamera tidak didukung.', 'error');
            return;
        }

        accessButton.disabled = true;
        setStatus('Meminta izin dan menyiapkan kamera...');
        clearError();

        let nextVideoStream = null;
        let nextAudioStream = null;
        let audioWarning = null;

        try {
            nextVideoStream = await navigator.mediaDevices.getUserMedia({
                video: buildVideoConstraints(),
                audio: false,
            });

            const videoTrack = nextVideoStream.getVideoTracks()[0];
            if (!videoTrack) throw new Error('Tidak ada track kamera yang diterima.');

            try {
                nextAudioStream = await navigator.mediaDevices.getUserMedia({
                    video: false,
                    audio: buildAudioConstraints(),
                });
            } catch (audioError) {
                const explanation = explainMediaError(audioError, 'microphone');
                if (audioError.name !== 'NotFoundError') audioWarning = explanation;
            }

            const nextStream = new MediaStream([
                ...nextVideoStream.getVideoTracks(),
                ...(nextAudioStream ? nextAudioStream.getAudioTracks() : []),
            ]);

            if (state.stream) state.stream.getTracks().forEach((track) => track.stop());
            state.stream = nextStream;
            preview.srcObject = state.stream;
            previewEmpty?.classList.add('hidden');
            await preview.play().catch(() => {});

            const videoSettings = videoTrack.getSettings();
            if (videoSettings.deviceId) cameraSelect.value = videoSettings.deviceId;

            const audioTrack = currentAudioTrack();
            if (audioTrack && audioTrack.getSettings().deviceId) {
                microphoneSelect.value = audioTrack.getSettings().deviceId;
            }

            videoTrack.addEventListener('ended', () => {
                setStatus('Kamera terputus. Periksa sambungan perangkat.', 'warning');
                updateControls();
            }, { once: true });

            await refreshDevices();
            if (audioWarning) {
                showError(audioWarning.title, audioWarning.description + ' Preview kamera tetap dapat digunakan tanpa audio.');
                setStatus('Kamera siap, tetapi mikrofon belum aktif.', 'warning');
            } else {
                clearError();
                setStatus(audioTrack ? 'Kamera dan mikrofon siap. Periksa preview sebelum Live.' : 'Kamera siap. Siaran dapat dimulai tanpa audio.');
            }
        } catch (error) {
            if (nextVideoStream) nextVideoStream.getTracks().forEach((track) => track.stop());
            if (nextAudioStream) nextAudioStream.getTracks().forEach((track) => track.stop());

            const explanation = explainMediaError(error, 'camera');
            showError(explanation.title, explanation.description);
            setStatus('Kamera belum dapat diaktifkan.', 'error');
        } finally {
            updateControls();
        }
    };

    const waitForIceGathering = (peer, timeoutMs = 10000) => new Promise((resolve) => {
        if (peer.iceGatheringState === 'complete') {
            resolve();
            return;
        }

        let settled = false;
        const finish = () => {
            if (settled) return;
            settled = true;
            peer.removeEventListener('icegatheringstatechange', check);
            window.clearTimeout(timer);
            resolve();
        };
        const check = () => {
            if (peer.iceGatheringState === 'complete') finish();
        };
        const timer = window.setTimeout(finish, timeoutMs);

        peer.addEventListener('icegatheringstatechange', check);
        check();
    });

    const fetchPublishToken = async () => {
        const response = await fetch(root.dataset.tokenUrl, {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': root.dataset.csrfToken,
            },
            body: '{}',
        });

        if (!response.ok) {
            if (response.status === 401 || response.status === 403) {
                throw new Error('Akun ini tidak memiliki izin Live atau sesi login telah berakhir. Muat ulang halaman dan periksa hak akses.');
            }
            throw new Error('Server tidak dapat membuat token siaran (HTTP ' + response.status + ').');
        }

        const payload = await response.json();
        if (!payload.token) throw new Error('Server tidak mengembalikan token publikasi.');
        return payload.token;
    };

    const startPublishing = async () => {
        if (state.isStarting || state.peer) return;

        const videoTrack = currentVideoTrack();
        if (!videoTrack) {
            showError('Kamera belum aktif', 'Aktifkan kamera dan periksa preview sebelum memulai siaran.');
            return;
        }

        state.isStarting = true;
        updateControls();
        clearError();
        setStatus('Meminta token siaran dari server...');

        let peer = null;

        try {
            state.token = await fetchPublishToken();
            if (state.disposed) return;

            peer = new RTCPeerConnection({
                bundlePolicy: 'max-bundle',
                rtcpMuxPolicy: 'require',
            });
            state.peer = peer;
            state.videoSender = createPreferredSender(peer, videoTrack, 'video', 'video/h264');

            const audioTrack = currentAudioTrack();
            if (audioTrack) state.audioSender = createPreferredSender(peer, audioTrack, 'audio', 'audio/opus');

            peer.addEventListener('connectionstatechange', () => {
                if (peer.connectionState === 'connected') {
                    setStatus('Siaran Live. Video dan audio sedang dikirim.', 'live');
                } else if (peer.connectionState === 'connecting') {
                    setStatus('Menghubungkan WebRTC ke MediaMTX...');
                } else if (peer.connectionState === 'disconnected') {
                    setStatus('Koneksi terputus sementara. Periksa jaringan operator.', 'warning');
                } else if (peer.connectionState === 'failed') {
                    setStatus('Koneksi WebRTC gagal. Hentikan lalu mulai ulang siaran.', 'error');
                    showError('Koneksi ke server gagal', 'Periksa koneksi internet dan jalur UDP WebRTC. Jika masalah berlanjut, hentikan siaran lalu coba lagi.');
                }
            });

            const offer = await peer.createOffer();
            await peer.setLocalDescription(offer);
            setStatus('Mengumpulkan kandidat koneksi WebRTC...');
            await waitForIceGathering(peer);
            if (state.disposed) return;

            const response = await fetch(root.dataset.whipUrl, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Authorization': 'Bearer ' + state.token,
                    'Content-Type': 'application/sdp',
                    'Accept': 'application/sdp',
                },
                body: peer.localDescription.sdp,
            });

            if (!response.ok) {
                const message = response.status === 401
                    ? 'Token publish ditolak. Pastikan konfigurasi autentikasi Nginx sudah diterapkan.'
                    : 'MediaMTX menolak publikasi (HTTP ' + response.status + ').';
                throw new Error(message);
            }

            const location = response.headers.get('Location');
            if (!location) throw new Error('MediaMTX tidak mengembalikan alamat sesi WHIP.');

            const returnedLocation = new URL(location, window.location.origin);
            const resourceUrl = new URL(returnedLocation.pathname + returnedLocation.search, window.location.origin).toString();

            // The page may have been hidden while the WHIP POST was in flight.
            // Delete any late-created resource instead of allowing it to keep publishing.
            if (state.disposed) {
                fetch(resourceUrl, {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    keepalive: true,
                }).catch(() => {});
                return;
            }

            state.resourceUrl = resourceUrl;

            const answer = await response.text();
            if (!answer) throw new Error('MediaMTX mengembalikan jawaban SDP kosong.');

            await peer.setRemoteDescription({
                type: 'answer',
                sdp: answer,
            });
            if (state.disposed) return;
            state.token = null;

            if (peer.connectionState === 'connected') {
                setStatus('Siaran Live. Video dan audio sedang dikirim.', 'live');
            } else if (peer.connectionState === 'failed') {
                setStatus('Koneksi WebRTC gagal. Periksa jalur jaringan.', 'error');
            } else {
                setStatus('Sesi WHIP dibuat. Menunggu koneksi media...');
            }
            startStats();
        } catch (error) {
            if (state.disposed) return;
            if (state.resourceUrl) {
                fetch(state.resourceUrl, {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    keepalive: true,
                }).catch(() => {});
            }
            if (peer) peer.close();
            state.peer = null;
            state.videoSender = null;
            state.audioSender = null;
            state.resourceUrl = null;
            state.token = null;
            showError('Siaran tidak dapat dimulai', error.message || 'Periksa perangkat, izin, dan koneksi server.');
            setStatus('Gagal memulai siaran.', 'error');
        } finally {
            state.isStarting = false;
            updateControls();
        }
    };

    const stopPublishing = async (keepPreview = true) => {
        if (state.isStopping) return;

        state.isStopping = true;
        updateControls();
        setStatus('Menghentikan siaran...');

        const resourceUrl = state.resourceUrl;
        const peer = state.peer;

        state.resourceUrl = null;
        state.peer = null;
        state.videoSender = null;
        state.audioSender = null;

        if (state.statsTimer) {
            window.clearInterval(state.statsTimer);
            state.statsTimer = null;
        }

        if (resourceUrl) {
            try {
                await fetch(resourceUrl, {
                    method: 'DELETE',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    keepalive: true,
                });
            } catch (error) {
                // Closing the peer still stops local sending; MediaMTX expires
                // abandoned WHIP sessions if the DELETE cannot reach the server.
            }
        }

        if (peer) peer.close();
        state.token = null;
        state.previousVideo = null;
        state.previousAudio = null;

        if (!keepPreview && state.stream) {
            state.stream.getTracks().forEach((track) => track.stop());
            state.stream = null;
            preview.srcObject = null;
        }

        state.isStopping = false;
        setStatus(keepPreview ? 'Siaran dihentikan. Preview masih aktif.' : 'Siaran dan perangkat dihentikan.');
        updateControls();
    };

    const updateStat = (element, value) => {
        if (element) element.textContent = value;
    };

    const startStats = () => {
        if (state.statsTimer) window.clearInterval(state.statsTimer);
        state.previousVideo = null;
        state.previousAudio = null;
        state.statsTimer = window.setInterval(collectStats, 2500);
        collectStats();
    };

    const collectStats = async () => {
        const peer = state.peer;
        if (!peer || peer.connectionState === 'closed') return;

        try {
            const report = await peer.getStats();
            const entries = Array.from(report.values());
            const video = entries.find((item) => item.type === 'outbound-rtp' && item.kind === 'video' && !item.isRemote);
            const audio = entries.find((item) => item.type === 'outbound-rtp' && item.kind === 'audio' && !item.isRemote);
            const remoteVideo = entries.find((item) => item.type === 'remote-inbound-rtp' && item.kind === 'video');
            const pair = entries.find((item) => item.type === 'candidate-pair' && item.state === 'succeeded' && item.nominated);

            const sourceTrack = currentVideoTrack();
            const sourceSettings = sourceTrack ? sourceTrack.getSettings() : {};
            const sourceFps = Number(sourceSettings.frameRate || 0);
            const sourceText = sourceSettings.width && sourceSettings.height
                ? sourceSettings.width + ' × ' + sourceSettings.height + (sourceFps > 0 ? ' · ' + sourceFps.toFixed(1) + ' FPS' : '')
                : 'Belum tersedia';

            const encodedText = video && video.frameWidth && video.frameHeight
                ? video.frameWidth + ' × ' + video.frameHeight
                : 'Menunggu encoder';

            const currentTime = Date.now();
            let videoRate = NaN;
            let audioRate = NaN;

            if (video && state.previousVideo) {
                const elapsed = (currentTime - state.previousVideo.time) / 1000;
                if (elapsed > 0 && video.bytesSent >= state.previousVideo.bytes) {
                    videoRate = ((video.bytesSent - state.previousVideo.bytes) * 8) / elapsed;
                }
            }
            if (video) state.previousVideo = { bytes: video.bytesSent || 0, time: currentTime };

            if (audio && state.previousAudio) {
                const elapsed = (currentTime - state.previousAudio.time) / 1000;
                if (elapsed > 0 && audio.bytesSent >= state.previousAudio.bytes) {
                    audioRate = ((audio.bytesSent - state.previousAudio.bytes) * 8) / elapsed;
                }
            }
            if (audio) state.previousAudio = { bytes: audio.bytesSent || 0, time: currentTime };

            const fps = video && Number.isFinite(video.framesPerSecond)
                ? video.framesPerSecond
                : NaN;
            const rtt = remoteVideo?.roundTripTime || pair?.currentRoundTripTime || 0;
            const jitter = remoteVideo?.jitter || 0;
            const loss = remoteVideo?.packetsLost;
            const reason = video?.qualityLimitationReason || 'unknown';
            const codec = video?.codecId ? report.get(video.codecId)?.mimeType : '';

            updateStat(stats.source, sourceText);
            updateStat(stats.encoded, encodedText);
            updateStat(stats.fps, Number.isFinite(fps) && fps > 0 ? fps.toFixed(1) + ' FPS' : 'Belum tersedia');
            updateStat(stats.bitrate, formatRate(videoRate) + (Number.isFinite(audioRate) ? ' / audio ' + formatRate(audioRate) : ''));
            updateStat(stats.network, 'RTT ' + formatRtt(rtt) + ' · jitter ' + formatRtt(jitter) + (Number.isFinite(loss) ? ' · loss ' + loss : ''));
            updateStat(stats.limitation, reason === 'none' ? 'Normal' : reason);
            updateStat(stats.available, formatRate(pair?.availableOutgoingBitrate));
            updateStat(stats.encoder, video?.encoderImplementation || 'Browser default');
            updateStat(stats.packets, 'Loss ' + (Number.isFinite(loss) ? loss : '—') + ' · RTX ' + (video?.retransmittedPacketsSent ?? '—'));

            if (reason === 'bandwidth') {
                setStatus('Kualitas dibatasi bandwidth. Coba turunkan kualitas atau perbaiki uplink.', 'warning');
            } else if (reason === 'cpu') {
                setStatus('Encoder dibatasi kemampuan CPU perangkat.', 'warning');
            } else if (peer.connectionState === 'connected') {
                setStatus('Siaran Live. Video dan audio sedang dikirim.', 'live');
            }
        } catch (error) {
            // Stats may be temporarily unavailable while ICE is negotiating.
        }
    };

    const toggleTrack = (kind) => {
        const track = kind === 'video' ? currentVideoTrack() : currentAudioTrack();
        if (!track) return;

        track.enabled = !track.enabled;

        if (kind === 'video') {
            cameraToggle.textContent = track.enabled ? 'Matikan kamera' : 'Aktifkan kamera';
        } else {
            microphoneToggle.textContent = track.enabled ? 'Mute mikrofon' : 'Aktifkan mikrofon';
        }

        updateControls();
    };

    const flipCamera = async () => {
        const nextFacing = state.facingMode === 'environment' ? 'user' : 'environment';

        try {
            await switchVideoTrack({ facingMode: nextFacing });
            state.facingMode = nextFacing;
        } catch (error) {
            const explanation = explainMediaError(error, 'camera');
            showError('Tidak dapat mengganti kamera', explanation.description);
        }
    };

    const releaseAll = (reason = 'Halaman Operator ditinggalkan.') => {
        if (state.disposed) return;
        state.disposed = true;

        if (state.statsTimer) {
            window.clearInterval(state.statsTimer);
            state.statsTimer = null;
        }

        // Ask MediaMTX to delete the WHIP resource while the page is being hidden.
        // keepalive lets the browser finish this small request during navigation.
        const resourceUrl = state.resourceUrl;
        state.resourceUrl = null;
        if (resourceUrl) {
            fetch(resourceUrl, {
                method: 'DELETE',
                credentials: 'same-origin',
                cache: 'no-store',
                keepalive: true,
            }).catch(() => {});
        }

        // Closing the peer and local tracks is immediate even if DELETE cannot finish.
        const peer = state.peer;
        state.peer = null;
        state.videoSender = null;
        state.audioSender = null;
        state.token = null;
        if (peer) peer.close();

        if (state.stream) {
            state.stream.getTracks().forEach((track) => track.stop());
            state.stream = null;
        }

        preview?.pause();
        if (preview) preview.srcObject = null;
        previewEmpty?.classList.remove('hidden');

        setStatus('Siaran dihentikan otomatis.', 'warning');
        showError(
            'Siaran dihentikan otomatis',
            reason + ' Muat ulang halaman ini untuk memulai siaran baru.'
        );
        updateControls();
    };

    accessButton.addEventListener('click', requestAccess);
    startButton.addEventListener('click', startPublishing);
    stopButton.addEventListener('click', () => stopPublishing(true));
    cameraToggle.addEventListener('click', () => toggleTrack('video'));
    microphoneToggle.addEventListener('click', () => toggleTrack('audio'));
    flipButton.addEventListener('click', flipCamera);
    refreshButton.addEventListener('click', refreshDevices);

    cameraSelect.addEventListener('change', async () => {
        if (!state.stream) return;
        try {
            await switchVideoTrack({ deviceId: cameraSelect.value });
        } catch (error) {
            const explanation = explainMediaError(error, 'camera');
            showError('Kamera tidak dapat diganti', explanation.description);
            await refreshDevices();
        }
    });

    microphoneSelect.addEventListener('change', async () => {
        if (!state.stream) return;
        try {
            await switchAudioTrack(microphoneSelect.value);
        } catch (error) {
            const explanation = explainMediaError(error, 'microphone');
            showError('Mikrofon tidak dapat diganti', explanation.description);
            await refreshDevices();
        }
    });

    const applyQualityChange = async () => {
        if (!state.stream) return;
        try {
            await switchVideoTrack({ deviceId: cameraSelect.value });
        } catch (error) {
            const explanation = explainMediaError(error, 'camera');
            showError('Kualitas tersebut tidak tersedia', explanation.description);
        }
    };

    qualitySelect.addEventListener('change', applyQualityChange);
    fpsSelect.addEventListener('change', applyQualityChange);

    if (navigator.mediaDevices) {
        navigator.mediaDevices.addEventListener?.('devicechange', refreshDevices);
        refreshDevices();
    }

    if (!window.isSecureContext) {
        setStatus('Gunakan HTTPS untuk mengakses kamera.', 'warning');
    } else if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        setStatus('Browser ini tidak mendukung akses kamera.', 'error');
        showError('Browser tidak mendukung kamera', 'Gunakan browser modern dengan dukungan getUserMedia dan WebRTC.');
    } else if (typeof RTCPeerConnection === 'undefined') {
        setStatus('Browser tidak mendukung WebRTC.', 'error');
        showError('WebRTC tidak tersedia', 'Gunakan browser modern yang mendukung WebRTC untuk melakukan siaran.');
    }

    updateControls();

    // Tab/app switching must not stop a live broadcast. The operator keeps control
    // through the explicit Stop button while this page remains open.
    // If the operator tries to refresh, close, or navigate away while publishing,
    // let the browser ask for confirmation first.
    const confirmLeaveWhilePublishing = (event) => {
        if (!state.peer && !state.resourceUrl && !state.isStarting) return;

        event.preventDefault();
        // Modern browsers show their own generic confirmation dialog.
        event.returnValue = '';
        return '';
    };

    window.addEventListener('beforeunload', confirmLeaveWhilePublishing);

    // If the operator confirms leaving (or the browser closes unexpectedly),
    // release the WHIP resource and local camera/microphone tracks.
    window.addEventListener('pagehide', () => {
        releaseAll('Halaman Operator ditutup, di-refresh, atau ditinggalkan.');
    }, { once: true });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeLivePublisher, { once: true });
} else {
    initializeLivePublisher();
}
