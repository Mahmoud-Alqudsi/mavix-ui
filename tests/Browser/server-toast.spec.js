import { test, expect } from '@playwright/test';
import { directions, open } from './helpers.js';

for (const mode of directions) {
    test.describe(`server toast · ${mode.name}`, () => {
        test('shows toasts flashed by the server on page load', async ({ page }) => {
            await open(page, 'server-toast', mode);

            await expect(page.getByText('Saved from server')).toBeVisible();
            await expect(page.getByText('Saved', { exact: true })).toBeVisible();
            await expect(page.getByText('Disappears soon')).toBeVisible();
        });

        test('timed toasts disappear while a zero-duration toast stays until closed', async ({ page }) => {
            await open(page, 'server-toast', mode);

            await expect(page.getByText('Disappears soon')).toBeHidden({ timeout: 4000 });
            await page.waitForTimeout(800);
            await expect(page.getByText('Saved from server')).toBeVisible();

            await page.locator('[aria-live=polite]').getByRole('button', { name: 'Close' }).click();
            await expect(page.getByText('Saved from server')).toBeHidden();
        });
    });
}
