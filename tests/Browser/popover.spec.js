import { test, expect } from '@playwright/test';
import { directions, open } from './helpers.js';

for (const mode of directions) {
    test.describe(`popover · ${mode.name}`, () => {
        test('opens, moves focus inside, and Escape returns focus to the trigger', async ({ page }) => {
            await open(page, 'popover', mode);

            const trigger = page.getByRole('button', { name: 'Details' });

            await expect(page.getByText('Popover body text')).toBeHidden();
            await trigger.click();

            await expect(page.getByText('Popover body text')).toBeVisible();
            await expect(trigger).toHaveAttribute('aria-expanded', 'true');
            const controls = await trigger.getAttribute('aria-controls');
            expect(controls).toMatch(/^popover-/);
            await expect(page.locator(`#${controls}`)).toBeVisible();
            await expect(page.getByRole('textbox', { name: 'Note' })).toBeFocused();

            await page.keyboard.press('Escape');
            await expect(page.getByText('Popover body text')).toBeHidden();
            await expect(trigger).toBeFocused();
            await expect(trigger).toHaveAttribute('aria-expanded', 'false');
        });

        test('stays open when clicking its own non-focusable content', async ({ page }) => {
            await open(page, 'popover', mode);

            await page.getByRole('button', { name: 'Details' }).click();
            await page.getByText('Popover body text').click();

            await expect(page.getByText('Popover body text')).toBeVisible();
        });

        test('closes on an outside click and when focus leaves it', async ({ page }) => {
            await open(page, 'popover', mode);

            const trigger = page.getByRole('button', { name: 'Details' });

            await trigger.click();
            await page.locator('#outside').click();
            await expect(page.getByText('Popover body text')).toBeHidden();

            await trigger.click();
            await expect(page.getByRole('textbox', { name: 'Note' })).toBeFocused();
            await page.locator('#outside').focus();
            await expect(page.getByText('Popover body text')).toBeHidden();
        });

        test('aligns to the logical start or end edge of the trigger', async ({ page }) => {
            await open(page, 'popover', mode);

            const start = page.getByRole('button', { name: 'Details' });
            await start.click();
            const startTrigger = await start.boundingBox();
            const startPanel = await page.getByText('Popover body text').locator('xpath=..').boundingBox();
            if (mode.dir === 'ltr') expect(Math.abs(startPanel.x - startTrigger.x)).toBeLessThan(2);
            else expect(Math.abs(startPanel.x + startPanel.width - (startTrigger.x + startTrigger.width))).toBeLessThan(2);

            await page.keyboard.press('Escape');

            const end = page.getByRole('button', { name: 'More' });
            await end.click();
            const endTrigger = await end.boundingBox();
            const endPanel = await page.getByText('Second popover').locator('xpath=..').boundingBox();
            if (mode.dir === 'ltr') expect(Math.abs(endPanel.x + endPanel.width - (endTrigger.x + endTrigger.width))).toBeLessThan(2);
            else expect(Math.abs(endPanel.x - endTrigger.x)).toBeLessThan(2);
        });
    });
}
