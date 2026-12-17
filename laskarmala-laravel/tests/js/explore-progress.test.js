import test from 'node:test';
import assert from 'node:assert/strict';
import { achievementDefinitions, emptyExploreProgress, earnedAchievements, exploreProgressKey, readExploreProgress, recordExploreEvent, recordVerifiedExploreEvent, resetExploreProgress } from '../../resources/js/explore-progress.js';

class MemoryStorage {
    values = new Map();
    get length() { return this.values.size; }
    getItem(key) { return this.values.get(key) ?? null; }
    setItem(key, value) { this.values.set(key, String(value)); }
    removeItem(key) { this.values.delete(key); }
    key(index) { return [...this.values.keys()][index] ?? null; }
}

test('keeps legacy checklist progress readable without using it to open an achievement', () => {
    const storage = new MemoryStorage();
    assert.equal(recordExploreEvent(storage, { type: 'quiz', releaseId: 8 }), true);
    assert.equal(earnedAchievements(readExploreProgress(storage).data).has('quiz-first'), true);
    assert.equal(recordExploreEvent(storage, { type: 'semaphore', releaseId: 4, letter: 'A', correct: false }), false);
    ['A', 'B', 'C'].forEach((letter) => recordExploreEvent(storage, { type: 'semaphore', releaseId: 4, letter, correct: true }));
    assert.equal(earnedAchievements(readExploreProgress(storage).data).has('semaphore-three'), true);
    ['simpul', 'ikatan', 'peta'].forEach((contentKey) => recordExploreEvent(storage, { type: 'checklist', moduleId: 3, releaseId: 9, contentKey }));
    const saved = readExploreProgress(storage).data;
    assert.equal(saved.checklist.length, 3);
    assert.equal(achievementDefinitions.some((badge) => badge.id === 'checklist-three'), false);
    assert.equal(earnedAchievements(saved).has('checklist-three'), false);
    assert.equal(earnedAchievements({ ...emptyExploreProgress(), localDays: ['2026-12-01', '2026-12-02', '2026-12-03'] }).has('daily-three'), false);
});

test('returns newly opened badges once, and only after verified activity reaches a threshold', () => {
    const storage = new MemoryStorage();
    const quizEvent = { type: 'quiz', releaseId: 8 };
    assert.deepEqual(recordVerifiedExploreEvent(storage, quizEvent).map((badge) => badge.id), ['quiz-first']);
    assert.deepEqual(recordVerifiedExploreEvent(storage, quizEvent), []);
    assert.deepEqual(recordVerifiedExploreEvent(storage, { type: 'semaphore', releaseId: 4, letter: 'A', correct: false }), []);
    assert.deepEqual(recordVerifiedExploreEvent(storage, { type: 'semaphore', releaseId: 4, letter: 'A', correct: true }), []);
    assert.deepEqual(recordVerifiedExploreEvent(storage, { type: 'semaphore', releaseId: 4, letter: 'B', correct: true }), []);
    assert.deepEqual(recordVerifiedExploreEvent(storage, { type: 'semaphore', releaseId: 4, letter: 'C', correct: true }).map((badge) => badge.id), ['semaphore-three']);
    assert.deepEqual(recordVerifiedExploreEvent(storage, { type: 'semaphore', releaseId: 4, letter: 'C', correct: true }), []);
});

test('achievement entries include a description, requirement, and icon', () => {
    assert.equal(achievementDefinitions.length, 3);
    achievementDefinitions.forEach((badge) => {
        assert.ok(badge.description.length > 0);
        assert.ok(badge.requirement.length > 0);
        assert.ok(badge.icon.length > 0);
    });
});

test('daily verified badge requires three distinct server-result dates and invalid storage is preserved', () => {
    const storage = new MemoryStorage();
    ['2026-12-01', '2026-12-01', '2026-12-03'].forEach((dailyDate, index) => recordExploreEvent(storage, { type: 'quiz', releaseId: index + 1, dailyDate }));
    assert.equal(earnedAchievements(readExploreProgress(storage).data).has('daily-three'), false);
    recordExploreEvent(storage, { type: 'quiz', releaseId: 4, dailyDate: '2026-12-05' });
    assert.equal(earnedAchievements(readExploreProgress(storage).data).has('daily-three'), true);
    storage.setItem(exploreProgressKey, '{bad');
    assert.equal(readExploreProgress(storage).status, 'corrupt');
    assert.equal(recordExploreEvent(storage, { type: 'quiz', releaseId: 7 }), true);
    assert.equal(storage.getItem(`${exploreProgressKey}:invalid-backup`), '{bad');
});

test('blocked storage and reset without confirmation fail without throwing', () => {
    const blocked = { getItem() { throw Error(); }, setItem() { throw Error(); }, removeItem() { throw Error(); } };
    assert.equal(readExploreProgress(blocked).status, 'unavailable');
    assert.equal(recordExploreEvent(blocked, { type: 'quiz', releaseId: 1 }), false);
    assert.equal(resetExploreProgress(blocked, true), false);
    const storage = new MemoryStorage();
    storage.setItem(exploreProgressKey, JSON.stringify(emptyExploreProgress()));
    storage.setItem(`${exploreProgressKey}:invalid-backup`, '{bad');
    storage.setItem('pramuka49:explore:checklist:v1:1:2', '{}');
    storage.setItem('morse-notif', '1');
    assert.equal(resetExploreProgress(storage, false), false);
    assert.equal(storage.length, 4);
    assert.equal(resetExploreProgress(storage, true), true);
    assert.equal(storage.getItem(exploreProgressKey), null);
    assert.equal(storage.getItem(`${exploreProgressKey}:invalid-backup`), null);
    assert.equal(storage.getItem('pramuka49:explore:checklist:v1:1:2'), '{}');
    assert.equal(storage.getItem('morse-notif'), '1');
    assert.equal(achievementDefinitions.length, 3);
});
