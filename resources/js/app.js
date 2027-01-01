import './live-publisher.js';

const initPublicGalleryLightbox = () => {
    const modal = document.querySelector('#public-gallery-lightbox');
    if (!modal || modal.dataset.initialized === 'true') return;

    const triggers = Array.from(document.querySelectorAll('[data-gallery-open]'));
    const image = modal.querySelector('[data-gallery-image]');
    const imageError = modal.querySelector('[data-gallery-image-error]');
    const caption = modal.querySelector('[data-gallery-caption]');
    const counter = modal.querySelector('[data-gallery-counter]');
    const closeButton = modal.querySelector('[data-gallery-close]');
    const previousButton = modal.querySelector('[data-gallery-prev]');
    const nextButton = modal.querySelector('[data-gallery-next]');

    if (!triggers.length || !image || !caption || !counter) return;

    // main has an entrance transform, which would trap position:fixed inside its box.
    // Move the lightbox to body so it covers the actual viewport and sits above the sticky navbar.
    if (modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }

    modal.dataset.initialized = 'true';

    let activeIndex = 0;
    let previouslyFocusedElement = null;
    let isOpen = false;

    const preloadImage = (index) => {
        if (triggers.length < 2) return;
        [(index + 1) % triggers.length, (index - 1 + triggers.length) % triggers.length]
            .forEach((itemIndex) => {
                const source = triggers[itemIndex].dataset.gallerySrc;
                if (!source) return;
                const preload = new Image();
                preload.src = source;
            });
    };

    const showImage = (index) => {
        if (!triggers.length) return;
        activeIndex = (index + triggers.length) % triggers.length;
        const trigger = triggers[activeIndex];
        const source = trigger.dataset.gallerySrc;

        caption.textContent = trigger.dataset.galleryCaption
            || trigger.dataset.galleryAlt || 'Dokumentasi foto';
        counter.textContent = (activeIndex + 1) + ' / ' + triggers.length;

        image.classList.add('opacity-0');
        image.classList.remove('hidden');
        imageError?.classList.add('hidden');
        image.onload = () => image.classList.remove('opacity-0');
        image.onerror = () => {
            image.classList.add('hidden');
            imageError?.classList.remove('hidden');
            caption.textContent = 'Foto tidak dapat dimuat. Silakan coba foto berikutnya.';
        };
        image.alt = trigger.dataset.galleryAlt || 'Dokumentasi foto';
        image.src = source || '';

        const multiple = triggers.length > 1;
        if (previousButton) previousButton.hidden = !multiple;
        if (nextButton) nextButton.hidden = !multiple;
        preloadImage(activeIndex);
    };

    const open = (trigger) => {
        const index = triggers.indexOf(trigger);
        if (index < 0) return;
        previouslyFocusedElement = trigger;
        isOpen = true;
        modal.removeAttribute('hidden');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        showImage(index);
        closeButton?.focus();
    };

    const close = () => {
        if (!isOpen) return;
        isOpen = false;
        modal.classList.remove('flex');
        modal.classList.add('hidden');
        modal.setAttribute('hidden', '');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        image.onload = null;
        image.onerror = null;
        image.removeAttribute('src');
        image.classList.remove('opacity-0', 'hidden');
        imageError?.classList.add('hidden');
        previouslyFocusedElement?.focus();
    };

    triggers.forEach((trigger) => trigger.addEventListener('click', () => open(trigger)));
    closeButton?.addEventListener('click', close);
    modal.querySelector('[data-gallery-backdrop]')?.addEventListener('click', close);
    previousButton?.addEventListener('click', () => showImage(activeIndex - 1));
    nextButton?.addEventListener('click', () => showImage(activeIndex + 1));

    document.addEventListener('keydown', (event) => {
        if (!isOpen) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (event.key === 'ArrowLeft' && triggers.length > 1) {
            event.preventDefault();
            showImage(activeIndex - 1);
        } else if (event.key === 'ArrowRight' && triggers.length > 1) {
            event.preventDefault();
            showImage(activeIndex + 1);
        }
    });
};

