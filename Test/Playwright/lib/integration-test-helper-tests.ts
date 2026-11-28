import {test, expect, configureTheme, openPage, adminPath} from './integration-test-helper';

export function defineIntegrationTestHelperTests(theme: string) {
    test.beforeEach(async function ({page}) {
        await configureTheme(page, theme);
    });

    test('renders the homepage without errors', async function ({page, pageErrors}) {
        await openPage(page, '/');
        await expect(page.locator('body')).toBeVisible();
        await expect(page.locator('footer').first()).toBeAttached();
        expect(pageErrors).toEqual([]);
    });

    test('renders the search results page without errors', async function ({page, pageErrors}) {
        await openPage(page, '/catalogsearch/result/?q=test');
        await expect(page.locator('h1').first()).toBeVisible();
        expect(pageErrors).toEqual([]);
    });

    test('renders the admin login page', async function ({page}) {
        await openPage(page, '/' + adminPath() + '/');
        await expect(page.locator('#username')).toBeVisible();
        await expect(page.locator('#login')).toBeVisible();
    });
}
