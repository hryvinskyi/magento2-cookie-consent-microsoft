/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Finding the consent core's published browser types in each layout a project may have, built in a temporary
 * directory: the core checked out beside this module, the core installed by Composer with this module checked
 * out or installed, and neither — where the resolver and the type check itself fail with a message that says
 * what is missing and where it looked.
 */
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { copyFileSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { after, describe, it } from 'node:test';
import { fileURLToPath } from 'node:url';
import { CORE_PACKAGE, PUBLISHED_TYPES, publishedTypes } from './resolve-core.mjs';

const HERE = fileURLToPath(new URL('.', import.meta.url));
const SCRATCH = mkdtempSync(join(tmpdir(), 'cookie-consent-microsoft-resolve-'));
const BESIDE = join('app', 'code', 'Hryvinskyi', 'CookieConsent');
const MODULE = join('app', 'code', 'Hryvinskyi', 'CookieConsentMicrosoft');
const INSTALLED_MODULE = join('vendor', 'hryvinskyi', 'magento2-cookie-consent-microsoft');

after(function () {
    rmSync(SCRATCH, { recursive: true, force: true });
});

/**
 * A project root in the scratch directory holding a core's published types at each given place
 *
 * @param {string} name
 * @param {string[]} cores the core directories, relative to the project root
 * @param {string} module this module's directory, relative to the project root
 * @returns {{root: string, module: string}}
 */
function project(name, cores, module) {
    const root = join(SCRATCH, name);
    mkdirSync(join(root, module), { recursive: true });
    cores.forEach(function (core) {
        const file = join(root, core, PUBLISHED_TYPES);
        mkdirSync(dirname(file), { recursive: true });
        writeFileSync(file, '');
    });

    return { root: root, module: join(root, module) };
}

describe('the core\'s published types', function () {
    it('are found beside this module when both are checked out', function () {
        const layout = project('beside', [BESIDE], MODULE);

        assert.equal(publishedTypes(layout.module), join(layout.root, BESIDE, PUBLISHED_TYPES));
    });

    it('are found installed when this module is checked out and the core is not', function () {
        const layout = project('checked-out-module', [CORE_PACKAGE], MODULE);

        assert.equal(publishedTypes(layout.module), join(layout.root, CORE_PACKAGE, PUBLISHED_TYPES));
    });

    it('are found beside this module when both are installed', function () {
        const layout = project('installed', [CORE_PACKAGE], INSTALLED_MODULE);

        assert.equal(publishedTypes(layout.module), join(layout.root, CORE_PACKAGE, PUBLISHED_TYPES));
    });

    it('are found in the core installed into this module\'s own repository', function () {
        const layout = project('own-repository', [join('module', CORE_PACKAGE)], 'module');

        assert.equal(publishedTypes(layout.module), join(layout.root, 'module', CORE_PACKAGE, PUBLISHED_TYPES));
    });

    it('come from the checkout beside this module when the core is also installed', function () {
        const layout = project('both', [BESIDE, CORE_PACKAGE], MODULE);

        assert.equal(publishedTypes(layout.module), join(layout.root, BESIDE, PUBLISHED_TYPES));
    });

    it('are not found in either layout, and the error says what is missing and where it looked', function () {
        const layout = project('neither', [], MODULE);

        assert.throws(function () {
            publishedTypes(layout.module);
        }, function (/** @type {unknown} */ error) {
            assert.ok(error instanceof Error);
            assert.match(error.message, /consent core \(hryvinskyi\/magento2-cookie-consent\) was not found/);
            assert.ok(error.message.includes(join(layout.root, BESIDE)));
            assert.ok(error.message.includes(join(layout.root, CORE_PACKAGE)));

            return true;
        });
    });

    it('missing in either layout fails the type check before the compiler runs, with the same message', function () {
        const layout = project('check-without-core', [], MODULE);
        const tooling = join(layout.module, 'Test', 'Js');
        mkdirSync(tooling, { recursive: true });
        ['check.mjs', 'resolve-core.mjs'].forEach(function (file) {
            copyFileSync(join(HERE, file), join(tooling, file));
        });

        const run = spawnSync(process.execPath, [join(tooling, 'check.mjs')], { cwd: tooling, encoding: 'utf8' });

        assert.equal(run.status, 1);
        assert.match(run.stderr, /consent core \(hryvinskyi\/magento2-cookie-consent\) was not found/);
        assert.ok(run.stderr.includes(join(layout.root, BESIDE)));
        assert.equal(run.stdout, '');
    });
});
