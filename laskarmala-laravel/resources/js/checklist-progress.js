export function checklistStorageKey(moduleId, releaseId) {
    return `pramuka49:explore:checklist:v1:${moduleId}:${releaseId}`;
}

export function readChecklistProgress(storage, moduleId, releaseId, availableKeys) {
    if (!storage) return { completed: [], status: 'unavailable' };
    const key = checklistStorageKey(moduleId, releaseId);

    let raw;
    try {
        raw = storage.getItem(key);
    } catch {
        return { completed: [], status: 'unavailable' };
    }
    if (raw === null) return { completed: [], status: 'ready' };

    try {
        const saved = JSON.parse(raw);
        if (!saved || saved.schema !== 1 || String(saved.moduleId) !== String(moduleId)
            || String(saved.releaseId) !== String(releaseId) || !Array.isArray(saved.completed)
            || saved.completed.some((item) => typeof item !== 'string')) {
            return { completed: [], status: 'corrupt' };
        }
        const available = new Set(availableKeys);
        const completed = [...new Set(saved.completed.filter((item) => available.has(item)))];
        return { completed, status: completed.length === saved.completed.length ? 'ready' : 'filtered' };
    } catch {
        return { completed: [], status: 'corrupt' };
    }
}

export function writeChecklistProgress(storage, moduleId, releaseId, completed) {
    if (!storage) return false;
    try {
        storage.setItem(checklistStorageKey(moduleId, releaseId), JSON.stringify({
            schema: 1,
            moduleId: String(moduleId),
            releaseId: String(releaseId),
            completed: [...new Set(completed)],
        }));
        return true;
    } catch {
        return false;
    }
}

export function hasChecklistFromAnotherRelease(storage, moduleId, currentReleaseId) {
    if (!storage) return false;
    const prefix = `pramuka49:explore:checklist:v1:${moduleId}:`;
    try {
        for (let index = 0; index < storage.length; index += 1) {
            const key = storage.key(index);
            const releaseId = key?.startsWith(prefix) ? key.slice(prefix.length) : '';
            if (/^\d+$/.test(releaseId) && releaseId !== String(currentReleaseId)) return true;
        }
    } catch {
        return false;
    }
    return false;
}

export function resetChecklistProgress(storage, moduleId, releaseId, confirmed) {
    if (!confirmed || !storage) return false;
    try {
        storage.removeItem(checklistStorageKey(moduleId, releaseId));
        return true;
    } catch {
        return false;
    }
}
