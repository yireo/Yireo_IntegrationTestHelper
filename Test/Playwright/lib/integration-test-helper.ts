import {test as baseTest, expect, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const adminPath = (): string => (process.env.ADMIN_PATH ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

const PHP_ERROR_MARKERS = ['Fatal error', 'Exception #0', 'Parse error', 'There has been an error processing your request'];

export const test = baseTest.extend<{ pageErrors: string[] }>({
    pageErrors: async ({page}, use) => {
        const pageErrors: string[] = [];
        page.on('pageerror', error => pageErrors.push(error.message));
        await use(pageErrors);
    },
});

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configureTheme(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + process.env.TEST_TOKEN, {
        form: {
            config: JSON.stringify({theme, config: {}}),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function openPage(page: Page, path: string) {
    const response = await page.goto(path, {waitUntil: 'load'});
    expect(response, `Response of ${path}`).not.toBeNull();
    expect(response!.status(), `Status of ${path}`).toBe(200);

    const content = await page.content();
    for (const marker of PHP_ERROR_MARKERS) {
        expect(content, `Page ${path} contains "${marker}"`).not.toContain(marker);
    }
}

export {expect};
