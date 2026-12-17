export function symbolsForGroup(group, letters, digits) {
    return group === 'angka' ? [...digits] : [...letters];
}

export function adjacentSemaphoreSymbol(symbol, step, group, letters, digits) {
    const symbols = symbolsForGroup(group, letters, digits);
    const index = symbols.indexOf(symbol);
    if (index < 0 || symbols.length === 0) return symbols[0] ?? null;
    return symbols[(index + step + symbols.length) % symbols.length];
}

export function initializeSemaphoreStudy(root = document.querySelector('[data-semaphore-study]')) {
    if (!root) return false;

    const trigger = root.querySelector('[data-semaphore-picker-trigger]');
    const pickerRoot = root.querySelector('[data-semaphore-picker]');
    const panel = root.querySelector('[data-semaphore-picker-panel]');
    const backdrop = root.querySelector('[data-semaphore-picker-backdrop]');
    const closeButton = root.querySelector('[data-semaphore-picker-close]');
    const choices = [...root.querySelectorAll('[data-semaphore-choice]')];
    const cards = [...root.querySelectorAll('[data-semaphore-card]')];
    if (!trigger || !panel || choices.length === 0 || cards.length === 0) return false;

    const letters = cards.filter((card) => card.dataset.group === 'alfabet').map((card) => card.dataset.semaphoreCard);
    const digits = cards.filter((card) => card.dataset.group === 'angka').map((card) => card.dataset.semaphoreCard);
    const groupButtons = [...root.querySelectorAll('[data-semaphore-group-switch]')];
    const status = root.querySelector('[data-semaphore-selection-status]');
    const currentSymbol = root.querySelector('[data-semaphore-current-symbol]');
    const currentKind = root.querySelector('[data-semaphore-current-kind]');
    const previous = root.querySelector('[data-semaphore-previous]');
    const next = root.querySelector('[data-semaphore-next]');
    const media = window.matchMedia('(max-width: 639px)');
    let activeGroup = 'alfabet';
    let previousBodyOverflow = '';
    let bodyLocked = false;
    let closeTimer = null;

    function groupFor(symbol) {
        return cards.find((card) => card.dataset.semaphoreCard === symbol)?.dataset.group ?? 'alfabet';
    }

    function setGroup(group) {
        activeGroup = group === 'angka' ? 'angka' : 'alfabet';
        groupButtons.forEach((button) => {
            const selected = button.dataset.semaphoreGroupSwitch === activeGroup;
            button.setAttribute('aria-pressed', String(selected));
        });
        choices.forEach((choice) => {
            choice.hidden = choice.dataset.group !== activeGroup;
        });
        const grid = root.querySelector('[data-semaphore-picker-options]');
        grid?.setAttribute('aria-label', activeGroup === 'angka' ? 'Pilihan angka 0 sampai 9' : 'Pilihan alfabet A sampai Z');
    }

    function openPicker() {
        if (!panel.hidden) return;
        window.clearTimeout(closeTimer);
        closeTimer = null;
        setGroup(groupFor(currentSymbol?.textContent?.trim() ?? root.dataset.selected));
        panel.hidden = false;
        panel.inert = false;
        trigger.setAttribute('aria-expanded', 'true');
        const mobile = media.matches;
        panel.setAttribute('aria-modal', String(mobile));
        backdrop.hidden = !mobile;
        if (mobile) {
            previousBodyOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            bodyLocked = true;
        }
        window.requestAnimationFrame(() => {
            panel.classList.add('is-open');
            if (mobile) backdrop.classList.add('is-open');
        });
        const selected = choices.find((choice) => choice.dataset.semaphoreChoice === (currentSymbol?.textContent?.trim() ?? root.dataset.selected));
        (selected && !selected.hidden ? selected : choices.find((choice) => !choice.hidden))?.focus({ preventScroll: true });
    }

    function closePicker(restoreFocus = true) {
        if (panel.hidden) return;
        panel.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        panel.inert = true;
        trigger.setAttribute('aria-expanded', 'false');
        panel.setAttribute('aria-modal', 'false');
        if (bodyLocked) {
            document.body.style.overflow = previousBodyOverflow;
            bodyLocked = false;
        }
        window.clearTimeout(closeTimer);
        closeTimer = window.setTimeout(() => {
            panel.hidden = true;
            backdrop.hidden = true;
            closeTimer = null;
        }, 230);
        if (restoreFocus) trigger.focus({ preventScroll: true });
    }

    function select(symbol, updateHistory = true) {
        const card = cards.find((item) => item.dataset.semaphoreCard === symbol);
        if (!card) return false;
        const changed = root.dataset.selected !== symbol;
        root.dataset.selected = symbol;
        cards.forEach((item) => { item.hidden = item !== card; });

        const group = card.dataset.group;
        const siblings = cards.filter((item) => item.dataset.group === group);
        const position = siblings.indexOf(card);
        const positionLabel = card.querySelector('[data-semaphore-position]');
        const option = choices.find((item) => item.dataset.semaphoreChoice === symbol);
        const kind = group === 'angka' ? 'Angka' : 'Huruf';
        if (positionLabel) positionLabel.textContent = `${position + 1} / ${siblings.length}`;
        if (currentSymbol) currentSymbol.textContent = symbol;
        if (currentKind) currentKind.textContent = kind;
        choices.forEach((item) => item.setAttribute('aria-pressed', String(item === option)));
        if (status) status.textContent = `${kind} ${symbol} dipilih.`;
        setGroup(group);

        const url = new URL(window.location.href);
        url.searchParams.set('mode', 'belajar');
        url.searchParams.set('bagian', group);
        url.searchParams.set('karakter', symbol);
        url.searchParams.delete('huruf');
        url.searchParams.delete('tantangan');
        if (updateHistory && changed) window.history.pushState({ semaphoreSymbol: symbol }, '', url);
        closePicker();
        return true;
    }

    function moveFocus(choice, key) {
        const visible = choices.filter((item) => !item.hidden);
        const index = visible.indexOf(choice);
        if (index < 0) return;
        const columns = Math.max(1, getComputedStyle(root.querySelector('[data-semaphore-picker-options]')).gridTemplateColumns.split(' ').length);
        const offsets = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -columns, ArrowDown: columns };
        let nextIndex = index + (offsets[key] ?? 0);
        if (key === 'Home') nextIndex = 0;
        if (key === 'End') nextIndex = visible.length - 1;
        if (key === 'ArrowLeft' && index === 0) nextIndex = visible.length - 1;
        if (key === 'ArrowRight' && index === visible.length - 1) nextIndex = 0;
        if (key === 'ArrowUp' || key === 'ArrowDown') nextIndex = Math.max(0, Math.min(visible.length - 1, nextIndex));
        visible[nextIndex]?.focus();
    }

    trigger.addEventListener('click', openPicker);
    closeButton?.addEventListener('click', () => closePicker());
    backdrop?.addEventListener('click', () => closePicker());
    document.addEventListener('pointerdown', (event) => {
        if (!media.matches && !panel.hidden && !pickerRoot?.contains?.(event.target)) closePicker(false);
    });
    document.addEventListener('focusin', (event) => {
        if (!media.matches && !panel.hidden && !pickerRoot?.contains?.(event.target)) closePicker(false);
    });
    groupButtons.forEach((button) => button.addEventListener('click', () => {
        setGroup(button.dataset.semaphoreGroupSwitch);
        choices.find((choice) => !choice.hidden)?.focus();
    }));
    choices.forEach((choice) => {
        choice.addEventListener('click', () => select(choice.dataset.semaphoreChoice));
        choice.addEventListener('keydown', (event) => {
            if (['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) {
                event.preventDefault();
                moveFocus(choice, event.key);
            }
        });
    });
    previous?.addEventListener('click', () => {
        const symbol = root.dataset.selected;
        select(adjacentSemaphoreSymbol(symbol, -1, groupFor(symbol), letters, digits));
    });
    next?.addEventListener('click', () => {
        const symbol = root.dataset.selected;
        select(adjacentSemaphoreSymbol(symbol, 1, groupFor(symbol), letters, digits));
    });
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closePicker();
            return;
        }
        if (event.key !== 'Tab' || !media.matches) return;
        const focusable = [...panel.querySelectorAll('button:not([hidden]):not(:disabled)')].filter((item) => !item.closest('[hidden]'));
        const first = focusable[0];
        const last = focusable.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    });
    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        select((url.searchParams.get('karakter') || url.searchParams.get('huruf') || root.dataset.selected).toUpperCase(), false);
    });
    media.addEventListener?.('change', () => {
        if (panel.hidden) return;
        panel.setAttribute('aria-modal', String(media.matches));
        backdrop.hidden = !media.matches;
        if (!media.matches && bodyLocked) {
            document.body.style.overflow = previousBodyOverflow;
            bodyLocked = false;
        } else if (media.matches && !bodyLocked) {
            previousBodyOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            bodyLocked = true;
        }
    });

    select(root.dataset.selected, false);
    return true;
}

if (typeof document !== 'undefined') initializeSemaphoreStudy();
