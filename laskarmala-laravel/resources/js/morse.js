export const MORSE = Object.freeze({
    A: '.-', B: '-...', C: '-.-.', D: '-..', E: '.', F: '..-.', G: '--.', H: '....', I: '..', J: '.---', K: '-.-', L: '.-..', M: '--',
    N: '-.', O: '---', P: '.--.', Q: '--.-', R: '.-.', S: '...', T: '-', U: '..-', V: '...-', W: '.--', X: '-..-', Y: '-.--', Z: '--..',
    '0': '-----', '1': '.----', '2': '..---', '3': '...--', '4': '....-', '5': '.....', '6': '-....', '7': '--...', '8': '---..', '9': '----.',
    '.': '.-.-.-', ',': '--..--', '?': '..--..', "'": '.----.', '!': '-.-.--', '/': '-..-.', '(': '-.--.', ')': '-.--.-', '&': '.-...',
    ':': '---...', ';': '-.-.-.', '=': '-...-', '+': '.-.-.', '-': '-....-', _: '..--.-', '"': '.-..-.', $: '...-..-', '@': '.--.-.',
});

const REVERSE_MORSE = Object.freeze(Object.fromEntries(Object.entries(MORSE).map(([character, code]) => [code, character])));

export function textToMorse(input) {
    const unsupported = new Set();
    const words = String(input ?? '').toUpperCase().trim().split(/\s+/u).filter(Boolean);
    const encoded = words.map((word) => [...word]
        .filter((character) => {
            if (MORSE[character]) return true;
            unsupported.add(character);
            return false;
        })
        .map((character) => MORSE[character])
        .join(' '))
        .filter(Boolean);

    return { output: encoded.join(' / '), unsupported: [...unsupported] };
}

export function morseToText(input) {
    const normalized = String(input ?? '').replace(/[·•]/gu, '.').replace(/[–—−]/gu, '-').trim();
    if (!normalized) return { output: '', invalid: [] };

    const invalid = [];
    const words = normalized.split(/\s*\/\s*|\s{3,}/u).map((word) => word.trim()).filter(Boolean);
    const decoded = words.map((word) => word.split(/\s+/u).filter(Boolean).map((code) => {
        const character = REVERSE_MORSE[code];
        if (character) return character;
        invalid.push(code);
        return '?';
    }).join('')).filter(Boolean);

    return { output: decoded.join(' '), invalid: [...new Set(invalid)] };
}
