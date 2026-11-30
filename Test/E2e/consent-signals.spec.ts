import { evidence, expect, READONLY_TAG, test } from '@hryvinskyi/magento2-e2e';
import { ConsentVisitor } from './consent-visitor';
import { MicrosoftTags } from './microsoft-tags';

test.describe('Microsoft\'s advertising and session-analytics tags learn the visitor\'s consent', () => {
    test('both are told everything is denied before a decision', {
        tag: [READONLY_TAG, '@mobile'],
    }, async ({ storefront, page }) => {
        const tags = new MicrosoftTags(page);
        await storefront.open();
        await expect(new ConsentVisitor(page).banner).toBeVisible();

        expect(await tags.uet()).toEqual([{ command: 'consent', action: 'default', values: { ad_storage: 'denied' } }]);
        expect(await tags.clarity()).toEqual([
            { command: 'consentv2', action: '', values: { ad_Storage: 'denied', analytics_Storage: 'denied' } },
        ]);
    });

    test('a choice of Statistics grants analytics to the session tag and keeps advertising denied', {
        tag: READONLY_TAG,
    }, async ({ storefront, page }) => {
        const tags = new MicrosoftTags(page);
        const visitor = new ConsentVisitor(page);
        await visitor.decideOffTheRecord();
        await storefront.open();

        await visitor.choose(['Statistics']);

        await expect.poll(() => tags.uet()).toHaveLength(2);
        expect((await tags.uet())[1]).toEqual({ command: 'consent', action: 'update', values: { ad_storage: 'denied' } });
        await expect.poll(() => tags.clarity()).toHaveLength(2);
        expect((await tags.clarity())[1]?.values).toEqual({ ad_Storage: 'denied', analytics_Storage: 'granted' });
        await evidence('Microsoft tags told: analytics granted, advertising denied', page);
    });

    test('Accept all grants advertising to the advertising tag', {
        tag: READONLY_TAG,
    }, async ({ storefront, page }) => {
        const tags = new MicrosoftTags(page);
        const visitor = new ConsentVisitor(page);
        await visitor.decideOffTheRecord();
        await storefront.open();

        await visitor.decide('Accept all');

        await expect.poll(() => tags.uet()).toHaveLength(2);
        expect((await tags.uet())[1]).toEqual({ command: 'consent', action: 'update', values: { ad_storage: 'granted' } });
        expect((await tags.clarity()).at(-1)?.values).toEqual({ ad_Storage: 'granted', analytics_Storage: 'granted' });
    });
});
