const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

document.querySelectorAll('[data-expertise-card]').forEach((card) => {
    const summary = card.querySelector('summary');
    const panel = card.querySelector('.expertise-capabilities');
    let expanded = card.open;
    let animation;

    const syncState = () => {
        summary.setAttribute('aria-expanded', String(card.open));
        panel.inert = !card.open;
    };

    const finish = () => {
        card.open = expanded;
        animation?.cancel();
        animation = undefined;
        syncState();
    };

    syncState();

    // Keep native details keyboard handling and the no-JavaScript fallback.
    summary.addEventListener('click', (event) => {
        event.preventDefault();
        const startHeight = card.open ? panel.getBoundingClientRect().height : 0;
        animation?.cancel();
        animation = undefined;
        expanded = !expanded;

        if (reducedMotion.matches || typeof panel.animate !== 'function') {
            finish();
            return;
        }

        card.open = true;
        summary.setAttribute('aria-expanded', String(expanded));
        panel.inert = !expanded;
        animation = panel.animate([
            { height: `${startHeight}px` },
            { height: `${expanded ? panel.scrollHeight : 0}px` },
        ], { duration: 240, easing: 'cubic-bezier(0.2, 0, 0, 1)', fill: 'both' });
        animation.onfinish = finish;
    });

    card.addEventListener('toggle', () => {
        if (!animation) {
            expanded = card.open;
            syncState();
        }
    });

    reducedMotion.addEventListener('change', () => {
        if (reducedMotion.matches) {
            finish();
        }
    });
});
