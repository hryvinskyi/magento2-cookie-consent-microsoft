/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Fakes of what the consent runtime hands an extension part: a logger that records, a signal registry that keeps
 * what registered, a consent reader that answers a fixed consent, a store's policy, and consent views built from
 * the allowed category codes.
 */

/**
 * A logger port that records each call
 *
 * @returns {Logger & {lines: [string, string, unknown][]}}
 */
export function recordingLogger() {
    /** @type {[string, string, unknown][]} */
    const lines = [];

    return {
        lines: lines,
        warn: function (message, detail) {
            lines.push(['warn', message, detail]);
        },
        error: function (message, detail) {
            lines.push(['error', message, detail]);
        }
    };
}

/**
 * A signal registry that keeps every signal registered with it, in order
 *
 * @returns {SignalRegistrar & {registered: Signal[]}}
 */
export function recordingRegistry() {
    /** @type {Signal[]} */
    const registered = [];

    return {
        registered: registered,
        register: function (signal) {
            registered.push(signal);
        }
    };
}

/**
 * The consent view a store's runtime hands signals: frozen, `allowed` in the store's order
 *
 * @param {readonly string[]} allowed
 * @param {boolean} [decided] false for the model's default before a decision
 * @returns {ConsentView}
 */
export function consentView(allowed, decided = true) {
    const codes = Object.freeze(allowed.slice());

    return decided
        ? Object.freeze({
            decided: true,
            allowed: codes,
            id: '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
            method: 'custom',
            decidedAt: 1794531600,
            revision: 1,
            signalApplied: false
        })
        : Object.freeze({
            decided: false,
            allowed: codes,
            id: null,
            method: null,
            decidedAt: null,
            revision: 1,
            signalApplied: false
        });
}

/**
 * A reader of the consent in force that always answers the given view
 *
 * @param {ConsentView} view
 * @returns {ConsentReader}
 */
export function fixedReader(view) {
    return {
        current: function () {
            return view;
        },
        allows: function (code) {
            return view.allowed.indexOf(code) !== -1;
        },
        subscribe: function () {
            return function () {};
        }
    };
}

/** @type {Policy} */
export const POLICY = Object.freeze({
    model: 'opt_in',
    revision: 1,
    lifetime: 31536000,
    categories: Object.freeze([
        Object.freeze({ code: 'necessary', essential: true }),
        Object.freeze({ code: 'preferences', essential: false }),
        Object.freeze({ code: 'statistics', essential: false }),
        Object.freeze({ code: 'marketing', essential: false })
    ])
});
