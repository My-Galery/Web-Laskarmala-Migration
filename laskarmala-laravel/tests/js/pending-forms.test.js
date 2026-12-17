import test from 'node:test';
import assert from 'node:assert/strict';
import { beginPendingForm } from '../../resources/js/pending-forms.js';

function fixture() {
    const label = { textContent: 'Terbitkan berita' };
    const primary = {
        tagName: 'BUTTON', type: 'submit', disabled: false, dataset: { pendingLabel: 'Memeriksa…' },
        querySelector: () => label,
    };
    const secondary = { tagName: 'BUTTON', type: 'submit', disabled: false, dataset: {}, querySelector: () => null };
    const hidden = [];
    const form = {
        dataset: {}, elements: [primary, secondary],
        ownerDocument: { createElement: () => ({}) },
        append: (control) => hidden.push(control),
    };
    return { form, primary, secondary, label, hidden };
}

test('locks submit controls, shows pending text, and keeps the clicked action in the request', () => {
    const state = fixture();
    const submitter = { name: 'intent', value: 'check' };

    assert.equal(beginPendingForm(state.form, submitter), true);
    assert.equal(state.form.dataset.pending, 'true');
    assert.equal(state.primary.disabled, true);
    assert.equal(state.secondary.disabled, true);
    assert.equal(state.label.textContent, 'Memeriksa…');
    assert.equal(state.hidden.length, 1);
    assert.equal(state.hidden[0].name, 'intent');
    assert.equal(state.hidden[0].value, 'check');
});

test('rejects a second submit event and does not add a duplicate action control', () => {
    const state = fixture();
    beginPendingForm(state.form, { name: 'intent', value: 'publish' });

    assert.equal(beginPendingForm(state.form, { name: 'intent', value: 'publish' }), false);
    assert.equal(state.hidden.length, 1);
});
