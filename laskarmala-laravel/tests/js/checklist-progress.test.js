import test from 'node:test';
import assert from 'node:assert/strict';
import {
    checklistStorageKey,
    hasChecklistFromAnotherRelease,
    readChecklistProgress,
    resetChecklistProgress,
    writeChecklistProgress,
} from '../../resources/js/checklist-progress.js';

class MemoryStorage {
    values = new Map();
    get length() { return this.values.size; }
    getItem(key) { return this.values.get(key) ?? null; }
    setItem(key, value) { this.values.set(key, String(value)); }
    removeItem(key) { this.values.delete(key); }
    key(index) { return [...this.values.keys()][index] ?? null; }
}

test('saves and reloads valid progress scoped to a module and published release', () => {
    const storage = new MemoryStorage();
    assert.equal(writeChecklistProgress(storage, 4, 8, ['morse-dasar']), true);
    assert.deepEqual(readChecklistProgress(storage, 4, 8, ['morse-dasar', 'semaphore-dasar']), {
        completed: ['morse-dasar'], status: 'ready',
    });
    assert.deepEqual(readChecklistProgress(storage, 4, 9, ['morse-dasar']), { completed: [], status: 'ready' });
});

test('validates corrupt and mismatched storage and filters unknown content keys', () => {
    const storage = new MemoryStorage();
    storage.setItem(checklistStorageKey(4, 8), '{broken');
    assert.equal(readChecklistProgress(storage, 4, 8, ['morse-dasar']).status, 'corrupt');
    storage.setItem(checklistStorageKey(4, 9), JSON.stringify({ schema: 1, moduleId: '99', releaseId: '9', completed: ['morse-dasar'] }));
    assert.equal(readChecklistProgress(storage, 4, 9, ['morse-dasar']).status, 'corrupt');
    storage.setItem(checklistStorageKey(4, 10), JSON.stringify({ schema: 1, moduleId: '4', releaseId: '10', completed: ['morse-dasar', 'removed-item'] }));
    assert.deepEqual(readChecklistProgress(storage, 4, 10, ['morse-dasar']), { completed: ['morse-dasar'], status: 'filtered' });
});

test('notices older release progress without mixing or removing it', () => {
    const storage = new MemoryStorage();
    writeChecklistProgress(storage, 4, 8, ['morse-dasar']);
    assert.equal(hasChecklistFromAnotherRelease(storage, 4, 9), true);
    assert.equal(hasChecklistFromAnotherRelease(storage, 4, 8), false);
    assert.deepEqual(readChecklistProgress(storage, 4, 9, ['morse-dasar']), { completed: [], status: 'ready' });
    assert.equal(storage.getItem(checklistStorageKey(4, 8)) !== null, true);
});

test('reset requires confirmation and only removes the requested release', () => {
    const storage = new MemoryStorage();
    writeChecklistProgress(storage, 4, 8, ['morse-dasar']);
    writeChecklistProgress(storage, 4, 9, ['pionering-dasar']);
    assert.equal(resetChecklistProgress(storage, 4, 9, false), false);
    assert.notEqual(storage.getItem(checklistStorageKey(4, 9)), null);
    assert.equal(resetChecklistProgress(storage, 4, 9, true), true);
    assert.equal(storage.getItem(checklistStorageKey(4, 9)), null);
    assert.notEqual(storage.getItem(checklistStorageKey(4, 8)), null);
});

test('handles blocked storage without throwing', () => {
    const blocked = {
        getItem() { throw new Error('blocked'); },
        setItem() { throw new Error('blocked'); },
        removeItem() { throw new Error('blocked'); },
    };
    assert.equal(readChecklistProgress(blocked, 1, 1, []).status, 'unavailable');
    assert.equal(writeChecklistProgress(blocked, 1, 1, []), false);
    assert.equal(resetChecklistProgress(blocked, 1, 1, true), false);
    assert.equal(hasChecklistFromAnotherRelease(blocked, 1, 1), false);
    assert.equal(readChecklistProgress(null, 1, 1, []).status, 'unavailable');
});
