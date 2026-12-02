import assert from 'node:assert/strict';
import test from 'node:test';
import { Window } from 'happy-dom';

test('steps validate in order, preserve earlier answers and submit only on the last step', async () => {
    const browser = new Window();
    const { document } = browser;
    globalThis.document = document;
    try {
        const { buildPreview } = await import('../../resources/js/form-renderer.js');
        const titles = ['General information', 'School information', 'Two references', 'Guarantor', 'Loan type'];
        const fields = titles.flatMap((label, i) => [
            { field_key: 'heading_' + i, label, type: 'heading' },
            { field_key: 'answer_' + i, label: 'Question ' + i, type: 'text', required: true },
        ]);
        const form = buildPreview({ fields }, { layout: 'steps', submit_text: 'Submit application' });
        document.body.append(form);
        const submit = form.querySelector('.fr-submit');
        const back = form.querySelector('[type="button"]');
        const panel = () => form.querySelector('.fr-step:not([hidden])');
        const go = () => submit.click();

        assert.equal(back.hidden, true);
        go();
        assert.equal(panel().querySelector('h2').textContent, titles[0]);
        panel().querySelector('input').value = 'Alex';
        go();
        assert.equal(panel().querySelector('h2').textContent, titles[1]);
        back.click();
        assert.equal(panel().querySelector('input').value, 'Alex');
        go();

        for (let i = 1; i < titles.length; i++) {
            assert.equal(panel().querySelector('h2').textContent, titles[i]);
            assert.equal(form.querySelector('progress').value, i + 1);
            assert.equal(form.querySelector('[data-preview-feedback]').textContent, 'Preview mode — responses will not be saved.');
            panel().querySelector('input').value = 'Value ' + i;
            if (i < titles.length - 1) go();
        }
        assert.equal(submit.textContent, 'Submit application');
        go();
        assert.match(form.querySelector('[data-preview-feedback]').textContent, /Preview validated/);
        assert.equal(new browser.FormData(form).get('answers[answer_0]'), 'Alex');
    } finally {
        delete globalThis.document;
        await browser.happyDOM.close();
    }
});
