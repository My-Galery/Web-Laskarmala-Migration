const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function notice(scope, message, kind = 'ok') {
    const node = scope.querySelector('[data-explore-notice]') ?? document.querySelector('[data-explore-notice]');
    if (!node) return;
    node.textContent = message;
    node.className = `mt-5 rounded-xl px-4 py-3 text-sm ${kind === 'error' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-800'}`;
    node.hidden = false;
}

async function request(url, method, payload) {
    const response = await fetch(url, {
        method,
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
        body: payload === undefined ? undefined : JSON.stringify(payload),
        credentials: 'same-origin',
    });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        const errors = Object.values(body.errors ?? {}).flat();
        throw new Error(errors.join(' ') || body.message || `Permintaan gagal (${response.status}).`);
    }
    return body;
}

document.querySelectorAll('form[data-explore-delete-draft]').forEach((form) => form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!window.confirm('Hapus draft dan seluruh materi yang hanya tersimpan di draft ini? Snapshot published tetap aman.')) return;
    const button = form.querySelector('button');
    if (button) button.disabled = true;
    try {
        await request(form.action, 'DELETE', {});
        window.location.assign(form.dataset.redirectUrl);
    } catch (error) {
        notice(form.closest('section') ?? document, error.message, 'error');
        if (button) button.disabled = false;
    }
}));

document.querySelectorAll('form[data-explore-withdraw]').forEach((form) => form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const reason = new FormData(form).get('reason')?.toString().trim() ?? '';
    if (!reason) { form.querySelector('[name="reason"]')?.reportValidity(); return; }
    if (!window.confirm('Tarik release ini dari seluruh akses publik? Snapshot tetap tersimpan di riwayat.')) return;
    const button = form.querySelector('button');
    if (button) button.disabled = true;
    try {
        await request(form.action, 'POST', { reason });
        window.location.reload();
    } catch (error) {
        notice(form.closest('section') ?? document, error.message, 'error');
        if (button) button.disabled = false;
    }
}));

function formData(form) {
    const data = Object.fromEntries(new FormData(form).entries());
    for (const checkbox of form.querySelectorAll('input[type="checkbox"][name]')) data[checkbox.name] = checkbox.checked;
    for (const key of Object.keys(data)) {
        if (data[key] === '' && key !== 'release_notes' && key !== 'description' && key !== 'learning_objective' && key !== 'instruction' && key !== 'example_text') data[key] = null;
    }
    return data;
}

document.querySelectorAll('form[data-explore-api]').forEach((form) => form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = form.querySelector('button[type="submit"],button:not([type])');
    if (button) button.disabled = true;
    try {
        const data = formData(form);
        if (Object.hasOwn(data, 'is_active')) data.is_active = Boolean(data.is_active);
        const result = await request(form.action, form.dataset.method ?? 'POST', data);
        const entity = result.module ?? result.category ?? result.release;
        const target = form.dataset.redirectTemplate;
        if (target && entity?.id) { window.location.assign(target.replace('__ID__', String(entity.id))); return; }
        notice(form.closest('[data-module-page]') ?? document, 'Perubahan berhasil disimpan.');
        if (form.dataset.method === 'POST' || form.closest('[data-module-page]')) window.location.reload();
    } catch (error) {
        notice(form.closest('[data-module-page]') ?? document, error.message, 'error');
    } finally {
        if (button) button.disabled = false;
    }
}));

document.querySelectorAll('[data-explore-restore]').forEach((form) => form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!window.confirm('Buat draft baru dari snapshot published ini? Release lama tetap tidak berubah.')) return;
    const button = form.querySelector('button'); if (button) button.disabled = true;
    try {
        const body = await request(form.action, 'POST', {});
        const target = form.dataset.redirectTemplate;
        if (target && body.release?.id) window.location.assign(target.replace('__ID__', String(body.release.id)));
    } catch (error) {
        notice(form.closest('section') ?? document, error.message, 'error');
        if (button) button.disabled = false;
    }
}));

