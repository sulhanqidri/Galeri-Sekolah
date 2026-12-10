const initPublicGalleryLightbox = () => {
    const modal = document.querySelector('#public-gallery-lightbox');

    if (!modal || modal.dataset.initialized === 'true') {
        return;
    }

    const triggers = Array.from(document.querySelectorAll('[data-gallery-open]'));
    const image = modal.querySelector('[data-gallery-image]');
    const caption = modal.querySelector('[data-gallery-caption]');
    const counter = modal.querySelector('[data-gallery-counter]');
    const closeButton = modal.querySelector('[data-gallery-close]');
    const previousButton = modal.querySelector('[data-gallery-prev]');
    const nextButton = modal.querySelector('[data-gallery-next]');

    if (!triggers.length || !image || !caption || !counter) {
        return;
    }

    modal.dataset.initialized = 'true';

    let activeIndex = 0;
    let previouslyFocusedElement = null;

    const preloadImage = (index) => {
        if (triggers.length < 2) {
            return;
        }

        const nextIndex = (index + 1) % triggers.length;
        const previousIndex = (index - 1 + triggers.length) % triggers.length;

        [nextIndex, previousIndex].forEach((itemIndex) => {
            const preload = new Image();
            preload.src = triggers[itemIndex].dataset.gallerySrc;
        });
    };

    const showImage = (index) => {
        activeIndex = (index + triggers.length) % triggers.length;

        const trigger = triggers[activeIndex];
        image.src = trigger.dataset.gallerySrc;
        image.alt = trigger.dataset.galleryAlt || 'Dokumentasi foto';
        caption.textContent = trigger.dataset.galleryCaption || trigger.dataset.galleryAlt || 'Dokumentasi foto';
        counter.textContent = (activeIndex + 1) + ' / ' + triggers.length;

        const hasMultipleImages = triggers.length > 1;
        previousButton.hidden = !hasMultipleImages;
        nextButton.hidden = !hasMultipleImages;

        preloadImage(activeIndex);
    };

    const open = (trigger) => {
        previouslyFocusedElement = trigger;
        showImage(triggers.indexOf(trigger));

        modal.hidden = false;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');

        closeButton?.focus();
    };

    const close = () => {
        if (modal.hidden) {
            return;
        }

        modal.hidden = true;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');

        image.src = '';
        previouslyFocusedElement?.focus();
    };

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', () => open(trigger));
    });

    closeButton?.addEventListener('click', close);
    modal.querySelector('[data-gallery-backdrop]')?.addEventListener('click', close);
    previousButton?.addEventListener('click', () => showImage(activeIndex - 1));
    nextButton?.addEventListener('click', () => showImage(activeIndex + 1));

    document.addEventListener('keydown', (event) => {
        if (modal.hidden) {
            return;
        }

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

const initMediaUploadForm = () => {
    const form = document.querySelector('[data-media-upload-form]');

    if (!form || form.dataset.initialized === 'true') {
        return;
    }

    const input = form.querySelector('[data-media-upload-input]');
    const cameraInput = form.querySelector('[data-media-camera-input]');
    const cameraTrigger = form.querySelector('[data-media-camera-trigger]');
    const summary = form.querySelector('[data-upload-summary]');
    const submitButton = form.querySelector('[data-upload-submit]');

    if (!input || !summary || !submitButton) {
        return;
    }

    form.dataset.initialized = 'true';

    const maxFiles = Number(form.dataset.maxFiles || 10);
    const maxBytes = Number(form.dataset.maxTotalBytes || 104857600);
    let selectedFiles = [];

    const formatBytes = (bytes) => {
        if (bytes < 1024 * 1024) {
            return Math.ceil(bytes / 1024) + ' KiB';
        }

        return (bytes / (1024 * 1024)).toFixed(1) + ' MiB';
    };

    const updateSummary = () => {
        const files = Array.from(input.files || []);
        const totalBytes = files.reduce((total, file) => total + file.size, 0);
        const exceedsCount = files.length > maxFiles;
        const exceedsSize = totalBytes > maxBytes;

        if (files.length === 0) {
            summary.textContent = 'Belum ada file dipilih.';
        } else {
            summary.textContent = files.length + ' file dipilih · ' + formatBytes(totalBytes);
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

    const setUploadFiles = (files) => {
        const transfer = new DataTransfer();

        files.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
        selectedFiles = files;
        updateSummary();
    };

    const showUploadWarning = (message) => {
        summary.textContent += ' · ' + message;
        summary.classList.remove('text-slate-500');
        summary.classList.add('text-rose-700');
    };

    const appendSelectedFiles = (incomingFiles, source) => {
        if (incomingFiles.length === 0) {
            return;
        }

        const combinedFiles = [
            ...new Map(
                [...selectedFiles, ...incomingFiles].map((file) => [
                    [file.name, file.size, file.lastModified, file.type].join(':'),
                    file,
                ])
            ).values(),
        ];
        const combinedBytes = combinedFiles.reduce((total, file) => total + file.size, 0);

        if (combinedFiles.length > maxFiles || combinedBytes > maxBytes) {
            try {
                setUploadFiles(selectedFiles);
            } catch (error) {
                console.error('Unable to restore the previous upload selection.', error);
            }

            showUploadWarning(combinedFiles.length > maxFiles
                ? 'Maksimal ' + maxFiles + ' file. File baru tidak ditambahkan.'
                : 'Total ukuran maksimal ' + formatBytes(maxBytes) + '. File baru tidak ditambahkan.');
            return;
        }

        try {
            setUploadFiles(combinedFiles);
        } catch (error) {
            console.error('Unable to update the upload file selection.', error);

            if (source === 'camera') {
                showUploadWarning('Browser tidak dapat menambahkan hasil kamera. Gunakan pilihan file sebagai alternatif.');
            } else {
                selectedFiles = incomingFiles;
                updateSummary();
                showUploadWarning('Browser tidak dapat menggabungkan pilihan file sebelumnya.');
            }
        }
    };

    const appendCapturedPhotos = () => {
        if (!cameraInput) {
            return;
        }

        const capturedFiles = Array.from(cameraInput.files || []);

        if (capturedFiles.length === 0) {
            return;
        }

        const supportedImageTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const unsupportedFiles = capturedFiles.filter((file) => !supportedImageTypes.includes(file.type));

        if (unsupportedFiles.length > 0) {
            updateSummary();
            showUploadWarning('Foto kamera harus berformat JPG, PNG, atau WebP.');
            cameraInput.value = '';
            return;
        }

        appendSelectedFiles(capturedFiles, 'camera');
        cameraInput.value = '';
    };

    input.addEventListener('change', () => {
        appendSelectedFiles(Array.from(input.files || []), 'picker');
    });

    if (cameraTrigger && cameraInput) {
        cameraTrigger.addEventListener('click', () => cameraInput.click());
        cameraInput.addEventListener('change', appendCapturedPhotos);
    }

    form.addEventListener('submit', (event) => {
        updateSummary();

        if (submitButton.disabled) {
            event.preventDefault();
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'Mengunggah...';
    });

    updateSummary();
};

const initializePublicPages = () => {
    initPublicGalleryLightbox();
    initMediaUploadForm();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePublicPages);
} else {
    initializePublicPages();
}
