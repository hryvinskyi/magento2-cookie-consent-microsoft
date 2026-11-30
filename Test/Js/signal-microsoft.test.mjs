/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The Microsoft advertising and Clarity consent signal, loaded through the isolating loader with a fake window,
 * signal registry, consent reader and logger: what it queues for each tag at the default, at an update and at a
 * withdrawal, how each consent key follows the category it is mapped to, the two queue objects it may create, and
 * the settings it refuses.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { consentView, fixedReader, POLICY, recordingLogger, recordingRegistry } from './fakes/extension.mjs';
import { loadPart } from './load-part.mjs';

/** The mapping a store ships with */
const MAPPING = Object.freeze({ ad_storage: 'marketing', analytics_storage: 'statistics' });

const SETTINGS = Object.freeze({ uet: true, clarity: true, mapping: MAPPING });

/** The page before a decision of an opt-in store */
const NOTHING = consentView(['necessary'], false);

/**
 * @typedef {object} SignallingOptions
 * @property {unknown} [settings] the part's slice; the shipped settings when not given
 * @property {Record<string, unknown>} [win] the page's window
 */

/**
 * Makes the part over fresh fakes
 *
 * @param {SignallingOptions} [options]
 */
function signalling(options = {}) {
    const logger = recordingLogger();
    const registry = recordingRegistry();
    const win = options.win ?? {};
    loadPart('signal-microsoft')({
        settings: 'settings' in options ? options.settings : SETTINGS,
        signals: registry,
        consent: fixedReader(consentView(['necessary', 'statistics', 'marketing'])),
        policy: POLICY,
        logger: logger,
        win: win,
        doc: {}
    });

    return { logger: logger, registry: registry, win: win };
}

/**
 * The one signal the part registered
 *
 * @param {{registered: Signal[]}} registry
 * @returns {Signal}
 */
