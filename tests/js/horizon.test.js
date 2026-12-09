import test from 'node:test';
import assert from 'node:assert/strict';
import { validateHorizonMask, parseHorizonText, horizonText } from '../../resources/js/observing/horizon.js';
const point = (azimuthDeg, minAltitudeDeg) => ({ azimuthDeg, minAltitudeDeg });

test('mask canonicalizes order and 360 degrees to north without changing altitudes', () => {
    assert.deepEqual(validateHorizonMask([point(180, 10), point(360, -5)]), [point(0, -5), point(180, 10)]);
});
for (const [label, value] of [
    ['empty array', []], ['one point', [point(0, 1)]], ['too many points', Array.from({ length: 73 }, (_, i) => point(i, 1))],
    ['duplicate', [point(0, 1), point(0, 2)]], ['seam duplicate', [point(0, 1), point(360, 2)]],
    ['negative azimuth', [point(-1, 0), point(90, 2)]], ['beyond360', [point(361, 0), point(90, 2)]],
    ['above zenith', [point(0, 91), point(90, 2)]], ['below nadir', [point(0, -91), point(90, 2)]],
    ['unknown field', [{ ...point(0, 1), measured: true }, point(90, 2)]], ['numeric string', [point('0', 1), point(90, 2)]],
    ['boolean', [point(0, true), point(90, 2)]], ['nonfinite', [point(0, Infinity), point(90, 2)]], ['bad point', [null, point(90, 2)]],
]) test(`rejects malformed mask: ${label}`, () => assert.throws(() => validateHorizonMask(value)));

test('user-entered text round-trips, preserves negative altitude and refuses partial lines', () => {
    const mask = parseHorizonText('360, -5\n180, 20');
    assert.equal(horizonText(mask), '0, -5\n180, 20');
    assert.deepEqual(parseHorizonText(horizonText(mask)), mask);
    assert.equal(parseHorizonText('  '), null);
    for (const text of ['0,20\n90,', '0,1\n90,2,3', '0,1\n\n90,2', 'a,b', 'x'.repeat(8001)]) assert.throws(() => parseHorizonText(text));
});