const editor = document.querySelector('[data-explore-editor]');
if (editor) {
    const type = editor.dataset.type;
    const container = editor.querySelector('[data-editor-items]');
    const categories = [...document.querySelectorAll('[data-editor-categories] option')].map((option) => ({ id: option.value, label: option.textContent }));
    const initial = JSON.parse(editor.querySelector('[data-editor-state]')?.textContent ?? '[]');
    let nextId = 1;

    function element(tag, attrs = {}, text = null) {
        const node = document.createElement(tag);
        Object.entries(attrs).forEach(([key, value]) => {
            if (key === 'className') node.className = value;
            else if (key.startsWith('data-') || key.startsWith('aria-')) node.setAttribute(key, value);
            else node[key] = value;
        });
        if (text !== null) node.textContent = text;
        return node;
    }

    function field(card, label, key, value = '', opts = {}) {
        const wrap = element('div', { className: opts.wide ? 'sm:col-span-2' : '' });
        const id = `explore-${nextId}-${key}`;
        wrap.append(element('label', { htmlFor: id, className: 'block text-sm font-semibold' }, label));
        const control = opts.multiline ? element('textarea', { id, rows: opts.rows ?? 3, maxLength: opts.max ?? 20000, className: 'mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm', dataset: '' })
            : element('input', { id, type: opts.number ? 'number' : 'text', maxLength: opts.max ?? 180, className: 'mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm' });
        control.dataset.field = key;
        if (opts.number) { control.min = '0'; control.max = '65535'; control.value = String(value ?? 0); }
        else control.value = value ?? '';
        if (opts.required) control.required = true;
        wrap.append(control);
        if (opts.hint) wrap.append(element('p', { className: 'mt-1 text-xs text-ink-soft' }, opts.hint));
        card.append(wrap);
        return control;
    }

    function categoryField(card, value) {
        const wrap = element('div');
        const id = `explore-${nextId}-category`;
        wrap.append(element('label', { htmlFor: id, className: 'block text-sm font-semibold' }, 'Kategori'));
        const select = element('select', { id, className: 'mt-1 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm' });
        select.dataset.field = 'explore_category_id';
        select.append(element('option', { value: '' }, 'Tanpa kategori'));
        categories.filter((category) => category.id).forEach((category) => {
            const option = element('option', { value: category.id }, category.label);
            if (String(value ?? '') === String(category.id)) option.selected = true;
            select.append(option);
        });
        wrap.append(select); card.append(wrap);
    }

    function buildOption(option = {}, questionId, optionIndex) {
        const row = element('div', { className: 'grid gap-3 rounded-lg bg-surface p-3 sm:grid-cols-[1fr_1fr_auto]' });
        const key = element('input', { type: 'text', maxLength: 30, required: true, value: option.option_key ?? String.fromCharCode(97 + optionIndex), 'aria-label': `Kunci opsi ${optionIndex + 1}`, className: 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm' }); key.dataset.optionField = 'option_key';
        const label = element('input', { type: 'text', maxLength: 5000, required: true, value: option.label ?? '', 'aria-label': `Teks opsi ${optionIndex + 1}`, className: 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm' }); label.dataset.optionField = 'label';
        const actions = element('div', { className: 'flex items-center gap-3' });
        const correctLabel = element('label', { className: 'flex items-center gap-2 text-xs font-semibold' });
        const correct = element('input', { type: 'radio', name: `correct-${questionId}`, checked: option.is_correct === true, 'aria-label': `Tandai opsi ${optionIndex + 1} sebagai benar`, className: 'h-4 w-4 text-brand-deep' }); correct.dataset.optionCorrect = 'true';
        correctLabel.append(correct, document.createTextNode('Benar'));
        const remove = element('button', { type: 'button', className: 'text-xs font-semibold text-red-700 underline underline-offset-2', 'aria-label': `Hapus opsi ${optionIndex + 1}` }, 'Hapus'); remove.dataset.removeOption = 'true';
        actions.append(correctLabel, remove); row.append(key, label, actions); return row;
    }

    function addCard(data = {}) {
        const id = `q${nextId++}`;
        const card = element('fieldset', { className: 'rounded-xl border border-slate-200 p-4 sm:p-5' });
        card.dataset.editorItem = type;
        card.dataset.optionGroup = id;
        const header = element('div', { className: 'mb-4 flex items-center justify-between gap-3' });
        header.append(element('legend', { className: 'font-bold' }, type === 'quiz' ? 'Soal' : (type === 'semaphore' ? 'Materi semaphore' : 'Keterampilan')));
        const remove = element('button', { type: 'button', className: 'text-sm font-semibold text-red-700 underline underline-offset-2' }, 'Hapus materi'); remove.dataset.removeItem = 'true'; header.append(remove); card.append(header);

        if (type === 'quiz') {
            const top = element('div', { className: 'grid gap-4 sm:grid-cols-2' }); card.append(top);
            field(top, 'Kunci soal', 'content_key', data.content_key ?? `soal-${container.children.length + 1}`, { required: true, max: 100 });
            field(top, 'Urutan', 'sort_order', data.sort_order ?? container.children.length + 1, { number: true });
            categoryField(top, data.explore_category_id);
            field(card, 'Pertanyaan', 'prompt', data.prompt ?? '', { multiline: true, rows: 3, required: true, wide: true, max: 10000 });
            field(card, 'Pembahasan setelah pengerjaan', 'explanation', data.explanation ?? '', { multiline: true, rows: 2, wide: true, max: 20000 });
            const options = element('div', { className: 'mt-4 space-y-2' });
            const optionHeader = element('div', { className: 'mb-2 flex items-center justify-between gap-3' }); optionHeader.append(element('h3', { className: 'text-sm font-semibold' }, 'Pilihan jawaban'));
            const addOption = element('button', { type: 'button', className: 'text-sm font-semibold text-brand-deep underline underline-offset-4' }, 'Tambah opsi'); addOption.dataset.addOption = 'true'; optionHeader.append(addOption); options.append(optionHeader);
            const optionList = element('div', { className: 'space-y-2' }); optionList.dataset.optionList = 'true';
            const existing = data.options?.length ? data.options : [{}, {}];
            existing.forEach((option, index) => optionList.append(buildOption(option, id, index)));
            options.append(optionList); card.append(options);
        } else if (type === 'semaphore') {
            const top = element('div', { className: 'grid gap-4 sm:grid-cols-2' }); card.append(top);
            const keyWrap = element('div'); const keyId = `explore-${id}-letter`;
            keyWrap.append(element('label', { htmlFor: keyId, className: 'block text-sm font-semibold' }, 'Huruf'));
            const select = element('select', { id: keyId, required: true, className: 'mt-1 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm' }); select.dataset.field = 'content_key';
            'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('').forEach((letter) => {
                const option = element('option', { value: `huruf-${letter.toLowerCase()}` }, `Huruf ${letter}`);
                if (String(data.content_key ?? '').replace(/^huruf-/, '').toUpperCase() === letter) option.selected = true;
                select.append(option);
            }); keyWrap.append(select); top.append(keyWrap);
            field(top, 'Urutan', 'sort_order', data.sort_order ?? container.children.length + 1, { number: true }); categoryField(top, data.explore_category_id);
            field(card, 'Judul materi', 'title', data.title ?? '', { required: true, max: 180 });
            field(card, 'Petunjuk', 'instruction', data.instruction ?? '', { multiline: true, required: true, wide: true, max: 20000 });
            field(card, 'Contoh teks (opsional)', 'example_text', data.example_text ?? '', { max: 255 });
        } else {
            const top = element('div', { className: 'grid gap-4 sm:grid-cols-2' }); card.append(top);
            field(top, 'Kunci item', 'content_key', data.content_key ?? `keterampilan-${container.children.length + 1}`, { required: true, max: 100 });
            field(top, 'Urutan', 'sort_order', data.sort_order ?? container.children.length + 1, { number: true }); categoryField(top, data.explore_category_id);
            field(card, 'Nama keterampilan', 'title', data.title ?? '', { required: true, max: 180 });
            field(card, 'Deskripsi', 'description', data.description ?? '', { multiline: true, rows: 2, required: true, wide: true, max: 4000 });
            field(card, 'Tujuan pembelajaran (opsional)', 'learning_objective', data.learning_objective ?? '', { multiline: true, rows: 2, wide: true, max: 2000 });
            field(card, 'Panduan (opsional)', 'instruction', data.instruction ?? '', { multiline: true, rows: 3, wide: true, max: 8000 });
            field(card, 'Kriteria pembelajaran', 'mastery_criteria', data.mastery_criteria ?? '', { multiline: true, rows: 2, required: true, wide: true, max: 2000 });
        }
        container.append(card);
    }

    function collect() {
        return [...container.querySelectorAll('[data-editor-item]')].map((card) => {
            const result = {};
            card.querySelectorAll('[data-field]').forEach((input) => {
                const value = input.value.trim();
                result[input.dataset.field] = input.dataset.field === 'explore_category_id' ? (value ? Number(value) : null)
                    : input.dataset.field === 'sort_order' ? Number(value || 0) : (value || null);
            });
            if (type === 'quiz') result.options = [...card.querySelectorAll('[data-option-list] [data-option-field="option_key"]')].map((keyInput) => {
                const owner = keyInput.closest('.grid');
                return {
                    option_key: keyInput.value.trim(),
                    label: owner?.querySelector('[data-option-field="label"]')?.value.trim() ?? '',
                    is_correct: owner?.querySelector('[data-option-correct]')?.checked ?? false,
                    sort_order: [...(keyInput.closest('[data-option-list]')?.children ?? [])].indexOf(owner) + 1,
                };
            });
            return result;
        });
    }

    function validateClient() {
        for (const card of container.querySelectorAll('[data-editor-item]')) {
            const invalid = card.querySelector('input:invalid,textarea:invalid,select:invalid');
            if (invalid) { invalid.reportValidity(); return false; }
            if (type === 'quiz') {
                const options = card.querySelectorAll('[data-option-field="option_key"]');
                if (options.length < 2) { notice(editor, 'Setiap soal membutuhkan sedikitnya dua pilihan.', 'error'); return false; }
                if (card.querySelectorAll('[data-option-correct]:checked').length !== 1) { notice(editor, 'Pilih tepat satu jawaban benar untuk setiap soal.', 'error'); return false; }
            }
        }
        return true;
    }

    async function sync() {
        if (!validateClient()) throw new Error('Periksa kembali materi yang belum lengkap.');
        const key = type === 'quiz' ? 'questions' : (type === 'semaphore' ? 'lessons' : 'items');
        return request(editor.dataset.syncUrl, 'PUT', { [key]: collect() });
    }

    initial.forEach(addCard);
    if (initial.length === 0) addCard();
    editor.querySelector('[data-editor-add]')?.addEventListener('click', () => addCard());
    container.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove-item]');
        if (remove) { remove.closest('[data-editor-item]')?.remove(); return; }
        if (event.target.closest('[data-add-option]')) {
            const card = event.target.closest('[data-editor-item]');
            const list = card.querySelector('[data-option-list]');
            list.append(buildOption({}, card.dataset.optionGroup, list.children.length));
        } else if (event.target.closest('[data-remove-option]')) {
            event.target.closest('[data-remove-option]').closest('.grid')?.remove();
        }
    });

    const metaForm = editor.querySelector('form[data-explore-api]');
    async function saveMetadata() {
        if (metaForm) await request(metaForm.action, 'PATCH', formData(metaForm));
    }
    editor.querySelector('[data-editor-save]')?.addEventListener('click', async () => {
        try { await sync(); notice(editor, 'Materi draft berhasil disimpan.'); }
        catch (error) { notice(editor, error.message, 'error'); }
    });
    editor.querySelector('[data-editor-preview]')?.addEventListener('click', async () => {
        try {
            await saveMetadata(); await sync();
            const preview = await request(editor.dataset.previewUrl, 'GET');
            const body = editor.querySelector('[data-preview-body]'); body.replaceChildren();
            const releaseTitle = element('h3', { className: 'font-semibold' }, preview.release.title);
            body.append(releaseTitle);
            const entries = type === 'quiz' ? preview.quiz_questions : (type === 'semaphore' ? preview.semaphore_lessons : preview.checklist_items);
            if (!entries.length) body.append(element('p', { className: 'text-sm text-ink-soft' }, 'Belum ada materi pada draft ini.'));
            entries.forEach((entry, index) => {
                const card = element('article', { className: 'rounded-xl border border-slate-200 p-4' });
                const title = type === 'quiz' ? entry.prompt : entry.title;
                card.append(element('p', { className: 'text-xs font-bold uppercase tracking-wide text-brand-deep' }, `${index + 1}. ${entry.content_key}`));
                card.append(element('h3', { className: 'mt-1 font-semibold' }, title));
                const bodyText = type === 'quiz' ? entry.explanation : (type === 'semaphore' ? entry.instruction : entry.description);
                if (bodyText) card.append(element('p', { className: 'mt-2 whitespace-pre-line text-sm text-ink-soft' }, bodyText));
                if (type === 'semaphore' && entry.example_text) card.append(element('p', { className: 'mt-2 text-sm text-ink-soft' }, `Contoh: ${entry.example_text}`));
                if (type === 'checklist') {
                    if (entry.learning_objective) card.append(element('p', { className: 'mt-2 text-sm' }, `Tujuan: ${entry.learning_objective}`));
                    if (entry.instruction) card.append(element('p', { className: 'mt-2 whitespace-pre-line text-sm text-ink-soft' }, `Panduan: ${entry.instruction}`));
                    if (entry.mastery_criteria) card.append(element('p', { className: 'mt-2 text-sm' }, `Kriteria: ${entry.mastery_criteria}`));
                }
                if (type === 'quiz') {
                    const list = element('ul', { className: 'mt-3 space-y-1 text-sm' });
                    entry.options.forEach((option) => list.append(element('li', {}, `${option.label}${option.is_correct ? ' · jawaban benar (pratinjau admin)' : ''}`)));
                    card.append(list);
                }
                body.append(card);
            });
            editor.querySelector('[data-explore-preview-backdrop]').hidden = false;
            editor.querySelector('[data-explore-preview-backdrop]').classList.add('flex');
        } catch (error) { notice(editor, error.message, 'error'); }
    });
    editor.querySelectorAll('[data-preview-close]').forEach((button) => button.addEventListener('click', () => {
        const backdrop = editor.querySelector('[data-explore-preview-backdrop]'); backdrop.hidden = true; backdrop.classList.remove('flex');
    }));
    editor.querySelector('[data-editor-publish]')?.addEventListener('click', async () => {
        if (!window.confirm('Terbitkan snapshot ini? Published release akan terkunci dan tidak dapat diedit.')) return;
        try {
            await saveMetadata(); await sync();
            const result = await request(editor.dataset.publishUrl, 'POST', {});
            window.location.assign(`/admin/dashboard/explore/modules/${result.release.explore_module_id}?published=${encodeURIComponent(result.release.version)}`);
        } catch (error) { notice(editor, error.message, 'error'); }
    });
}
