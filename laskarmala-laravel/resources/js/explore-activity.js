import { achievementDefinitions, earnedAchievements, readExploreProgress, recordVerifiedExploreEvent, resetExploreProgress } from './explore-progress.js';

function localStorageOrNull() {
    try { const storage = window.localStorage; storage.getItem('pramuka49:explore:activity:v1'); return storage; } catch { return null; }
}

const storage = typeof window !== 'undefined' ? localStorageOrNull() : null;

function showAchievementToast(badges) {
    if (!badges.length) return;
    document.querySelector('[data-achievement-toast]')?.remove();

    const toast = document.createElement('section');
    toast.dataset.achievementToast = '';
    toast.className = 'fixed bottom-4 right-4 z-50 max-h-[70vh] w-[calc(100vw-2rem)] max-w-sm overflow-y-auto rounded-2xl border border-brand-deep/20 bg-white p-5 shadow-xl';
    toast.setAttribute('role', 'status');
    toast.setAttribute('aria-live', 'polite');
    toast.setAttribute('aria-atomic', 'true');

    const top = document.createElement('div');
    top.className = 'flex items-start justify-between gap-4';
    const heading = document.createElement('h2');
    heading.className = 'font-display text-lg font-semibold text-brand-deep';
    heading.textContent = badges.length === 1 ? 'Pencapaian baru terbuka!' : `${badges.length} pencapaian baru terbuka!`;
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'grid h-8 w-8 shrink-0 place-items-center rounded-full text-ink-soft hover:bg-surface';
    close.setAttribute('aria-label', 'Tutup notifikasi pencapaian');
    close.textContent = '×';
    close.addEventListener('click', () => toast.remove());
    top.append(heading, close);
    toast.append(top);

    const list = document.createElement('ul');
    list.className = 'mt-4 space-y-3';
    badges.forEach((badge) => {
        const item = document.createElement('li');
        item.className = 'flex items-start gap-3';
        const icon = document.createElement('span');
        icon.className = 'grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-tint text-lg font-bold text-brand-deep';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = badge.icon;
        const details = document.createElement('div');
        const name = document.createElement('p');
        name.className = 'font-semibold text-ink';
        name.textContent = badge.title;
        const description = document.createElement('p');
        description.className = 'mt-1 text-sm leading-5 text-ink-soft';
        description.textContent = badge.description;
        details.append(name, description);
        item.append(icon, details);
        list.append(item);
    });
    toast.append(list);

    const link = document.createElement('a');
    link.href = '/jelajahi/pencapaian';
    link.className = 'btn btn-primary mt-4 inline-flex';
    link.textContent = 'Lihat pencapaian';
    toast.append(link);
    document.body.append(toast);
    window.setTimeout(() => toast.remove(), 12000);
}

function recordVerifiedActivity(event) {
    showAchievementToast(recordVerifiedExploreEvent(storage, event));
}

const quizResult = document.querySelector('[data-explore-quiz-result]');
if (quizResult) recordVerifiedActivity({ type: 'quiz', releaseId: Number(quizResult.dataset.releaseId), dailyDate: quizResult.dataset.dailyDate || undefined });

const semaphoreResult = document.querySelector('[data-explore-semaphore-result]');
if (semaphoreResult) recordVerifiedActivity({ type: 'semaphore', releaseId: Number(semaphoreResult.dataset.releaseId), letter: semaphoreResult.dataset.letter, correct: semaphoreResult.dataset.correct === 'true', dailyDate: semaphoreResult.dataset.dailyDate || undefined });


const challenge = document.querySelector('[data-daily-challenge]');
if (challenge) {
    const progress = readExploreProgress(storage);
    const state = progress.data;
    const verified = challenge.querySelector('[data-challenge-verified]');
    const storageNote = challenge.querySelector('[data-challenge-storage]');
    if (storageNote && progress.status === 'unavailable') {
        storageNote.textContent = 'Penyimpanan browser tidak tersedia; tantangan tetap dapat dikerjakan, tetapi status selesai tidak dapat disimpan.';
        storageNote.classList.remove('hidden');
    }
    if (state.verifiedDays.includes(challenge.dataset.challengeDate) && verified) verified.classList.remove('hidden');
}

const achievementRoot = document.querySelector('[data-explore-achievements]');
if (achievementRoot) {
    const status = readExploreProgress(storage);
    const note = achievementRoot.querySelector('[data-achievement-storage]');
    if (note && status.status === 'unavailable') note.textContent = 'Penyimpanan browser tidak tersedia. Halaman tetap dapat dibaca, tetapi catatan pencapaian tidak dapat disimpan.';
    if (note && status.status === 'corrupt') note.textContent = 'Data pencapaian sebelumnya tidak terbaca. Data lama dipertahankan; catatan baru dapat mulai tersimpan setelah aktivitas berikutnya.';
    const earned = earnedAchievements(status.data);
    const list = achievementRoot.querySelector('[data-achievement-list]');
    if (list) list.replaceChildren(...achievementDefinitions.map((badge) => {
        const article = document.createElement('article');
        article.className = 'rounded-2xl border border-slate-200 bg-white p-6 shadow-sm';
        const icon = document.createElement('span');
        icon.className = 'grid h-12 w-12 place-items-center rounded-full bg-brand-tint text-2xl font-bold text-brand-deep';
        icon.setAttribute('aria-hidden', 'true'); icon.textContent = badge.icon;
        const stateLabel = document.createElement('p');
        stateLabel.className = 'text-xs font-bold uppercase tracking-[0.18em] text-brand-deep';
        stateLabel.textContent = earned.has(badge.id) ? 'Terbuka · catatan lokal' : 'Terkunci';
        const title = document.createElement('h2'); title.className = 'font-display mt-3 text-xl font-medium'; title.textContent = badge.title;
        const description = document.createElement('p'); description.className = 'mt-2 text-sm leading-6 text-ink-soft'; description.textContent = badge.description;
        const requirement = document.createElement('p'); requirement.className = 'mt-3 text-sm leading-6 text-ink-soft';
        const requirementLabel = document.createElement('strong'); requirementLabel.textContent = 'Syarat: ';
        requirement.append(requirementLabel, document.createTextNode(badge.requirement));
        article.append(icon, stateLabel, title, description, requirement); return article;
    }));
    achievementRoot.querySelector('[data-explore-progress-reset]')?.addEventListener('click', () => {
        if (!window.confirm('Hapus progres dan pencapaian Explore yang tersimpan di browser/perangkat ini? Pencapaian yang tersedia di website tidak akan dihapus.')) return;
        const ok = resetExploreProgress(storage, true);
        if (note) note.textContent = ok ? 'Catatan Explore di browser ini sudah diatur ulang.' : 'Penyimpanan browser tidak tersedia; catatan tidak dapat diatur ulang.';
        if (ok) window.location.reload();
    });
}