const initResponsiveHeaderMenus = () => {
    const menus = Array.from(document.querySelectorAll('details[data-header-menu]'));

    if (!menus.length) return;

    const closeTimers = new WeakMap();
    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    const syncExpanded = (menu) => {
        const summary = menu.querySelector(':scope > summary');
        if (!summary) return;

        summary.setAttribute('aria-expanded', String(menu.open));
        summary.setAttribute(
            'aria-label',
            (menu.open ? 'Tutup ' : 'Buka ')
                + (menu.dataset.headerMenu === 'navigation' ? 'menu navigasi' : 'menu akun')
        );
    };

    const cancelClose = (menu) => {
        const timer = closeTimers.get(menu);

        if (timer) window.clearTimeout(timer);
        closeTimers.delete(menu);
    };

    const closeImmediately = (menu) => {
        cancelClose(menu);
        menu.classList.remove('is-closing');

        if (menu.open) menu.open = false;
        syncExpanded(menu);
    };

    const closeWithMotion = (menu) => {
        if (!menu.open) return;

        if (reducedMotion) {
            closeImmediately(menu);
            return;
        }

        if (menu.classList.contains('is-closing')) return;

        menu.classList.add('is-closing');

        const timer = window.setTimeout(() => {
            menu.open = false;
            menu.classList.remove('is-closing');
            closeTimers.delete(menu);
            syncExpanded(menu);
        }, 170);

        closeTimers.set(menu, timer);
    };

    menus.forEach((menu) => {
        if (menu.dataset.initialized === 'true') return;

        const summary = menu.querySelector(':scope > summary');
        if (!summary) return;

        menu.dataset.initialized = 'true';

        // Control the disclosure state so the closing animation can finish.
        summary.addEventListener('click', (event) => {
            event.preventDefault();

            if (menu.classList.contains('is-closing')) {
                cancelClose(menu);
                menu.classList.remove('is-closing');
                menu.open = false;
                void menu.offsetHeight;
                menu.open = true;
                syncExpanded(menu);
                return;
            }

            if (menu.open) {
                closeWithMotion(menu);
                return;
            }

            // Only one of the navigation and account panels may be open.
            menus.forEach((otherMenu) => {
                if (otherMenu !== menu && otherMenu.open) {
                    closeImmediately(otherMenu);
                }
            });

            menu.classList.remove('is-closing');
            menu.open = true;
            syncExpanded(menu);
        });

        menu.addEventListener('toggle', () => syncExpanded(menu));
        syncExpanded(menu);
    });

    // Close panels after an outside tap, using the same exit motion.
    document.addEventListener('click', (event) => {
        menus.forEach((menu) => {
            if (!menu.open || menu.contains(event.target)) return;
            closeWithMotion(menu);
        });
    });

    // Escape closes the active panel and returns focus to its trigger.
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        const activeMenu = menus.find((menu) => menu.open && !menu.classList.contains('is-closing'));
        if (!activeMenu) return;

        event.preventDefault();
        closeWithMotion(activeMenu);
        activeMenu.querySelector(':scope > summary')?.focus();
    });
};

