for (const carousel of document.querySelectorAll('[data-gpa-carousel]')) {
    const photos = [...carousel.querySelectorAll('.gpa-carousel-photos img')];
    const controls = carousel.querySelector('.gpa-carousel-controls');
    const liveRegion = carousel.querySelector('.gpa-carousel-photos');
    const playback = carousel.querySelector('[data-gpa-playback]');
    const buttons = [...carousel.querySelectorAll('[data-gpa-slide]')];
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let selected = 0;
    let timer;

    function showSlide(index) {
        selected = index;
        photos.forEach((photo, position) => photo.setAttribute('aria-hidden', String(index !== position)));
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

const registrationLink = document.querySelector('[data-gpa-registration-link]');
const registrationDialog = document.querySelector('[data-gpa-registration-dialog]');
if (registrationLink && typeof registrationDialog?.showModal === 'function') {
    registrationLink.addEventListener('click', (event) => {
        if (!event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) {
            event.preventDefault();
            registrationDialog.showModal();
        }
    });
}
