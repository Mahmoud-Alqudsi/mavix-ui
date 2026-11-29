import { test, expect } from '@playwright/test';
import { directions, focusIsWithin, open } from './helpers.js';

const sidebar = (page) => page.locator('#app-sidebar');

for (const mode of directions) {
    test.describe(`app layout (desktop) · ${mode.name}`, () => {
        test.use({ viewport: { width: 1280, height: 800 } });

        test('shows the sidebar on the logical start edge with the page offset to match', async ({ page }) => {
            await open(page, 'app-layout', mode);

            const box = await sidebar(page).boundingBox();
            const viewport = page.viewportSize();

            expect(Math.round(box.width)).toBe(256);
            if (mode.dir === 'ltr') expect(Math.abs(box.x)).toBeLessThan(2);
            else expect(Math.abs(box.x + box.width - viewport.width)).toBeLessThan(2);

            const offset = await page.locator('main').evaluate((main) => getComputedStyle(main.parentElement).paddingInlineStart);
            expect(offset).toBe('256px');
            await expect(page.getByRole('link', { name: 'Home' })).toHaveAttribute('aria-current', 'page');
        });

        test('collapses to icons, hides labels visually and remembers the choice', async ({ page }) => {
            await open(page, 'app-layout', mode);

            const toggle = page.getByRole('button', { name: 'Collapse sidebar' });
            await expect(page.getByText('Acme', { exact: true })).toBeVisible();

            await toggle.click();
            await expect(page.getByRole('button', { name: 'Expand sidebar' })).toHaveAttribute('aria-expanded', 'false');
            await expect(page.getByText('Acme', { exact: true })).toBeHidden();
            await expect.poll(async () => Math.round((await sidebar(page).boundingBox()).width)).toBe(64);

            const homeBox = await page.getByRole('link', { name: 'Home' }).boundingBox();
            expect(homeBox.width).toBeLessThan(64);
            await expect(page.getByRole('link', { name: 'Home' })).toHaveAttribute('title', 'Home');

            await expect.poll(() => page.locator('main').evaluate((main) => getComputedStyle(main.parentElement).paddingInlineStart)).toBe('64px');

            await open(page, 'app-layout', mode);
            await expect.poll(async () => Math.round((await sidebar(page).boundingBox()).width)).toBe(64);

            await page.getByRole('button', { name: 'Expand sidebar' }).click();
            await expect.poll(async () => Math.round((await sidebar(page).boundingBox()).width)).toBe(256);
        });

        test('the skip link moves focus to the main content', async ({ page }) => {
            await open(page, 'app-layout', mode);

            await page.keyboard.press('Tab');
            const skip = page.getByRole('link', { name: 'Skip to content' });
            await expect(skip).toBeFocused();
            await expect(skip).toBeVisible();

            await page.keyboard.press('Enter');
            await expect(page.locator('#main')).toBeFocused();
        });
    });

    test.describe(`app layout (mobile) · ${mode.name}`, () => {
        test.use({ viewport: { width: 390, height: 800 } });

        test('keeps the sidebar off-canvas and unreachable until the menu button opens it', async ({ page }) => {
            await open(page, 'app-layout', mode);

            await expect(sidebar(page)).toHaveAttribute('inert');
            const closed = await sidebar(page).boundingBox();
            if (mode.dir === 'ltr') expect(closed.x + closed.width).toBeLessThanOrEqual(1);
            else expect(closed.x).toBeGreaterThanOrEqual(page.viewportSize().width - 1);

            const menu = page.getByRole('button', { name: 'Open menu' });
            await menu.click();

            await expect(sidebar(page)).not.toHaveAttribute('inert');
            await expect(menu).toHaveAttribute('aria-expanded', 'true');
            await expect(page.getByRole('link', { name: 'Users' })).toBeVisible();
        });

        test('traps focus in the open drawer and closes with Escape, restoring focus', async ({ page }) => {
            await open(page, 'app-layout', mode);

            const menu = page.getByRole('button', { name: 'Open menu' });
            await menu.click();
            await expect.poll(() => focusIsWithin(page, '#app-sidebar')).toBe(true);

            for (let step = 0; step < 8; step++) {
                await page.keyboard.press('Tab');
                expect(await focusIsWithin(page, '#app-sidebar')).toBe(true);
            }

            await page.keyboard.press('Escape');
            await expect(sidebar(page)).toHaveAttribute('inert');
            await expect(menu).toBeFocused();
        });

        test('closes from the overlay and from the close button, and shows labels even if collapsed on desktop', async ({ page }) => {
            await page.addInitScript(() => localStorage.setItem('mavix-ui.sidebar', 'collapsed'));
            await open(page, 'app-layout', mode);

            await page.getByRole('button', { name: 'Open menu' }).click();
            await expect(page.getByText('Acme', { exact: true })).toBeVisible();

            await page.getByRole('button', { name: 'Close menu' }).click();
            await expect(sidebar(page)).toHaveAttribute('inert');

            await page.getByRole('button', { name: 'Open menu' }).click();
            await page.mouse.click(mode.dir === 'ltr' ? 380 : 10, 400);
            await expect(sidebar(page)).toHaveAttribute('inert');
        });
    });
}
