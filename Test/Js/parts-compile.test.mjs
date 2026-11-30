/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The server joins every runtime part into one script inside one closure, so a part that does not parse removes
 * the whole consent runtime — its default signal included. Each part file of this module is compiled here on its
 * own and inside such a closure, and run once to show that it only assigns its own factory.
 */
import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { basename, join } from 'node:path';
import { describe, it } from 'node:test';
import vm from 'node:vm';
import { isolatedContext, RUNTIME_DIRECTORY } from './load-part.mjs';

const FILES = readdirSync(RUNTIME_DIRECTORY).filter(function (name) {
    return name.endsWith('.js');
}).sort();

describe('runtime part files', function () {
    it('include the Microsoft advertising and Clarity consent signal', function () {
        assert.deepEqual(FILES, ['signal-microsoft.js']);
    });

    FILES.forEach(function (name) {
        const file = join(RUNTIME_DIRECTORY, name);
        const source = readFileSync(file, 'utf8');
        const code = basename(name, '.js');

        it(name + ' compiles as a classic script', function () {
            assert.doesNotThrow(function () {
                return new vm.Script(source, { filename: file });
            });
        });

        it(name + ' compiles inside the closure the parts are joined into', function () {
            assert.doesNotThrow(function () {
                return new vm.Script('(function () {\n\'use strict\';\nvar parts = {};\n' + source + '\n})();', {
                    filename: file
                });
            });
        });

        it(name + ' only assigns its own factory when it runs', function () {
            /** @type {Record<string, unknown>} */
            const parts = {};
            const context = isolatedContext(parts);
            /** @type {unknown} */
            const before = vm.runInContext('Object.getOwnPropertyNames(globalThis).join(",")', context);

            new vm.Script(source, { filename: file }).runInContext(context);

            assert.deepEqual(Object.keys(parts), [code]);
            assert.equal(typeof parts[code], 'function');
            assert.equal(vm.runInContext('Object.getOwnPropertyNames(globalThis).join(",")', context), before);
        });
    });
});
