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

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPublicGalleryLightbox);
} else {
    initPublicGalleryLightbox();
}
