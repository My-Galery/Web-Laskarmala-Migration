import test from 'node:test';
import assert from 'node:assert/strict';
import { adjacentSemaphoreSymbol, initializeSemaphoreStudy, symbolsForGroup } from '../../resources/js/semaphore-study.js';

class Element {
    constructor(dataset = {}) {
        this.dataset = dataset;
        this.listeners = {};
        this.attributes = {};
        this.hidden = false;
        this.value = '';
        this.textContent = '';
        this.classList = {
            values: new Set(),
            add: (value) => this.classList.values.add(value),
            remove: (value) => this.classList.values.delete(value),
            contains: (value) => this.classList.values.has(value),
        };
    }
    addEventListener(name, handler) { this.listeners[name] = handler; }
    setAttribute(name, value) { this.attributes[name] = value; }
    getAttribute(name) { return this.attributes[name] ?? null; }
    closest() { return null; }
    focus() { globalThis.document.activeElement = this; }
    dispatch(name, event = {}) { this.listeners[name]?.({ preventDefault() {}, ...event }); }
    querySelector(key) { return this.selectors?.get(key) ?? null; }
    querySelectorAll(key) { return this.collections?.get(key) ?? []; }
}

function makeStudy({ mobile = false } = {}) {
    const letters = [...'ABCDEFGHIJKLMNOPQRSTUVWXYZ'];
    const digits = [...'0123456789'];
    const symbols = [...letters, ...digits];
    const cards = symbols.map((symbol) => {
        const card = new Element({ semaphoreCard: symbol, group: letters.includes(symbol) ? 'alfabet' : 'angka' });
        card.position = new Element();
        card.querySelector = (selector) => selector === '[data-semaphore-position]' ? card.position : null;
        return card;
    });
    const choices = symbols.map((symbol) => new Element({ semaphoreChoice: symbol, group: letters.includes(symbol) ? 'alfabet' : 'angka' }));
    const trigger = new Element();
    const panel = new Element(); panel.hidden = true;
    const backdrop = new Element(); backdrop.hidden = true;
    const close = new Element();
    const previous = new Element();
    const next = new Element();
    const status = new Element();
    const currentSymbol = new Element(); currentSymbol.textContent = 'A';
    const currentKind = new Element();
    const optionsGrid = new Element();
    const groupButtons = ['alfabet', 'angka'].map((group) => new Element({ semaphoreGroupSwitch: group }));
    panel.querySelectorAll = (selector) => selector === 'button:not([hidden]):not(:disabled)' ? [close, ...groupButtons, ...choices.filter((choice) => !choice.hidden)] : [];
    const elements = new Map([
        ['[data-semaphore-picker-trigger]', trigger], ['[data-semaphore-picker-panel]', panel],
        ['[data-semaphore-picker-backdrop]', backdrop], ['[data-semaphore-picker-close]', close],
        ['[data-semaphore-selection-status]', status], ['[data-semaphore-current-symbol]', currentSymbol],
        ['[data-semaphore-current-kind]', currentKind], ['[data-semaphore-previous]', previous],
        ['[data-semaphore-next]', next], ['[data-semaphore-picker-options]', optionsGrid],
    ]);
    const root = new Element();
    root.dataset = { selected: 'A' };
    root.selectors = elements;
    root.collections = new Map([
        ['[data-semaphore-choice]', choices], ['[data-semaphore-card]', cards],
        ['[data-semaphore-group-switch]', groupButtons],
    ]);
    const history = [];
    const listeners = {};
    const body = { style: { overflow: '' } };
    const old = {
        window: globalThis.window, document: globalThis.document,
        getComputedStyle: globalThis.getComputedStyle,
    };
    globalThis.document = { body, activeElement: null, addEventListener() {} };
    globalThis.getComputedStyle = () => ({ gridTemplateColumns: '50px 50px 50px 50px 50px' });
    globalThis.window = {
        location: { href: 'http://localhost/jelajahi/semaphore?mode=belajar&karakter=A' },
        history: {
            pushState(_state, _title, url) { history.push(String(url)); window.location.href = String(url); },
        },
        addEventListener(name, listener) { listeners[name] = listener; },
        matchMedia() { return { matches: mobile, addEventListener() {} }; },
        requestAnimationFrame(callback) { callback(); },
        setTimeout, clearTimeout,
    };
    return {
        letters, digits, cards, choices, trigger, panel, backdrop, close,
        previous, next, status, currentSymbol, currentKind, groupButtons,
        history, listeners, body, root,
        restore() {
            for (const [key, value] of Object.entries(old)) {
                if (value === undefined) delete globalThis[key];
                else globalThis[key] = value;
            }
        },
    };
}

