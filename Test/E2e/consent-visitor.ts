import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page } from '@hryvinskyi/magento2-e2e';

/** The address the consent runtime sends a decision's receipt to. */
const DECISIONS = /\/V1\/cookie-consent\/decisions$/;

/**
 * A visitor deciding in the consent banner of the storefront, as far as a test of what a decision tells another
 * party needs it: the banner's decisions and the cookie settings dialog, found by their roles and labels.
 */
export class ConsentVisitor {
    readonly page: Page;

    /** The banner an undecided visitor sees. */
    readonly banner: Locator;

    /** The cookie settings dialog. */
    readonly settings: Locator;

    constructor(page: Page) {
        this.page = page;
        this.banner = page.locator('[data-cc-layer="banner"] [data-cc-panel]');
        this.settings = page.locator('[data-cc-layer="preferences"]').getByRole('dialog');
    }

    /**
     * Keeps the visitor's decisions in this browser only: their receipts never reach the shop, so the test leaves
     * no consent record behind. What a decision tells the page's tags is unchanged.
     */
    async decideOffTheRecord(): Promise<void> {
        await this.page.route(
            url => DECISIONS.test(url.pathname),
            route => (route.request().method() === 'POST' ? route.abort() : route.fallback()),
        );
    }

    /** Presses one of the banner's decisions by its label. */
    async decide(label: 'Accept all' | 'Reject all'): Promise<void> {
        await this.banner.getByRole('button', { name: label, exact: true }).click();
        await expect(this.banner).toBeHidden();
    }

    /** Opens the cookie settings from the banner, switches on exactly these categories and saves. */
    async choose(categories: readonly string[]): Promise<void> {
        await this.banner.getByRole('button', { name: 'Let me choose', exact: true }).click();
        for (const name of categories) {
            await this.settings.getByRole('switch', { name, exact: true }).click();
        }
        await this.settings.getByRole('button', { name: 'Save my choice', exact: true }).click();
        await expect(this.settings).toBeHidden();
    }
}
