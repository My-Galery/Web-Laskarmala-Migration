import {
    checklistStorageKey,
    hasChecklistFromAnotherRelease,
    readChecklistProgress,
    resetChecklistProgress,
    writeChecklistProgress,
} from './checklist-progress.js';

export function initializeChecklist(root = document.querySelector('[data-checklist-app]')) {
    if (!root) return;
    const moduleId = root.dataset.moduleId;
    const releaseId = root.dataset.releaseId;
    const boxes = [...root.querySelectorAll('[data-checklist-item]')];
    const availableKeys = boxes.map((box) => box.value);
    const summary = root.querySelector('[data-checklist-summary]');
    const bar = root.querySelector('[data-checklist-bar]');
    const progressbar = root.querySelector('[data-checklist-progressbar]');
    const storageMessage = root.querySelector('[data-checklist-storage]');
    const versionNotice = root.querySelector('[data-checklist-version-notice]');
    let storage;
    let storageAvailable = true;

    try {
        storage = window.localStorage;
        storage.getItem(checklistStorageKey(moduleId, releaseId));
    } catch {
        storageAvailable = false;
    }

    const saved = readChecklistProgress(storageAvailable ? storage : null, moduleId, releaseId, availableKeys);
    let completed = new Set(saved.completed);
    let hasCorruptData = saved.status === 'corrupt';
    let storageWarning = saved.status;
    if (saved.status === 'unavailable') storageAvailable = false;

    if (versionNotice && hasChecklistFromAnotherRelease(storageAvailable ? storage : null, moduleId, releaseId)) {
        versionNotice.classList.remove('hidden');
    }

    function render() {
        boxes.forEach((box) => {
            box.checked = completed.has(box.value);
            const doneLabel = box.closest('[data-checklist-item-row]')?.querySelector('[data-checklist-done-label]');
            if (doneLabel) doneLabel.classList.toggle('hidden', !box.checked);
        });

        const total = boxes.length;
        const count = completed.size;
        const percent = total ? Math.round((count / total) * 100) : 0;
        if (summary) summary.textContent = `${count} dari ${total} keterampilan selesai (${percent}%).`;
        if (bar) bar.style.width = `${percent}%`;
        if (progressbar) {
            progressbar.setAttribute('aria-valuemax', String(total));
            progressbar.setAttribute('aria-valuenow', String(count));
        }

        root.querySelectorAll('[data-category-progress]').forEach((node) => {
            const group = node.dataset.categoryProgress;
            const groupBoxes = boxes.filter((box) => box.dataset.categoryKey === group);
            const groupCount = groupBoxes.filter((box) => completed.has(box.value)).length;
            node.textContent = `${groupCount} dari ${groupBoxes.length} selesai`;
        });

        if (storageMessage) {
            const messages = {
                unavailable: 'Penyimpanan browser tidak tersedia. Bacaan tetap bisa dibuka, tetapi progres hanya ada selama halaman ini terbuka.',
                corrupt: 'Data progres sebelumnya tidak terbaca. Kamu dapat mulai menandai ulang; data lama disimpan sebagai cadangan lokal saat perubahan pertama.',
                filtered: 'Sebagian data progres lama tidak cocok dengan materi versi ini dan tidak digunakan.',
                ready: 'Progres tersimpan di browser ini saja.',
            };
            storageMessage.textContent = messages[storageWarning] ?? messages.ready;
        }
    }

    boxes.forEach((box) => box.addEventListener('change', () => {
        if (box.checked) completed.add(box.value);
        else completed.delete(box.value);

        if (storageAvailable) {
            if (hasCorruptData) {
                try {
                    const original = storage.getItem(checklistStorageKey(moduleId, releaseId));
                    if (original !== null) storage.setItem(`${checklistStorageKey(moduleId, releaseId)}:invalid-backup`, original);
                    hasCorruptData = false;
                } catch {
                    storageAvailable = false;
                }
            }
            if (storageAvailable && !writeChecklistProgress(storage, moduleId, releaseId, [...completed])) {
                storageAvailable = false;
            }
            if (!storageAvailable) storageWarning = 'unavailable';
            else storageWarning = 'ready';
        } else {
            storageWarning = 'unavailable';
        }
        render();
    }));

    root.querySelector('[data-checklist-reset]')?.addEventListener('click', () => {
        if (!window.confirm('Hapus tanda selesai untuk materi versi ini? Progres versi lain tidak akan dihapus.')) return;
        const removed = resetChecklistProgress(storageAvailable ? storage : null, moduleId, releaseId, true);
        completed.clear();
        storageWarning = removed ? 'ready' : 'unavailable';
        render();
    });

    render();
}

initializeChecklist();
