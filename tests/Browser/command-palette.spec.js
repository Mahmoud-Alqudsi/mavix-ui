import { test, expect } from '@playwright/test';
import { directions, focusIsWithin, open } from './helpers.js';

for (const mode of directions) {
    test.describe(`command palette · ${mode.name}`, () => {
        test('Ctrl+K toggles it, focuses the search box and traps focus', async ({ page }) => {
            await open(page, 'command-palette', mode);

            const dialog = page.getByRole('dialog', { name: 'Command palette' });
            await expect(dialog).toBeHidden();

            await page.keyboard.press('Control+k');
            await expect(dialog).toBeVisible();
            await expect(page.getByRole('combobox', { name: 'Command palette' })).toBeFocused();

            for (let step = 0; step < 4; step++) {
                await page.keyboard.press('Tab');
                expect(await focusIsWithin(page, '[role=dialog]')).toBe(true);
            }

            await page.keyboard.press('Control+k');
            await expect(dialog).toBeHidden();
        });

        test('opens from an event, lists grouped commands and closes with Escape or the backdrop', async ({ page }) => {
            await open(page, 'command-palette', mode);

            await page.getByRole('button', { name: 'Open palette' }).click();

            await expect(page.getByRole('option')).toHaveCount(5);
            await expect(page.getByRole('dialog').getByText('Navigate', { exact: true })).toBeVisible();
            await expect(page.getByRole('dialog').getByText('Actions', { exact: true })).toBeVisible();
            await expect(page.getByRole('option', { name: /Profile/ })).toContainText('G P');

            await page.keyboard.press('Escape');
            await expect(page.getByRole('dialog')).toBeHidden();

            await page.getByRole('button', { name: 'Open palette' }).click();
            await page.mouse.click(4, 4);
            await expect(page.getByRole('dialog')).toBeHidden();
        });

        test('filters by label, group and keywords, with an empty state', async ({ page }) => {
            await open(page, 'command-palette', mode);

            await page.keyboard.press('Control+k');
            const input = page.getByRole('combobox', { name: 'Command palette' });

            await input.fill('dark');
            await expect(page.getByRole('option')).toHaveText(['Toggle theme']);

            await input.fill('navigate prof');
            await expect(page.getByRole('option')).toHaveText([/Profile/]);

            await input.fill('zzz');
            await expect(page.getByRole('option')).toHaveCount(0);
            await expect(page.getByRole('status').filter({ hasText: 'No results found' })).toBeVisible();
        });

        test('arrow keys move the active option and Enter runs it (navigation)', async ({ page }) => {
            await open(page, 'command-palette', mode);

            await page.keyboard.press('Control+k');
            const input = page.getByRole('combobox', { name: 'Command palette' });

            await expect(page.getByRole('option').first()).toHaveAttribute('aria-selected', 'true');
            await page.keyboard.press('ArrowDown');
            await expect(page.getByRole('option').nth(1)).toHaveAttribute('aria-selected', 'true');
            await expect(input).toHaveAttribute('aria-activedescendant', /-option-1$/);

            await page.keyboard.press('ArrowUp');
            await page.keyboard.press('ArrowUp');
            await expect(page.getByRole('option').last()).toHaveAttribute('aria-selected', 'true');

            await page.keyboard.press('Enter');
            await expect(page.getByRole('dialog')).toBeHidden();
            expect(await page.evaluate(() => location.hash)).toBe('#logout');
        });

        test('event commands dispatch an event instead of navigating', async ({ page }) => {
            await open(page, 'command-palette', mode);

            await page.keyboard.press('Control+k');
            await page.getByRole('option', { name: 'Toggle theme' }).click();

            const detail = await page.evaluate(() => window.__palette);
            expect(detail.name).toBe('main');
            expect(detail.item.event).toBe('toggle-theme');
        });

        test('never follows javascript: links', async ({ page }) => {
            await open(page, 'command-palette', mode);

            await page.keyboard.press('Control+k');
            await page.getByRole('option', { name: 'Unsafe link' }).click();

            expect(await page.evaluate(() => window.__pwned)).toBeUndefined();
        });
    });
}