test('menyediakan seluruh alfabet, angka, dan navigasi berputar per kategori', () => {
    const letters = [...'ABCDEFGHIJKLMNOPQRSTUVWXYZ'];
    const digits = [...'0123456789'];
    assert.deepEqual(symbolsForGroup('alfabet', letters, digits), letters);
    assert.deepEqual(symbolsForGroup('angka', letters, digits), digits);
    assert.equal(adjacentSemaphoreSymbol('A', -1, 'alfabet', letters, digits), 'Z');
    assert.equal(adjacentSemaphoreSymbol('Z', 1, 'alfabet', letters, digits), 'A');
    assert.equal(adjacentSemaphoreSymbol('0', -1, 'angka', letters, digits), '9');
    assert.equal(adjacentSemaphoreSymbol('9', 1, 'angka', letters, digits), '0');
});

test('pemilih kustom menyaring kategori, memilih pose tanpa muat ulang, dan memperbarui history', () => {
    const study = makeStudy();
    try {
        assert.equal(initializeSemaphoreStudy(study.root), true);
        assert.equal(study.choices.length, 36);
        assert.equal(new Set(study.choices.map((choice) => choice.dataset.semaphoreChoice)).size, 36);
        assert.deepEqual(study.choices.slice(0, 26).map((choice) => choice.dataset.semaphoreChoice), study.letters);
        assert.deepEqual(study.choices.slice(26).map((choice) => choice.dataset.semaphoreChoice), study.digits);
        assert.equal(study.choices.filter((choice) => !choice.hidden).length, 26);
        study.trigger.dispatch('click');
        assert.equal(study.panel.hidden, false);
        assert.equal(study.trigger.getAttribute('aria-expanded'), 'true');
        assert.equal(globalThis.document.activeElement, study.choices[0]);

        study.groupButtons[1].dispatch('click');
        assert.equal(study.choices.filter((choice) => !choice.hidden).length, 10);
        assert.equal(study.groupButtons[1].getAttribute('aria-pressed'), 'true');
        const choiceFive = study.choices.find((choice) => choice.dataset.semaphoreChoice === '5');
        choiceFive.dispatch('click');

        assert.equal(study.root.dataset.selected, '5');
        assert.equal(study.currentSymbol.textContent, '5');
        assert.equal(study.currentKind.textContent, 'Angka');
        assert.equal(study.cards.find((card) => card.dataset.semaphoreCard === '5').hidden, false);
        assert.equal(study.cards.find((card) => card.dataset.semaphoreCard === 'A').hidden, true);
        assert.equal(study.status.textContent, 'Angka 5 dipilih.');
        assert.match(study.history.at(-1), /bagian=angka/);
        assert.match(study.history.at(-1), /karakter=5/);

        study.previous.dispatch('click');
        assert.equal(study.root.dataset.selected, '4');
        study.next.dispatch('click');
        assert.equal(study.root.dataset.selected, '5');
        assert.equal(study.history.length, 3);
    } finally {
        study.restore();
    }
});

test('navigasi panah, Esc, serta back/forward memperbarui pilihan dan mengembalikan fokus', () => {
    const study = makeStudy();
    try {
        initializeSemaphoreStudy(study.root);
        study.trigger.dispatch('click');
        study.choices[0].dispatch('keydown', { key: 'ArrowRight' });
        assert.equal(globalThis.document.activeElement, study.choices[1]);
        study.panel.dispatch('keydown', { key: 'Escape' });
        assert.equal(study.trigger.getAttribute('aria-expanded'), 'false');
        assert.equal(globalThis.document.activeElement, study.trigger);

        study.trigger.dispatch('click');
        study.choices[1].dispatch('click');
        const backUrl = new URL(study.history.at(-1));
        backUrl.searchParams.set('karakter', 'A');
        window.location.href = String(backUrl);
        study.listeners.popstate();
        assert.equal(study.root.dataset.selected, 'A');
        assert.equal(study.cards.find((card) => card.dataset.semaphoreCard === 'A').hidden, false);
        window.location.href = study.history[0];
        study.listeners.popstate();
        assert.equal(study.root.dataset.selected, 'B');
        assert.equal(study.history.length, 1);
    } finally {
        study.restore();
    }
});

test('mode mobile membuka panel dialog, mengunci gulir, dan menjaga fokus di dalam panel', () => {
    const study = makeStudy({ mobile: true });
    try {
        initializeSemaphoreStudy(study.root);
        study.trigger.dispatch('click');
        assert.equal(study.panel.getAttribute('aria-modal'), 'true');
        assert.equal(study.backdrop.hidden, false);
        assert.equal(study.body.style.overflow, 'hidden');

        globalThis.document.activeElement = study.choices[25];
        study.panel.dispatch('keydown', { key: 'Tab', shiftKey: false });
        assert.equal(globalThis.document.activeElement, study.close);
        globalThis.document.activeElement = study.close;
        study.panel.dispatch('keydown', { key: 'Tab', shiftKey: true });
        assert.equal(globalThis.document.activeElement, study.choices[25]);

        study.backdrop.dispatch('click');
        assert.equal(study.trigger.getAttribute('aria-expanded'), 'false');
        assert.equal(study.body.style.overflow, '');
    } finally {
        study.restore();
    }
});
