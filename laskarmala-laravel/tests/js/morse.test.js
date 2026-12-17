import test from 'node:test';
import assert from 'node:assert/strict';
import { morseToText, textToMorse } from '../../resources/js/morse.js';

test('encodes uppercase and lowercase letters using international Morse', () => {
    assert.deepEqual(textToMorse('PrAmUkA'), { output: '.--. .-. .- -- ..- -.- .-', unsupported: [] });
});

test('encodes digits and preserves word boundaries', () => {
    assert.deepEqual(textToMorse('SOS 49'), { output: '... --- ... / ....- ----.', unsupported: [] });
});

test('encodes common international punctuation', () => {
    assert.deepEqual(textToMorse('.,?\'!/()&:;=+-_"$@'), {
        output: '.-.-.- --..-- ..--.. .----. -.-.-- -..-. -.--. -.--.- .-... ---... -.-.-. -...- .-.-. -....- ..--.- .-..-. ...-..- .--.-.',
        unsupported: [],
    });
});

test('skips unsupported text characters safely and reports them once', () => {
    assert.deepEqual(textToMorse('A é🙂 A'), { output: '.- / .-', unsupported: ['É', '🙂'] });
});

test('returns an empty result for empty or whitespace-only input', () => {
    assert.deepEqual(textToMorse('   '), { output: '', unsupported: [] });
    assert.deepEqual(morseToText('   '), { output: '', invalid: [] });
});

test('decodes letters, digits, and words separated by slash or three spaces', () => {
    assert.deepEqual(morseToText('... --- ... / ....- ----.'), { output: 'SOS 49', invalid: [] });
    assert.deepEqual(morseToText('.-   -...'), { output: 'A B', invalid: [] });
});

test('decodes supported punctuation and normalizes typographic dots and dashes', () => {
    const encoded = textToMorse('.,?\'!/()&:;=+-_"$@').output;
    assert.deepEqual(morseToText(encoded), { output: '.,?\'!/()&:;=+-_"$@', invalid: [] });
    assert.deepEqual(morseToText('·−'), { output: 'A', invalid: [] });
});

test('marks invalid Morse tokens as question marks without throwing', () => {
    assert.deepEqual(morseToText('.- ......... / -..-'), { output: 'A? X', invalid: ['.........'] });
});
