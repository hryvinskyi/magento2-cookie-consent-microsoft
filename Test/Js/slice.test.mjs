/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The slices the server prints, as the shared slice vectors pin them, handed to the real part in its isolating
 * loader: the part accepts every one and logs nothing. A slice that uses a tag gets one registered signal whose
 * default reaches that tag's queue, each consent key following the category the slice maps it to; a slice that uses
 * neither tag registers nothing and adds nothing to the window.
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { describe, it } from 'node:test';
import { consentView, fixedReader, POLICY, recordingLogger, recordingRegistry } from './fakes/extension.mjs';
import { loadPart } from './load-part.mjs';

const VECTORS = new URL('../_vectors/slice.json', import.meta.url);

/** The categories a visitor has allowed when the default is told */
const ALLOWED = Object.freeze(['necessary', 'statistics']);

/**
 * @typedef {object} SliceCase
 * @property {string} name
 * @property {Readonly<Record<string, unknown>>} slice
 */

/**
 * @param {unknown} value
 * @returns {value is Readonly<Record<string, unknown>>}
 */
function isRecord(value) {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

/**
 * The cases of the vector file, each with its name and its slice
 *
 * @returns {SliceCase[]}
 */
function sliceCases() {
    /** @type {unknown} */
    const vectors = JSON.parse(readFileSync(VECTORS, 'utf8'));
    assert.ok(isRecord(vectors), 'the slice vectors are an object');
    const cases = vectors['cases'];
    assert.ok(Array.isArray(cases) && cases.length > 0, 'the slice vectors hold cases');

    return cases.map(function (/** @type {unknown} */ entry) {
        assert.ok(isRecord(entry), 'a slice vector is an object');
        const name = entry['name'];
        const slice = entry['slice'];
        assert.ok(typeof name === 'string', 'a slice vector has a name');
        assert.ok(isRecord(slice), 'a slice vector has a slice');

        return { name: name, slice: slice };
    });
}

/**
 * Whether the part grants a consent key of the slice when only the necessary and the statistics categories are allowed
 *
 * @param {Readonly<Record<string, unknown>>} slice
 * @param {string} key
 * @returns {'granted' | 'denied'}
 */
function expectedState(slice, key) {
    const mapping = slice['mapping'];
    assert.ok(isRecord(mapping), 'the slice has a mapping');
    const code = mapping[key];
    assert.ok(typeof code === 'string');

    return ALLOWED.includes(code) ? 'granted' : 'denied';
}

/**
 * A value copied out of the part's realm, so it compares with plain values
 *
 * @param {unknown} value
 * @returns {unknown}
 */
function plain(value) {
    /** @type {unknown} */
    const copy = JSON.parse(JSON.stringify(value));

    return copy;
}

describe('the slices the server prints', function () {
    sliceCases().forEach(function (entry) {
        it('are accepted by the part: ' + entry.name, function () {
            const logger = recordingLogger();
            const registry = recordingRegistry();
            /** @type {Record<string, unknown>} */
            const win = {};

            loadPart('signal-microsoft')({
                settings: entry.slice,
                signals: registry,
                consent: fixedReader(consentView(['necessary'], false)),
                policy: POLICY,
                logger: logger,
                win: win,
                doc: {}
            });

            assert.deepEqual(logger.lines, [], 'the part logs nothing');
            const uet = entry.slice['uet'] === true;
            const clarity = entry.slice['clarity'] === true;
            if (!uet && !clarity) {
                assert.equal(registry.registered.length, 0, 'a store that uses neither tag registers nothing');
                assert.deepEqual(Object.keys(win), [], 'and adds nothing to the window');

                return;
            }
            assert.equal(registry.registered.length, 1, 'the part registers its signal');

            const signal = registry.registered[0];
            assert.ok(signal !== undefined);
            signal.onDefault(consentView(ALLOWED, false));

            assert.deepEqual(
                Object.keys(win).sort(),
                [uet ? 'uetq' : '', clarity ? 'clarity' : ''].filter(Boolean).sort(),
                'the queues of the tags in use are the only things added to the window'
            );
            if (uet) {
                assert.deepEqual(
                    plain(win['uetq']),
                    ['consent', 'default', { ad_storage: expectedState(entry.slice, 'ad_storage') }],
                    'UET is told the default'
                );
            }
            if (clarity) {
                const stub = win['clarity'];
                assert.equal(typeof stub, 'function');
                /** @type {unknown} */
                const queue = Reflect.get(Object(stub), 'q');
                assert.ok(Array.isArray(queue), 'clarity.q is an array');
                assert.deepEqual(
                    plain(queue.map(function (/** @type {unknown} */ call) {
                        return Array.from(Object(call));
                    })),
                    [[
                        'consentv2',
                        {
                            ad_Storage: expectedState(entry.slice, 'ad_storage'),
                            analytics_Storage: expectedState(entry.slice, 'analytics_storage')
                        }
                    ]],
                    'Clarity is told the default'
                );
            }
            assert.deepEqual(logger.lines, [], 'telling the default logs nothing');
        });
    });
});
