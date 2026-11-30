/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Finds the consent core's published browser types — the whole contract this module's part is written against —
 * in either layout the core is found in: checked out beside this module (`app/code/Hryvinskyi/CookieConsent`), or
 * installed by Composer (`vendor/hryvinskyi/magento2-cookie-consent` in this module's directory or any directory
 * above it, which covers this module installed beside it as well as a project that installs only the core).
 */
import { existsSync } from 'node:fs';
import { dirname, join } from 'node:path';

/** Where the published types sit inside the core module */
export const PUBLISHED_TYPES = join('Test', 'Js', 'types', 'published.d.ts');

/** The core's directory name beside this module when both are checked out under one vendor directory */
export const CORE_DIRECTORY = 'CookieConsent';

/** The core's directory as Composer installs it, relative to a project root */
export const CORE_PACKAGE = join('vendor', 'hryvinskyi', 'magento2-cookie-consent');

/**
 * The places the core may be in, in the order they are tried
 *
 * @param {string} moduleRoot this module's directory
 * @returns {string[]}
 */
export function coreCandidates(moduleRoot) {
    const candidates = [join(dirname(moduleRoot), CORE_DIRECTORY)];
    let directory = moduleRoot;
    while (true) {
        candidates.push(join(directory, CORE_PACKAGE));
        if (dirname(directory) === directory) {
            return candidates;
        }
        directory = dirname(directory);
    }
}

/**
 * The path of the core's `published.d.ts`; throws, naming every place it looked, when the core is in neither layout
 *
 * @param {string} moduleRoot this module's directory
 * @returns {string}
 */
export function publishedTypes(moduleRoot) {
    const candidates = coreCandidates(moduleRoot);
    const found = candidates.map(function (core) {
        return join(core, PUBLISHED_TYPES);
    }).find(function (file) {
        return existsSync(file);
    });
    if (found === undefined) {
        throw new Error('The consent core (hryvinskyi/magento2-cookie-consent) was not found, so its published '
            + 'browser types cannot be checked against. Check it out beside this module as ' + CORE_DIRECTORY
            + ', or install it with Composer. Looked for ' + PUBLISHED_TYPES + ' in:\n  '
            + candidates.join('\n  '));
    }

    return found;
}
