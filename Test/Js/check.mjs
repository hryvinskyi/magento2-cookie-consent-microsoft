/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The type check: finds the consent core's published browser types, then runs the compiler over each project of
 * this directory with that one file added. A configuration file cannot say "this file or that one", so each
 * project is checked through a configuration written to a temporary directory: it extends the project's own and
 * lists the project's files, as absolute paths, plus the core's `published.d.ts`. Exits non-zero when the core is
 * in neither layout or when a project does not check clean.
 */
import { spawnSync } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { publishedTypes } from './resolve-core.mjs';

const HERE = fileURLToPath(new URL('.', import.meta.url));
const MODULE_ROOT = resolve(HERE, '..', '..');
const PROJECTS = Object.freeze(['tsconfig.part.json', 'tsconfig.json']);

/**
 * The project's file lists as absolute paths; a project file that lists anything but strings lists nothing
 *
 * @param {string} project
 * @returns {{files: string[], include: string[]}}
 */
function lists(project) {
    /** @type {unknown} */
    const parsed = JSON.parse(readFileSync(join(HERE, project), 'utf8'));
    /** @type {Record<string, unknown>} */
    const config = typeof parsed === 'object' && parsed !== null ? { ...parsed } : {};

    /**
     * @param {unknown} list
     * @returns {string[]}
     */
    function absolute(list) {
        return (Array.isArray(list) ? list : []).filter(function (/** @type {unknown} */ item) {
            return typeof item === 'string';
        }).map(function (/** @type {string} */ item) {
            return join(HERE, item);
        });
    }

    return { files: absolute(config['files']), include: absolute(config['include']) };
}

/**
 * @returns {number} the exit code
 */
function main() {
    /** @type {string} */
    let published;
    try {
        published = publishedTypes(MODULE_ROOT);
    } catch (error) {
        process.stderr.write((error instanceof Error ? error.message : String(error)) + '\n');

        return 1;
    }
    process.stdout.write('Checking against ' + published + '\n');

    const compiler = join(dirname(createRequire(import.meta.url).resolve('typescript/package.json')), 'bin', 'tsc');
    const scratch = mkdtempSync(join(tmpdir(), 'cookie-consent-microsoft-check-'));
    try {
        return PROJECTS.reduce(function (code, project) {
            const own = lists(project);
            const generated = join(scratch, project);
            writeFileSync(generated, JSON.stringify({
                extends: join(HERE, project),
                files: own.files.concat([published]),
                include: own.include
            }));
            const run = spawnSync(process.execPath, [compiler, '--noEmit', '-p', generated], { stdio: 'inherit' });
            process.stdout.write(project + (run.status === 0 ? ': clean' : ': failed') + '\n');

            return run.status === 0 ? code : 1;
        }, 0);
    } finally {
        rmSync(scratch, { recursive: true, force: true });
    }
}

process.exitCode = main();
