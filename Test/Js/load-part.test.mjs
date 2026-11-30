/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The isolating loader the part tests rely on: a part gets no page, network, console, clock or randomness except
 * through what its factory is handed, so a test over fakes proves the part reaches nothing else.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { loadPart, runIsolated } from './load-part.mjs';

/**
 * A part whose function runs the given statement, the way a part that broke the rules would
 *
 * @param {string} statement
 * @returns {string}
 */
function fixture(statement) {
    return 'parts[\'fixture\'] = function () { \'use strict\'; '
        + 'return { run: function () { return ' + statement + '; } }; };';
}

describe('isolated loading of a part', function () {
    it('gives a part no page, network, console or process', function () {
        ['document', 'window', 'fetch', 'console', 'process', 'setTimeout', 'localStorage', 'navigator', 'dataLayer']
            .forEach(function (name) {
                assert.equal(runIsolated('', 'typeof ' + name), 'undefined', name);
            });
    });

    it('creates the factory without running it', function () {
        assert.equal(runIsolated(fixture('document.title'), 'typeof parts.fixture'), 'function');
    });

    it('throws when a part touches the page itself', function () {
        assert.throws(function () {
            runIsolated(fixture('window.dataLayer'), 'parts.fixture().run()');
        }, { name: 'ReferenceError' });
    });

    it('throws when a part reads the clock or asks for randomness', function () {
        assert.throws(function () {
            runIsolated(fixture('Date.now()'), 'parts.fixture().run()');
        }, /Date\.now\(\) is not available/);
        assert.throws(function () {
            runIsolated(fixture('new Date()'), 'parts.fixture().run()');
        }, /new Date\(\) is not available/);
        assert.throws(function () {
            runIsolated(fixture('Math.random()'), 'parts.fixture().run()');
        }, /Math\.random\(\) is not available/);
    });

    it('answers the factory a part file of this module assigns', function () {
        assert.equal(typeof loadPart('signal-microsoft'), 'function');
    });
});
