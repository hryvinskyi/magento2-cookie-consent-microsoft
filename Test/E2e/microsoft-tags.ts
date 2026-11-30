import type { Page } from '@hryvinskyi/magento2-e2e';

/** A consent command one of the tags was given: its name, its action and the consent keys it carries. */
export interface ConsentCommand {
    readonly command: string;
    readonly action: string;
    readonly values: Readonly<Record<string, unknown>>;
}

const isRecord = (value: unknown): value is Record<string, unknown> =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

/**
 * What the page's Microsoft tags were told before they loaded: the advertising tag's queue (`window.uetq`, which takes
 * each command as three pushed values) and the session-analytics tag's queue (`window.clarity.q`, one call's
 * arguments per entry).
 */
export class MicrosoftTags {
    private readonly page: Page;

    constructor(page: Page) {
        this.page = page;
    }

    /** The advertising tag's consent commands, in order. */
    async uet(): Promise<ConsentCommand[]> {
        const queue: unknown = await this.page.evaluate(() => {
            const uetq: unknown = Reflect.get(window, 'uetq');

            return Array.isArray(uetq) ? JSON.parse(JSON.stringify(uetq)) : null;
        });
        const commands: ConsentCommand[] = [];

        if (Array.isArray(queue)) {
            for (let at = 0; at + 2 < queue.length; at += 3) {
                const [command, action, values]: unknown[] = queue.slice(at, at + 3);
                if (command === 'consent' && typeof action === 'string' && isRecord(values)) {
                    commands.push({ command, action, values });
                }
            }
        }

        return commands;
    }

    /** The session-analytics tag's consent calls, in order. */
    async clarity(): Promise<ConsentCommand[]> {
        const calls: unknown = await this.page.evaluate(() => {
            const clarity: unknown = Reflect.get(window, 'clarity');
            const queue: unknown = typeof clarity === 'function' ? Reflect.get(clarity, 'q') : null;

            return Array.isArray(queue)
                ? queue.map((call: unknown) => JSON.parse(JSON.stringify(Array.from(call as ArrayLike<unknown>))))
                : null;
        });

        return Array.isArray(calls)
            ? calls.flatMap((call: unknown): ConsentCommand[] => {
                if (!Array.isArray(call) || typeof call[0] !== 'string' || !call[0].startsWith('consent')) {
                    return [];
                }
                const values: unknown = call[1];

                return [{ command: call[0], action: '', values: isRecord(values) ? values : { granted: values } }];
            })
            : [];
    }
}
