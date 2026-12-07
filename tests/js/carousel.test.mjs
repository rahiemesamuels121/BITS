import test from 'node:test';
import assert from 'node:assert/strict';
import { Window } from 'happy-dom';

let testCase = 0;

async function withCarousel(reducedMotion, check, prepare = () => {}) {
    const browser = new Window({ settings: { enableImageFileLoading: false } });
    const previous = { document: globalThis.document, window: globalThis.window };
    globalThis.window = browser;
    globalThis.document = browser.document;
    const preference = new browser.EventTarget();
    preference.matches = reducedMotion;
    browser.matchMedia = () => preference;
    const timers = new Map();
    let timerId = 0;
    browser.setInterval = callback => {
        timers.set(++timerId, callback);
        return timerId;
    };
    browser.clearInterval = id => timers.delete(id);
    const titles = ['Financial Aid', 'Summer Work & Travel', 'Drone & Photography Training', 'Barbering Training'];
    browser.document.body.innerHTML = `<section data-gpa-carousel>
        <div class="gpa-carousel"><div class="gpa-carousel-photos">${titles.map((title, index) => `<img alt="${title}" aria-hidden="${index !== 0}">`).join('')}</div></div>
        <div class="gpa-carousel-footer">
            <div class="gpa-carousel-copy" aria-live="polite">${titles.map((title, index) => `<div data-gpa-caption aria-hidden="${index !== 0}"><h2>${title}</h2><p>About ${title}</p></div>`).join('')}</div>
            <div class="gpa-carousel-controls" hidden><button data-gpa-playback><span>▶</span></button>${titles.map((title, index) => `<button data-gpa-slide="${index}" aria-label="Show ${title} slide" aria-pressed="${index === 0}"></button>`).join('')}</div>
        </div>
    </section>`;

    try {
        prepare(browser);
        await import(`../../resources/js/gpa.js?carousel-${++testCase}`);
        await check(browser.document, timers, preference, browser);
    } finally {
        Object.assign(globalThis, previous);
        await browser.happyDOM.close();
    }
}

function currentSlide(document) {
    return {
        image: document.querySelector('.gpa-carousel-photos [aria-hidden="false"]').getAttribute('alt'),
        title: document.querySelector('[data-gpa-caption][aria-hidden="false"] h2').textContent,
        description: document.querySelector('[data-gpa-caption][aria-hidden="false"] p').textContent,
    };
}

test('automatic and manual slide changes show the matching title and description', async () => {
    await withCarousel(false, (document, timers) => {
        assert.equal(document.querySelector('.gpa-carousel-controls').hidden, false);
        assert.equal(currentSlide(document).title, 'Financial Aid');
        assert.equal(timers.size, 1);

        timers.values().next().value();
        assert.deepEqual(currentSlide(document), { image: 'Summer Work & Travel', title: 'Summer Work & Travel', description: 'About Summer Work & Travel' });
        assert.equal(document.querySelector('[data-gpa-slide="1"]').getAttribute('aria-pressed'), 'true');
        assert.equal(document.querySelector('.gpa-carousel-copy').getAttribute('aria-live'), 'off');

        document.querySelector('[data-gpa-slide="3"]').click();
        assert.deepEqual(currentSlide(document), { image: 'Barbering Training', title: 'Barbering Training', description: 'About Barbering Training' });
        assert.equal(document.querySelectorAll('[data-gpa-caption][aria-hidden="false"]').length, 1);
        assert.equal(document.querySelector('[data-gpa-slide="1"]').getAttribute('aria-pressed'), 'false');
        assert.equal(document.querySelector('.gpa-carousel-copy').getAttribute('aria-live'), 'polite');
        assert.equal(timers.size, 0);

        document.querySelector('[data-gpa-playback]').click();
        timers.values().next().value();
        assert.deepEqual(currentSlide(document), { image: 'Financial Aid', title: 'Financial Aid', description: 'About Financial Aid' });
    });
});

test('carousel sizing follows navigation height changes', async () => {
    let headerHeight = 92;
    let resizeHeader;
    await withCarousel(false, document => {
        const carousel = document.querySelector('[data-gpa-carousel]');
        assert.equal(carousel.style.getPropertyValue('--gpa-header-height'), '92px');

        headerHeight = 180;
        resizeHeader();
        assert.equal(carousel.style.getPropertyValue('--gpa-header-height'), '180px');
    }, browser => {
        const header = browser.document.createElement('header');
        header.className = 'gpa-top-nav';
        header.getBoundingClientRect = () => ({ height: headerHeight });
        browser.document.body.prepend(header);
        browser.ResizeObserver = class {
            constructor(callback) { resizeHeader = callback; }
            observe(target) { assert.equal(target, header); }
        };
    });
});

test('reduced motion stops automatic rotation while captions remain available through the controls', async () => {
    await withCarousel(true, (document, timers, preference, browser) => {
        assert.equal(timers.size, 0);
        const playback = document.querySelector('[data-gpa-playback]');
        assert.equal(playback.getAttribute('aria-label'), 'Play slideshow');
        document.querySelector('[data-gpa-slide="2"]').click();
        assert.deepEqual(currentSlide(document), { image: 'Drone & Photography Training', title: 'Drone & Photography Training', description: 'About Drone & Photography Training' });

        playback.click();
        assert.equal(timers.size, 1);
        preference.dispatchEvent(new browser.Event('change'));
        assert.equal(timers.size, 0);
        assert.equal(currentSlide(document).title, 'Drone & Photography Training');
        assert.equal(playback.getAttribute('aria-label'), 'Play slideshow');
    });
});
