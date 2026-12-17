export function beginPendingForm(form, submitter) {
    if (form.dataset.pending === 'true') return false;

    form.dataset.pending = 'true';

    // Disabled submit buttons are omitted from a native form request. Preserve
    // the clicked button's action value before disabling it.
    if (submitter?.name && submitter.value !== undefined) {
        const proxy = form.ownerDocument.createElement('input');
        proxy.type = 'hidden';
        proxy.name = submitter.name;
        proxy.value = submitter.value;
        form.append(proxy);
    }

    const submitters = Array.from(form.elements).filter((control) =>
        (control.tagName === 'BUTTON' && control.type === 'submit')
        || (control.tagName === 'INPUT' && control.type === 'submit')
    );

    submitters.forEach((button) => { button.disabled = true; });

    const pendingButton = submitters.find((button) => button.dataset.pendingLabel);
    if (pendingButton) {
        const label = pendingButton.querySelector('[data-pending-text]');
        if (label) label.textContent = pendingButton.dataset.pendingLabel;
        else if (pendingButton.tagName === 'INPUT') pendingButton.value = pendingButton.dataset.pendingLabel;
        else pendingButton.textContent = pendingButton.dataset.pendingLabel;
    }

    return true;
}

if (typeof document !== 'undefined') {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-pending-form')) return;

        if (!beginPendingForm(form, event.submitter)) event.preventDefault();
    });
}