function only(registry) {
    assert.equal(registry.registered.length, 1);
    const signal = registry.registered[0];
    assert.ok(signal !== undefined);

    return signal;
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

/**
 * What the page's `uetq` holds, as plain values
 *
 * @param {Record<string, unknown>} win
 * @returns {unknown}
 */
function uetq(win) {
    /** @type {unknown} */
    const queue = win['uetq'];
    assert.ok(Array.isArray(queue), 'uetq is an array');

    return plain(queue);
}

/**
 * What the page's `clarity` function holds in its `q` list, each call as its arguments
 *
 * @param {Record<string, unknown>} win
 * @returns {unknown}
 */
function clarityQueue(win) {
    /** @type {unknown} */
    const stub = win['clarity'];
    assert.equal(typeof stub, 'function');
    /** @type {unknown} */
    const queue = Reflect.get(Object(stub), 'q');
    assert.ok(Array.isArray(queue), 'clarity.q is an array');
    /** @type {unknown[]} */
    const calls = queue;

    return plain(calls.map(function (call) {
        return Array.from(Object(call));
    }));
}

/**
 * A stand-in for a tag that has loaded: a function that records each call it is given
 *
 * @returns {((...command: unknown[]) => void) & {calls: unknown[][]}}
 */
function loadedClarity() {
    /** @type {unknown[][]} */
    const calls = [];
    const tag = function (/** @type {unknown[]} */ ...command) {
        calls.push(command);
    };

    return Object.assign(tag, { calls: calls });
}

/**
 * A stand-in for the object the UET tag puts in place of the array: it has a push of its own
 *
 * @returns {{pushed: unknown[][], push: (...items: unknown[]) => number}}
 */
function loadedUet() {
    /** @type {unknown[][]} */
    const pushed = [];

    return {
        pushed: pushed,
        push: function (...items) {
            pushed.push(items);

            return pushed.length;
        }
    };
}

/**
 * @param {'granted' | 'denied'} ads
 * @param {'granted' | 'denied'} analytics
 * @returns {unknown[]}
 */
function consentv2(ads, analytics) {
    return ['consentv2', { ad_Storage: ads, analytics_Storage: analytics }];
}

describe('the default', function () {
    it('queues the UET default and tells Clarity, in that order, denying what the model does not grant', function () {
        const page = signalling();
        const clarity = loadedClarity();
        page.win['clarity'] = clarity;
        only(page.registry).onDefault(NOTHING);

        assert.deepEqual(uetq(page.win), ['consent', 'default', { ad_storage: 'denied' }]);
        assert.deepEqual(plain(clarity.calls), [consentv2('denied', 'denied')]);
    });

    it('queues the Clarity call on the function it created when only the page runs it later', function () {
        const page = signalling();
        only(page.registry).onDefault(NOTHING);

        assert.deepEqual(clarityQueue(page.win), [consentv2('denied', 'denied')]);
    });

    it('grants by default what the model grants before a decision', function () {
        const page = signalling();
        only(page.registry).onDefault(consentView(['necessary', 'statistics', 'marketing'], false));

        assert.deepEqual(uetq(page.win), ['consent', 'default', { ad_storage: 'granted' }]);
        assert.deepEqual(clarityQueue(page.win), [consentv2('granted', 'granted')]);
    });

    it('maps the consent it is told, not the one in force when it is told', function () {
        const page = signalling();
        only(page.registry).onDefault(consentView(['necessary'], false));

        assert.deepEqual(uetq(page.win), ['consent', 'default', { ad_storage: 'denied' }]);
    });
});

describe('an update', function () {
    it('queues the UET update and tells Clarity with each key following its category', function () {
        const page = signalling();
        const signal = only(page.registry);
        signal.onDefault(NOTHING);
        signal.onUpdate(consentView(['necessary', 'statistics']));

        assert.deepEqual(uetq(page.win), [
            'consent', 'default', { ad_storage: 'denied' },
            'consent', 'update', { ad_storage: 'denied' }
        ]);
        assert.deepEqual(clarityQueue(page.win), [consentv2('denied', 'denied'), consentv2('denied', 'granted')]);
    });

    it('grants advertising on its own category and analytics on its own', function () {
        const page = signalling();
        const signal = only(page.registry);
        signal.onUpdate(consentView(['necessary', 'marketing']));
        signal.onUpdate(consentView(['necessary', 'statistics', 'marketing']));

        assert.deepEqual(uetq(page.win), [
            'consent', 'update', { ad_storage: 'granted' },
            'consent', 'update', { ad_storage: 'granted' }
        ]);
        assert.deepEqual(clarityQueue(page.win), [consentv2('granted', 'denied'), consentv2('granted', 'granted')]);
    });

    it('follows the categories the store mapped, whatever their codes', function () {
        const page = signalling({
            settings: { ...SETTINGS, mapping: { ad_storage: 'statistics', analytics_storage: 'preferences' } }
        });
        only(page.registry).onUpdate(consentView(['necessary', 'statistics']));

        assert.deepEqual(uetq(page.win), ['consent', 'update', { ad_storage: 'granted' }]);
        assert.deepEqual(clarityQueue(page.win), [consentv2('granted', 'denied')]);
    });

    it('denies a key mapped to a category the store does not have, even when everything is allowed', function () {
        const page = signalling({
            settings: { ...SETTINGS, mapping: { ad_storage: 'advertising', analytics_storage: 'analytics' } }
        });
        only(page.registry).onUpdate(consentView(['necessary', 'preferences', 'statistics', 'marketing']));

        assert.deepEqual(uetq(page.win), ['consent', 'update', { ad_storage: 'denied' }]);
        assert.deepEqual(clarityQueue(page.win), [consentv2('denied', 'denied')]);
    });

    it('grants a key mapped to the essential category on a refusal of everything else', function () {
        const page = signalling({ settings: { ...SETTINGS, mapping: { ...MAPPING, ad_storage: 'necessary' } } });
        only(page.registry).onUpdate(consentView(['necessary']));

        assert.deepEqual(uetq(page.win), ['consent', 'update', { ad_storage: 'granted' }]);
        assert.deepEqual(clarityQueue(page.win), [consentv2('granted', 'denied')]);
    });
});

describe('Clarity\'s cookies on a withdrawal', function () {
    /**
     * A page whose Clarity tag has loaded
     *
     * @param {unknown} [settings]
     */
    function loaded(settings = SETTINGS) {
        const clarity = loadedClarity();
        const page = signalling({ win: { clarity: clarity }, settings: settings });

        return { page: page, signal: only(page.registry), clarity: clarity };
    }

    it('are erased once, after the update, when consent goes from allowed to refused', function () {
        const run = loaded();
        run.signal.onDefault(NOTHING);
        run.signal.onUpdate(consentView(['necessary', 'statistics', 'marketing']));
        run.signal.onUpdate(consentView(['necessary']));

        assert.deepEqual(plain(run.clarity.calls), [
            consentv2('denied', 'denied'),
            consentv2('granted', 'granted'),
            consentv2('denied', 'denied'),
            ['consent', false]
        ]);
    });

    it('are not erased by a further refusal, nor by a refusal that follows a refused default', function () {
        const run = loaded();
        run.signal.onDefault(NOTHING);
        run.signal.onUpdate(consentView(['necessary']));
        run.signal.onUpdate(consentView(['necessary']));

        assert.deepEqual(plain(run.clarity.calls), [
            consentv2('denied', 'denied'),
            consentv2('denied', 'denied'),
            consentv2('denied', 'denied')
        ]);
    });

    it('are erased when an opt-out default that allowed everything is followed by a refusal', function () {
        const run = loaded();
        run.signal.onDefault(consentView(['necessary', 'statistics', 'marketing'], false));
        run.signal.onUpdate(consentView(['necessary']));

        assert.deepEqual(plain(run.clarity.calls.slice(1)), [consentv2('denied', 'denied'), ['consent', false]]);
    });

    it('are erased again by a second withdrawal after consent was granted again', function () {
        const run = loaded();
        run.signal.onUpdate(consentView(['necessary', 'marketing']));
        run.signal.onUpdate(consentView(['necessary']));
        run.signal.onUpdate(consentView(['necessary', 'statistics']));
        run.signal.onUpdate(consentView(['necessary']));

        const erased = plain(run.clarity.calls);
        assert.ok(Array.isArray(erased));
        assert.equal(erased.filter(function (/** @type {unknown} */ call) {
            return Array.isArray(call) && call[0] === 'consent';
        }).length, 2);
    });

    it('are not erased while one key stays granted', function () {
        const run = loaded();
        run.signal.onUpdate(consentView(['necessary', 'statistics', 'marketing']));
        run.signal.onUpdate(consentView(['necessary', 'marketing']));

        assert.deepEqual(plain(run.clarity.calls), [consentv2('granted', 'granted'), consentv2('granted', 'denied')]);
    });

    it('are left alone when Clarity is off, and the UET update is still queued', function () {
        const page = signalling({ settings: { ...SETTINGS, clarity: false } });
        const signal = only(page.registry);
        signal.onUpdate(consentView(['necessary', 'marketing']));
        signal.onUpdate(consentView(['necessary']));

        assert.deepEqual(uetq(page.win), [
            'consent', 'update', { ad_storage: 'granted' },
            'consent', 'update', { ad_storage: 'denied' }
        ]);
        assert.ok(!('clarity' in page.win));
    });
});

describe('the queue objects', function () {
    it('are created when the factory runs, are the only things added to the window, and start empty', function () {
        const page = signalling({ win: { location: 'kept' } });

        assert.deepEqual(Object.keys(page.win), ['location', 'uetq', 'clarity']);
        assert.deepEqual(uetq(page.win), []);
        assert.equal(typeof page.win['clarity'], 'function');
        assert.equal(Reflect.get(Object(page.win['clarity']), 'q'), undefined);
    });

    it('add nothing else to the window while the signal tells the tags', function () {
        const page = signalling();
        const signal = only(page.registry);
        signal.onDefault(NOTHING);
        signal.onUpdate(consentView(['necessary', 'statistics']));
        signal.onUpdate(consentView(['necessary']));

        assert.deepEqual(Object.keys(page.win), ['uetq', 'clarity']);
    });

    it('keep an array that is already there and append to it', function () {
        /** @type {unknown[]} */
        const existing = ['pageLoad'];
        const page = signalling({ win: { uetq: existing }, settings: { ...SETTINGS, clarity: false } });
        only(page.registry).onDefault(NOTHING);

        assert.equal(page.win['uetq'], existing);
        assert.deepEqual(plain(existing), ['pageLoad', 'consent', 'default', { ad_storage: 'denied' }]);
    });

    it('keep a Clarity function that is already there, loaded or not, and call it', function () {
        const clarity = loadedClarity();
        const page = signalling({ win: { clarity: clarity }, settings: { ...SETTINGS, uet: false } });
        only(page.registry).onDefault(NOTHING);

        assert.equal(page.win['clarity'], clarity);
        assert.deepEqual(plain(clarity.calls), [consentv2('denied', 'denied')]);
    });

    it('keep a stub of the vendor\'s snippet and its queued calls', function () {
        /** @type {Record<string, unknown>} */
        const win = {};
        const stub = Object.assign(function () {}, { q: [['queued']] });
        win['clarity'] = stub;
        const page = signalling({ win: win, settings: { ...SETTINGS, uet: false } });

        assert.equal(page.win['clarity'], stub);
        assert.equal(stub.q.length, 1);
    });

    it('tell the queue that is there now when the tag replaced the array after the factory ran', function () {
        const page = signalling();
        const uet = loadedUet();
        const clarity = loadedClarity();
        page.win['uetq'] = uet;
        page.win['clarity'] = clarity;
        only(page.registry).onUpdate(consentView(['necessary', 'marketing']));

        assert.deepEqual(plain(uet.pushed), [['consent', 'update', { ad_storage: 'granted' }]]);
        assert.deepEqual(plain(clarity.calls), [consentv2('granted', 'denied')]);
    });

    it('are created before the tags run so the vendors\' snippets find and keep them', function () {
        const page = signalling();
        const signal = only(page.registry);
        const queue = page.win['uetq'];
        const stub = page.win['clarity'];
        signal.onDefault(NOTHING);

        assert.equal(page.win['uetq'], queue);
        assert.equal(page.win['clarity'], stub);
    });
});

describe('a tag that is switched off', function () {
    it('queues nothing and creates no global for UET', function () {
        const page = signalling({ settings: { ...SETTINGS, uet: false } });
        const signal = only(page.registry);
        signal.onDefault(NOTHING);
        signal.onUpdate(consentView(['necessary', 'marketing']));

        assert.deepEqual(Object.keys(page.win), ['clarity']);
        assert.deepEqual(clarityQueue(page.win), [consentv2('denied', 'denied'), consentv2('granted', 'denied')]);
    });

    it('queues nothing and creates no global for Clarity', function () {
        const page = signalling({ settings: { ...SETTINGS, clarity: false } });
        const signal = only(page.registry);
        signal.onDefault(NOTHING);
        signal.onUpdate(consentView(['necessary', 'marketing']));

        assert.deepEqual(Object.keys(page.win), ['uetq']);
        assert.deepEqual(uetq(page.win), [
            'consent', 'default', { ad_storage: 'denied' },
            'consent', 'update', { ad_storage: 'granted' }
        ]);
    });

    it('leaves the queue of a tag that is off as the page has it', function () {
        const uet = loadedUet();
        const page = signalling({ win: { uetq: uet }, settings: { ...SETTINGS, uet: false } });
        only(page.registry).onDefault(NOTHING);

        assert.deepEqual(uet.pushed, []);
    });

    it('registers nothing, logs nothing and touches nothing when both are off', function () {
        const page = signalling({ settings: { ...SETTINGS, uet: false, clarity: false } });

        assert.equal(page.registry.registered.length, 0);
        assert.deepEqual(page.win, {});
        assert.deepEqual(page.logger.lines, []);
    });
});

describe('a queue that is not what the vendor\'s snippet makes', function () {
    it('is left alone and logged once, while the other tag is still told', function () {
        const page = signalling({ win: { uetq: 'gone' } });
        const signal = only(page.registry);
        signal.onDefault(NOTHING);
        signal.onUpdate(consentView(['necessary', 'marketing']));

        assert.equal(page.win['uetq'], 'gone');
        assert.deepEqual(page.logger.lines.map(function (line) {
            return line[0];
        }), ['warn']);
        assert.deepEqual(clarityQueue(page.win), [consentv2('denied', 'denied'), consentv2('granted', 'denied')]);
    });

    it('is left alone for Clarity too: an object that is not a function', function () {
        const clarity = { q: [] };
        const page = signalling({ win: { clarity: clarity } });
        const signal = only(page.registry);
        signal.onDefault(NOTHING);
        signal.onUpdate(consentView(['necessary']));

        assert.equal(page.win['clarity'], clarity);
        assert.deepEqual(clarity, { q: [] });
        assert.equal(page.logger.lines.length, 1);
        assert.deepEqual(uetq(page.win), [
            'consent', 'default', { ad_storage: 'denied' },
            'consent', 'update', { ad_storage: 'denied' }
        ]);
    });

    it('stops telling, without throwing, when the page later puts something else under the name', function () {
        const page = signalling();
        const signal = only(page.registry);
        page.win['uetq'] = null;
        page.win['clarity'] = 4;

        assert.doesNotThrow(function () {
            signal.onUpdate(consentView(['necessary']));
        });
        assert.equal(page.logger.lines.length, 2);
    });

    it('is logged once even when its push throws on every call, and the other tag is still told', function () {
        const clarity = loadedClarity();
        const page = signalling({
            win: {
                clarity: clarity,
                uetq: {
                    push: function () {
                        throw new Error('rejected');
                    }
                }
            }
        });
        const signal = only(page.registry);

        assert.doesNotThrow(function () {
            signal.onDefault(NOTHING);
            signal.onUpdate(consentView(['necessary']));
        });
        assert.equal(page.logger.lines.length, 1);
        assert.equal(clarity.calls.length, 2);
    });
});

describe('settings that are not exactly the slice the server prints', function () {
    /** @type {[string, unknown][]} */
    const MALFORMED = [
        ['no settings', undefined],
        ['null', null],
        ['a list', [SETTINGS]],
        ['a string', 'uet'],
        ['a missing field', { uet: true, mapping: MAPPING }],
        ['an extra field', { ...SETTINGS, mode: 'advanced' }],
        ['a flag in a string', { ...SETTINGS, uet: 'true' }],
        ['a flag as a number', { ...SETTINGS, clarity: 1 }],
        ['a mapping that is a list', { ...SETTINGS, mapping: Object.values(MAPPING) }],
        ['a mapping that is missing', { uet: true, clarity: true, other: MAPPING }],
        ['a key without a category', { ...SETTINGS, mapping: { ...MAPPING, analytics_storage: undefined } }],
        ['a key the protocols do not know', { ...SETTINGS, mapping: { ...MAPPING, ad_user_data: 'marketing' } }],
        ['a key in Clarity\'s spelling', { ...SETTINGS, mapping: { ad_Storage: 'marketing', analytics_Storage: 'x' } }],
        ['an empty category code', { ...SETTINGS, mapping: { ...MAPPING, ad_storage: '' } }],
        ['a category that is not a string', { ...SETTINGS, mapping: { ...MAPPING, ad_storage: 4 } }]
    ];

    MALFORMED.forEach(function (entry) {
        it('registers nothing, logs one line and leaves the window alone for ' + entry[0], function () {
            const page = signalling({ settings: entry[1] });

            assert.equal(page.registry.registered.length, 0);
            assert.deepEqual(page.win, {});
            assert.equal(page.logger.lines.length, 1);
            assert.equal(page.logger.lines[0]?.[0], 'warn');
        });
    });

    it('accepts a store that maps both keys to one category', function () {
        const page = signalling({
            settings: { ...SETTINGS, mapping: { ad_storage: 'marketing', analytics_storage: 'marketing' } }
        });
        only(page.registry).onUpdate(consentView(['necessary', 'marketing']));

        assert.deepEqual(clarityQueue(page.win), [consentv2('granted', 'granted')]);
    });
});

describe('the signal', function () {
    it('is registered once with the code microsoft', function () {
        const page = signalling();

        assert.equal(only(page.registry).code, 'microsoft');
    });
});
