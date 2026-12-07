for (const carousel of document.querySelectorAll('[data-gpa-carousel]')) {
    const photos = [...carousel.querySelectorAll('.gpa-carousel-photos img')];
    const captions = [...carousel.querySelectorAll('[data-gpa-caption]')];
    const controls = carousel.querySelector('.gpa-carousel-controls');
    const liveRegion = carousel.querySelector('.gpa-carousel-copy');
    const playback = carousel.querySelector('[data-gpa-playback]');
    const buttons = [...carousel.querySelectorAll('[data-gpa-slide]')];
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const header = document.querySelector('.gpa-top-nav');
    if (header) {
        const updateHeaderHeight = () => carousel.style.setProperty('--gpa-header-height', `${header.getBoundingClientRect().height}px`);
        updateHeaderHeight();
        if (typeof window.ResizeObserver === 'function') {
            new window.ResizeObserver(updateHeaderHeight).observe(header);
        }
    }
    let selected = 0;
    let timer;

    function showSlide(index) {
        selected = index;
        photos.forEach((photo, position) => photo.setAttribute('aria-hidden', String(index !== position)));
        captions.forEach((caption, position) => caption.setAttribute('aria-hidden', String(index !== position)));
        buttons.forEach((button, position) => button.setAttribute('aria-pressed', String(index === position)));
    }

    function setPlaying(playing) {
        window.clearInterval(timer);
        timer = playing ? window.setInterval(() => showSlide((selected + 1) % photos.length), 6000) : undefined;
        playback.setAttribute('aria-label', playing ? 'Pause slideshow' : 'Play slideshow');
        playback.firstElementChild.textContent = playing ? 'Ⅱ' : '▶';
        liveRegion.setAttribute('aria-live', playing ? 'off' : 'polite');
    }

    playback.addEventListener('click', () => setPlaying(timer === undefined));
    buttons.forEach((button, index) => button.addEventListener('click', () => {
        setPlaying(false);
        showSlide(index);
    }));
    motion.addEventListener('change', () => {
        if (motion.matches) {
            setPlaying(false);
        }
    });

    controls.hidden = false;
    setPlaying(!motion.matches);
}

const accountType = document.querySelector('[data-gpa-account-type]');
const organization = document.querySelector('[data-gpa-organization]');
if (accountType && organization) {
    const organizationName = organization.querySelector('input');
    const updateOrganization = () => {
        const isOrganization = accountType.value === '1';
        organization.hidden = !isOrganization;
        organizationName.disabled = !isOrganization;
        organizationName.required = isOrganization;
    };
    accountType.addEventListener('change', updateOrganization);
    updateOrganization();
}
