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

    if (!form || form.dataset.initialized === 'true') {
        return;
    }

    const input = form.querySelector('[data-media-upload-input]');
    const summary = form.querySelector('[data-upload-summary]');
    const submitButton = form.querySelector('[data-upload-submit]');

    if (!input || !summary || !submitButton) {
        return;
    }

    form.dataset.initialized = 'true';

    const maxFiles = Number(form.dataset.maxFiles || 10);
    const maxBytes = Number(form.dataset.maxTotalBytes || 104857600);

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

    input.addEventListener('change', updateSummary);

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
    initResponsiveHeaderMenus();
    initPublicGalleryLightbox();
    initMediaUploadForm();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePublicPages);
} else {
    initializePublicPages();
}
