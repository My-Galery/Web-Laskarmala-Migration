export const exploreProgressKey = 'pramuka49:explore:activity:v1';

export const achievementDefinitions = [
    { id: 'quiz-first', title: 'Langkah Pertama', description: 'Langkah awal belajar kepramukaanmu tercatat.', requirement: 'Selesaikan satu kuis; hasilnya dihitung oleh server.', kind: 'quiz', icon: '✓' },
    { id: 'semaphore-three', title: 'Pengamat Semaphore', description: 'Kecermatanmu mengenali isyarat bendera terasah.', requirement: 'Jawab benar tiga huruf Semaphore yang berbeda; jawaban diperiksa server.', kind: 'semaphore', icon: '⚑' },
    { id: 'daily-three', title: 'Konsisten Belajar', description: 'Konsistensi belajarmu tercatat selama beberapa hari.', requirement: 'Selesaikan Tantangan Hari Ini dengan hasil server terverifikasi pada tiga tanggal Jakarta yang berbeda.', kind: 'daily', icon: '◷' },
];

export function emptyExploreProgress() {
    return { schema: 1, quizzes: [], semaphore: [], checklist: [], verifiedDays: [], localDays: [] };
}

export function readExploreProgress(storage) {
    if (!storage) return { data: emptyExploreProgress(), status: 'unavailable' };
    let raw;
    try {
        raw = storage.getItem(exploreProgressKey);
    } catch {
        return { data: emptyExploreProgress(), status: 'unavailable' };
    }
    if (raw === null) return { data: emptyExploreProgress(), status: 'ready' };
    try {
        const value = JSON.parse(raw);
        const arrays = ['quizzes', 'semaphore', 'checklist', 'verifiedDays', 'localDays'];
        if (!value || value.schema !== 1 || arrays.some((key) => !Array.isArray(value[key]) || value[key].some((item) => typeof item !== 'string' || item.length > 160))) {
            return { data: emptyExploreProgress(), status: 'corrupt' };
        }
        return { data: Object.fromEntries([['schema', 1], ...arrays.map((key) => [key, [...new Set(value[key])]])]), status: 'ready' };
    } catch {
        return { data: emptyExploreProgress(), status: 'corrupt' };
    }
}

export function recordExploreEvent(storage, event) {
    const state = readExploreProgress(storage);
    if (state.status === 'unavailable') return false;
    const data = state.data;
    if (state.status === 'corrupt') {
        try {
            const old = storage.getItem(exploreProgressKey);
            if (old !== null) storage.setItem(`${exploreProgressKey}:invalid-backup`, old);
        } catch { return false; }
    }
    if (event.type === 'quiz' && Number.isSafeInteger(event.releaseId) && event.releaseId > 0) data.quizzes.push(String(event.releaseId));
    else if (event.type === 'semaphore' && Number.isSafeInteger(event.releaseId) && event.releaseId > 0 && /^[A-Z]$/.test(event.letter ?? '') && event.correct === true) data.semaphore.push(`${event.releaseId}:${event.letter}`);
    else if (event.type === 'checklist' && Number.isSafeInteger(event.moduleId) && event.moduleId > 0 && Number.isSafeInteger(event.releaseId) && event.releaseId > 0 && /^[a-z0-9-]{1,120}$/.test(event.contentKey ?? '')) data.checklist.push(`${event.moduleId}:${event.releaseId}:${event.contentKey}`);
    else return false;
    if (event.dailyDate && /^\d{4}-\d{2}-\d{2}$/.test(event.dailyDate)) data.verifiedDays.push(event.dailyDate);
    if (event.localDailyDate && /^\d{4}-\d{2}-\d{2}$/.test(event.localDailyDate)) data.localDays.push(event.localDailyDate);
    for (const key of ['quizzes', 'semaphore', 'checklist', 'verifiedDays', 'localDays']) data[key] = [...new Set(data[key])];
    try { storage.setItem(exploreProgressKey, JSON.stringify(data)); return true; } catch { return false; }
}

export function recordVerifiedExploreEvent(storage, event) {
    const before = earnedAchievements(readExploreProgress(storage).data);
    if (!recordExploreEvent(storage, event)) return [];
    const after = earnedAchievements(readExploreProgress(storage).data);
    return achievementDefinitions.filter((badge) => !before.has(badge.id) && after.has(badge.id));
}

export function earnedAchievements(data) {
    const semaphoreLetters = new Set(data.semaphore.map((entry) => entry.split(':').slice(1).join(':')));
    return new Set(achievementDefinitions.filter((badge) => ({
        quiz: data.quizzes.length >= 1,
        semaphore: semaphoreLetters.size >= 3,
        daily: new Set(data.verifiedDays).size >= 3,
    })[badge.kind]).map((badge) => badge.id));
}

export function resetExploreProgress(storage, confirmed) {
    if (!confirmed || !storage) return false;
    try {
        if (typeof storage.removeItem !== 'function') return false;
        storage.removeItem(exploreProgressKey);
        storage.removeItem(`${exploreProgressKey}:invalid-backup`);
        return true;
    } catch { return false; }
}
