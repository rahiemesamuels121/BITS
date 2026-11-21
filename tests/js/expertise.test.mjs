import test from 'node:test';
import assert from 'node:assert/strict';
import { Window } from 'happy-dom';

async function withCards(name, reduced, check) {
    const browser = new Window();
    const previous = { document: globalThis.document, window: globalThis.window };
    globalThis.window = browser;
    globalThis.document = browser.document;
    const preference = new browser.EventTarget();
    preference.matches = reduced;
    browser.matchMedia = () => preference;
    browser.document.body.innerHTML = [1, 2].map((id) => `
        <details data-expertise-card>
            <summary aria-controls="panel-${id}">Expertise ${id}</summary>
            <div class="expertise-capabilities" id="panel-${id}"><ul><li>A capability</li></ul></div>
        </details>`).join('');

    try {
        await import(`../../resources/js/expertise.js?${name}`);
        await check([...browser.document.querySelectorAll('details')], preference, browser);
    } finally {
        Object.assign(globalThis, previous);
        await browser.happyDOM.close();
    }
}

test('cards expand and collapse independently without animation when motion is reduced', async () => {
    await withCards('reduced', true, async ([first, second]) => {
        const summary = first.querySelector('summary');
        const panel = first.querySelector('.expertise-capabilities');
        assert.equal(summary.getAttribute('aria-expanded'), 'false');
        assert.equal(panel.inert, true);

        summary.click();
        assert.equal(first.open, true);
        assert.equal(summary.getAttribute('aria-expanded'), 'true');
        assert.equal(panel.inert, false);
        assert.equal(second.open, false);

        second.querySelector('summary').click();
        summary.click();
        assert.equal(first.open, false);
        assert.equal(summary.getAttribute('aria-expanded'), 'false');
        assert.equal(panel.inert, true);
        assert.equal(second.open, true);
    });
});

test('rapid toggles and a motion preference change settle at the requested state', async () => {
    await withCards('animated', false, async ([card], preference, browser) => {
        const summary = card.querySelector('summary');
        const panel = card.querySelector('.expertise-capabilities');
        const animations = [];
        panel.animate = () => {
            const animation = { cancel() { this.cancelled = true; } };
            animations.push(animation);
            return animation;
        };

        summary.click();
        summary.click();
        summary.click();
        assert.equal(animations[0].cancelled, true);
        assert.equal(animations[1].cancelled, true);
        animations[2].onfinish();
        assert.equal(card.open, true);
        assert.equal(summary.getAttribute('aria-expanded'), 'true');

        summary.click();
        assert.equal(summary.getAttribute('aria-expanded'), 'false');
        assert.equal(panel.inert, true);
        preference.matches = true;
        preference.dispatchEvent(new browser.Event('change'));
        assert.equal(card.open, false);
        assert.equal(animations[3].cancelled, true);
    });
});
