/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Microsoft consent signals: tells the advertising tag (UET) and the session-analytics tag (Clarity) the consent in
 * force. The runtime runs in <head> before any other script, so the default is queued before either tag runs. A
 * consent key is granted exactly when the consent being told allows the category the store mapped it to; a category
 * the store does not have is never allowed, so its key is denied.
 *
 * UET reads `ad_storage` from commands pushed onto `window.uetq`. Clarity reads `ad_Storage` and `analytics_Storage`
 * from `window.clarity('consentv2', …)`; when every key is refused after one was granted, its cookies are erased
 * with `window.clarity('consent', false)`.
 *
 * The two queue objects are the only globals this part may create, only for a tag that is on, and only the way each
 * vendor's own snippet does: an array for UET, a function that appends its `arguments` to its `q` list for Clarity,
 * unless one is there already. A queue the tag has replaced since is told through its own methods.
 */
parts['signal-microsoft'] = function (deps) {
    'use strict';

    /** The consent keys the two protocols share, in the order the mapping lists them */
    const KEYS = Object.freeze(['ad_storage', 'analytics_storage']);
    const win = deps.win;
    const slice = isRecord(deps.settings) ? deps.settings : {};
    const { uet, clarity, mapping } = slice;
    /** @type {Readonly<Record<string, unknown>>} */
    const map = isRecord(mapping) ? mapping : {};
    /** The category code mapped to each key, in the keys' order; shorter than the keys when one is no name */
    const codes = KEYS.map(function (key) {
        return map[key];
    }).filter(isName);
    /** The tags that already failed to be told, so each is logged once */
    const reported = new Set();
    let clarityGranted = false;

    /**
     * @param {unknown} value
     * @returns {value is Readonly<Record<string, unknown>>}
     */
    function isRecord(value) {
        return typeof value === 'object' && value !== null && !Array.isArray(value);
    }

    /**
     * @param {unknown} value
     * @returns {value is string}
     */
    function isName(value) {
        return typeof value === 'string' && value !== '';
    }

    if (Object.keys(slice).length !== 3 || typeof uet !== 'boolean' || typeof clarity !== 'boolean'
        || Object.keys(map).length !== KEYS.length || codes.length !== KEYS.length) {
        deps.logger.warn('Microsoft consent is off: its settings are not {uet, clarity, mapping: {ad_storage, '
            + 'analytics_storage}}');

        return;
    }
    if (!uet && !clarity) {
        return;
    }

    if (uet && !Reflect.get(win, 'uetq')) {
        Reflect.set(win, 'uetq', []);
    }
    if (clarity && !Reflect.get(win, 'clarity')) {
        /** @type {{(...command: unknown[]): void, q?: unknown[]}} */
        const stub = function () {
            (stub.q = stub.q || []).push(arguments);
        };
        Reflect.set(win, 'clarity', stub);
    }

    /**
     * @param {ConsentView} consent
     * @param {number} index the key's place in KEYS
     * @returns {'granted' | 'denied'}
     */
    function state(consent, index) {
        return consent.allowed.indexOf(codes[index] ?? '') === -1 ? 'denied' : 'granted';
    }

    /**
     * Runs one tag's call, which answers false when the tag's queue is not what its snippet makes. A tag that cannot
     * be told, or whose call throws, is logged once and never takes the other tag's call or the page with it.
     *
     * @param {string} tag
     * @param {() => boolean} call
     * @returns {void}
     */
    function tell(tag, call) {
        /** @type {unknown} */
        let failure = 'its queue is not what the vendor\'s snippet makes';
        try {
            if (call()) {
                return;
            }
        } catch (error) {
            failure = error;
        }
        if (!reported.has(tag)) {
            reported.add(tag);
            deps.logger.warn('Microsoft ' + tag + ' is not told the consent', failure);
        }
    }

    /**
     * @param {'default' | 'update'} command
     * @param {ConsentView} consent
     * @returns {void}
     */
    function tellUet(command, consent) {
        if (!uet) {
            return;
        }
        tell('UET', function () {
            /** @type {unknown} */
            const queue = Reflect.get(win, 'uetq');
            if (typeof queue !== 'object' || queue === null || typeof Reflect.get(queue, 'push') !== 'function') {
                return false;
            }
            Reflect.apply(Reflect.get(queue, 'push'), queue, ['consent', command, { ad_storage: state(consent, 0) }]);

            return true;
        });
    }

    /**
     * @param {ConsentView} consent
     * @returns {void}
     */
    function tellClarity(consent) {
        if (!clarity) {
            return;
        }
        const keys = { ad_Storage: state(consent, 0), analytics_Storage: state(consent, 1) };
        const granted = keys.ad_Storage === 'granted' || keys.analytics_Storage === 'granted';
        const erase = clarityGranted && !granted;
        clarityGranted = granted;
        tell('Clarity', function () {
            /** @type {unknown} */
            const call = Reflect.get(win, 'clarity');
            if (typeof call !== 'function') {
                return false;
            }
            Reflect.apply(call, win, ['consentv2', keys]);
            if (erase) {
                Reflect.apply(call, win, ['consent', false]);
            }

            return true;
        });
    }

    deps.signals.register({
        code: 'microsoft',
        onDefault: function (consent) {
            tellUet('default', consent);
            tellClarity(consent);
        },
        onUpdate: function (consent) {
            tellUet('update', consent);
            tellClarity(consent);
        }
    });
};