const initMediaUploadForm = () => {
    const form = document.querySelector('[data-media-upload-form]');

    if (!form || form.dataset.initialized === 'true') return;

    const input = form.querySelector('[data-media-upload-input]');
    const summary = form.querySelector('[data-upload-summary]');
    const submitButton = form.querySelector('[data-upload-submit]');
    const progressList = form.querySelector('[data-upload-progress-list]');
    const uploadBaseUrl = form.dataset.uploadSessionsUrl;
    const csrfToken = form.querySelector('input[name="_token"]')?.value;

    if (!input || !summary || !submitButton || !progressList || !uploadBaseUrl || !csrfToken) {
        return;
    }

    form.dataset.initialized = 'true';

    const maxFiles = Number(form.dataset.maxFiles || 10);
    const maxBytes = Number(form.dataset.maxTotalBytes || 104857600);
    const fallbackChunkSize = Number(form.dataset.chunkSizeBytes || 4194304);
    const storagePrefix = 'galeri-media-upload:' + uploadBaseUrl + ':';

    const formatBytes = (bytes) => {
        if (bytes < 1024 * 1024) return Math.ceil(bytes / 1024) + ' KiB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MiB';
    };

    const createUuid = () => {
        if (window.crypto?.randomUUID) return window.crypto.randomUUID();

        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (character) => {
            const random = Math.random() * 16 | 0;
            const value = character === 'x' ? random : (random & 0x3 | 0x8);
            return value.toString(16);
        });
    };

    const getMimeType = (file) => {
        if (file.type) return file.type;

        const extension = file.name.split('.').pop()?.toLowerCase();
        const types = {
            jpg: 'image/jpeg',
            jpeg: 'image/jpeg',
            png: 'image/png',
            webp: 'image/webp',
            mp4: 'video/mp4',
            mov: 'video/quicktime',
            webm: 'video/webm',
        };

        return types[extension] || '';
    };

    const fingerprint = async (file) => {
        const metadata = [
            file.name,
            file.size,
            file.lastModified,
            getMimeType(file),
        ].join('\u0000');

        if (window.crypto?.subtle && window.TextEncoder) {
            // Sample several positions so reselecting a different file with the
            // same name and size does not accidentally resume another upload.
            const sampleSize = 8192;
            const offsets = [
                0,
                Math.floor(file.size * 0.25),
                Math.floor(file.size * 0.5),
                Math.floor(file.size * 0.75),
                Math.max(0, file.size - sampleSize),
            ];
            const samples = await Promise.all(offsets.map((offset) => {
                return file.slice(offset, Math.min(file.size, offset + sampleSize)).arrayBuffer();
            }));
            const metadataBytes = new TextEncoder().encode(metadata);
            const totalBytes = metadataBytes.byteLength
                + samples.reduce((total, sample) => total + sample.byteLength, 0);
            const combined = new Uint8Array(totalBytes);
            let cursor = 0;

            combined.set(metadataBytes, cursor);
            cursor += metadataBytes.byteLength;

            samples.forEach((sample) => {
                const bytes = new Uint8Array(sample);
                combined.set(bytes, cursor);
                cursor += bytes.byteLength;
            });

            const digest = await window.crypto.subtle.digest('SHA-256', combined);

            return Array.from(new Uint8Array(digest))
                .map((value) => value.toString(16).padStart(2, '0'))
                .join('');
        }

        return encodeURIComponent(metadata);
    };

    const readSavedState = (key) => {
        try {
            const value = window.localStorage.getItem(storagePrefix + key);
            return value ? JSON.parse(value) : null;
        } catch {
            return null;
        }
    };

    const saveState = (key, state) => {
        try {
            window.localStorage.setItem(storagePrefix + key, JSON.stringify(state));
        } catch {
            // Upload remains usable without persistent browser storage.
        }
    };

    const clearSavedState = (key) => {
        try {
            window.localStorage.removeItem(storagePrefix + key);
        } catch {
            // Ignore storage restrictions.
        }
    };

    const parseResponse = async (response) => {
        const text = await response.text();
        let payload = {};

        try {
            payload = text ? JSON.parse(text) : {};
        } catch {
            payload = { message: text };
        }

        if (!response.ok) {
            const validationMessages = payload.errors
                ? Object.values(payload.errors).flat().join(' ')
                : '';
            const error = new Error(
                validationMessages || payload.message || ('Permintaan gagal (' + response.status + ').')
            );

            error.status = response.status;
            error.retryable = response.status === 429 || response.status >= 500;
            throw error;
        }

        return payload;
    };

    const postJson = async (url, body) => {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });

        return parseResponse(response);
    };

    const getJson = async (url) => {
        const response = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            cache: 'no-store',
        });

        return parseResponse(response);
    };

    const createProgressRow = (filename) => {
        const card = document.createElement('div');
        card.className = 'rounded-xl border border-slate-200 bg-white p-3';

        const heading = document.createElement('div');
        heading.className = 'flex items-center justify-between gap-3';

        const name = document.createElement('p');
        name.className = 'min-w-0 break-all text-xs font-semibold text-slate-800';
        name.textContent = filename;

        const percentage = document.createElement('span');
        percentage.className = 'shrink-0 text-xs font-bold tabular-nums text-slate-600';
        percentage.textContent = '0%';

        heading.append(name, percentage);

        const track = document.createElement('div');
        track.className = 'mt-2 h-2 overflow-hidden rounded-full bg-slate-100';

        const bar = document.createElement('div');
        bar.className = 'h-full w-0 rounded-full bg-blue-600 transition-[width] duration-150';
        track.appendChild(bar);

        const message = document.createElement('p');
        message.className = 'mt-2 text-xs text-slate-500';
        message.textContent = 'Menunggu upload...';

        card.append(heading, track, message);
        progressList.appendChild(card);

        return {
            set(percent, text, state = 'uploading') {
                const safePercent = Math.max(0, Math.min(100, Math.round(percent)));
                percentage.textContent = safePercent + '%';
                bar.style.width = safePercent + '%';
                bar.className = 'h-full rounded-full transition-[width] duration-150 '
                    + (state === 'error' ? 'bg-rose-600' : state === 'done' ? 'bg-emerald-600' : 'bg-blue-600');
                message.textContent = text;
                message.className = 'mt-2 text-xs '
                    + (state === 'error' ? 'text-rose-700' : state === 'done' ? 'text-emerald-700' : 'text-slate-500');
            },
        };
    };

    const uploadChunk = (url, blob, onProgress) => new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();

        xhr.open('PUT', url, true);
        xhr.timeout = 120000;
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('Content-Type', 'application/octet-stream');
        xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.upload.addEventListener('progress', (event) => {
            if (event.lengthComputable) onProgress(event.loaded);
        });

        xhr.addEventListener('load', () => {
            let payload = {};

            try {
                payload = xhr.responseText ? JSON.parse(xhr.responseText) : {};
            } catch {
                payload = { message: xhr.responseText };
            }

            if (xhr.status >= 200 && xhr.status < 300) {
                resolve(payload);
                return;
            }

            const validationMessages = payload.errors
                ? Object.values(payload.errors).flat().join(' ')
                : '';
            const error = new Error(
                validationMessages || payload.message || ('Upload potongan gagal (' + xhr.status + ').')
            );

            error.status = xhr.status;
            error.retryable = xhr.status === 0 || xhr.status === 429 || xhr.status >= 500;
            reject(error);
        });

        xhr.addEventListener('error', () => {
            const error = new Error('Koneksi terputus ketika mengirim potongan file.');
            error.retryable = true;
            reject(error);
        });

        xhr.addEventListener('timeout', () => {
            const error = new Error('Upload potongan melewati batas waktu.');
            error.retryable = true;
            reject(error);
        });

        xhr.send(blob);
    });

    const delay = (milliseconds) => new Promise((resolve) => {
        window.setTimeout(resolve, milliseconds);
    });

    const uploadFile = async (file, row) => {
        const key = await fingerprint(file);
        let saved = readSavedState(key) || { idempotencyKey: createUuid() };
        saveState(key, saved);

        const createSession = () => postJson(uploadBaseUrl, {
            filename: file.name,
            mime_type: getMimeType(file),
            size_bytes: file.size,
            idempotency_key: saved.idempotencyKey,
        });

        let session;

        try {
            session = await createSession();
        } catch (error) {
            row.set(0, error.message, 'error');
            throw error;
        }

        if (session.status === 'failed' || session.status === 'expired') {
            saved = { idempotencyKey: createUuid() };
            saveState(key, saved);
            session = await createSession();
        }

        if (session.status === 'finalizing') {
            const statusUrl = uploadBaseUrl + '/' + encodeURIComponent(session.upload_id);
            let latest = session;

            for (let attempt = 0; attempt < 30; attempt++) {
                row.set(100, 'Server sedang menyelesaikan file. Memeriksa status...');
                await delay(2000);
                latest = await getJson(statusUrl);

                if (latest.status !== 'finalizing') break;
            }

            session = latest;
        }

        if (session.status === 'completed') {
            row.set(100, 'Upload sebelumnya sudah selesai. Media sedang diproses di background.', 'done');
            clearSavedState(key);
            return;
        }

        if (session.status === 'failed' || session.status === 'expired') {
            saved = { idempotencyKey: createUuid() };
            saveState(key, saved);
            session = await createSession();
        }

        if (session.status !== 'uploading') {
            throw new Error('Status upload belum dapat dilanjutkan. Pilih kembali file yang sama beberapa saat lagi.');
        }

        saved.uploadId = session.upload_id;
        saveState(key, saved);

        const chunkSize = Number(session.chunk_size_bytes || fallbackChunkSize);
        const totalChunks = Number(session.total_chunks);
        const received = new Set((session.received_chunks || []).map(Number));
        const chunkUrl = (index) => uploadBaseUrl + '/'
            + encodeURIComponent(session.upload_id) + '/chunks/' + index;

        const receivedBytes = () => Array.from(received).reduce((total, index) => {
            return total + Math.min(chunkSize, file.size - (index * chunkSize));
        }, 0);
        const activeProgress = new Map();

        const showUploadProgress = (message) => {
            const activeBytes = Array.from(activeProgress.values())
                .reduce((total, value) => total + value, 0);
            const transferred = Math.min(file.size, receivedBytes() + activeBytes);

            row.set((transferred / file.size) * 100,
                message + ' · ' + formatBytes(transferred) + ' dari ' + formatBytes(file.size));
        };

        for (const index of received) {
            showUploadProgress('Melanjutkan upload');
        }

        const missingIndexes = Array.from(
            { length: totalChunks },
            (_value, index) => index
        ).filter((index) => !received.has(index));

        // Two in-flight chunks provide modest parallelism without opening a
        // large number of PHP requests or buffering the whole file in memory.
        for (let offset = 0; offset < missingIndexes.length; offset += 2) {
            const batch = missingIndexes.slice(offset, offset + 2);

            const results = await Promise.allSettled(batch.map(async (index) => {
                const start = index * chunkSize;
                const end = Math.min(file.size, start + chunkSize);
                const blob = file.slice(start, end);
                let completed = false;
                let lastError = null;

                for (let attempt = 0; attempt < 3 && !completed; attempt++) {
                    try {
                        await uploadChunk(chunkUrl(index), blob, (loaded) => {
                            activeProgress.set(index, Math.min(loaded, blob.size));
                            showUploadProgress('Mengunggah potongan ' + (index + 1) + '/' + totalChunks);
                        });

                        received.add(index);
                        activeProgress.delete(index);
                        completed = true;
                        showUploadProgress('Potongan ' + (index + 1) + '/' + totalChunks + ' tersimpan');
                    } catch (error) {
                        lastError = error;

                        if (!error.retryable || attempt === 2) break;

                        activeProgress.delete(index);
                        showUploadProgress('Koneksi terganggu. Mencoba ulang potongan ' + (index + 1));
                        await delay(600 * (attempt + 1));
                    }
                }

                if (!completed) {
                    activeProgress.delete(index);
                    throw lastError || new Error('Potongan upload gagal dikirim.');
                }
            }));

            const failed = results.find((result) => result.status === 'rejected');
            if (failed) throw failed.reason;
        }

        row.set(100, 'Menggabungkan file dan memulai pemrosesan...', 'uploading');

        await postJson(
            uploadBaseUrl + '/' + encodeURIComponent(session.upload_id) + '/complete',
            {}
        );

        clearSavedState(key);
        row.set(100, 'Upload selesai. Optimasi media berjalan di background.', 'done');
    };

    const updateSummary = () => {
        const files = Array.from(input.files || []);
        const totalBytes = files.reduce((total, file) => total + file.size, 0);
        const exceedsCount = files.length > maxFiles;
        const exceedsSize = totalBytes > maxBytes;

        if (files.length === 0) {
            summary.textContent = 'Belum ada file dipilih.';
        } else {
            summary.textContent = files.length + ' file dipilih · ' + formatBytes(totalBytes)
                + ' · Upload dapat dilanjutkan setelah koneksi terputus.';
        }

        if (exceedsCount || exceedsSize) {
            summary.textContent += exceedsCount
                ? ' · Maksimal ' + maxFiles + ' file.'
                : ' · Total ukuran melebihi ' + formatBytes(maxBytes) + '.';

            summary.classList.remove('text-slate-500');
            summary.classList.add('text-rose-700');
        } else {
            summary.classList.remove('text-rose-700');
            summary.classList.add('text-slate-500');
        }

        submitButton.disabled = files.length === 0 || exceedsCount || exceedsSize;
    };

    input.addEventListener('change', updateSummary);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const files = Array.from(input.files || []);
        const totalBytes = files.reduce((total, file) => total + file.size, 0);

        if (
            files.length === 0
            || files.length > maxFiles
            || totalBytes > maxBytes
            || submitButton.disabled
        ) {
            updateSummary();
            return;
        }

        submitButton.disabled = true;
        input.disabled = true;
        submitButton.textContent = 'Mengunggah...';
        progressList.replaceChildren();
        progressList.classList.remove('hidden');

        let successCount = 0;
        let failureCount = 0;

        for (const file of files) {
            const row = createProgressRow(file.name);

            try {
                await uploadFile(file, row);
                successCount++;
            } catch (error) {
                failureCount++;
                row.set(0, error.message + ' Pilih kembali file yang sama untuk melanjutkan upload.', 'error');
            }
        }

        input.disabled = false;
        input.value = '';
        submitButton.textContent = 'Unggah media';
        submitButton.disabled = true;
        summary.textContent = successCount + ' file berhasil dikirim'
            + (failureCount ? ' · ' + failureCount + ' file perlu dicoba kembali.' : '.')
            + ' Pemrosesan media berjalan terpisah di background.';
    });

    updateSummary();
};

const initializePublicPages = () => {
    initResponsiveHeaderMenus();
    initPublicGalleryLightbox();
    initMediaUploadForm();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePublicPages);
} else {
    initializePublicPages();
}
