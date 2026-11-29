import { test, expect } from '@playwright/test';
import { directions, open } from './helpers.js';

const pasteInto = (locator, text) =>
    locator.evaluate((element, value) => {
        const data = new DataTransfer();
        data.setData('text', value);
        element.dispatchEvent(new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true }));
    }, text);

for (const mode of directions) {
    test.describe(`form controls · ${mode.name}`, () => {
        test('radio group: arrow keys move the selection', async ({ page }) => {
            await open(page, 'form-controls', mode);

            const group = page.getByRole('radiogroup', { name: 'Plan' });
            await expect(group.getByRole('radio', { name: 'Free' })).toBeChecked();

            await group.getByRole('radio', { name: 'Free' }).focus();
            await page.keyboard.press('ArrowDown');
            await expect(group.getByRole('radio', { name: 'Pro' })).toBeChecked();
        });

        test('OTP: typing fills boxes, advances and reports completion', async ({ page }) => {
            await open(page, 'form-controls', mode);

            await page.locator('#otp-code').focus();
            await page.keyboard.type('123456');

            await expect(page.locator('input[type=hidden][name=code]')).toHaveValue('123456');
            expect(await page.evaluate(() => window.__otp)).toEqual({ name: 'code', value: '123456' });
            await expect(page.getByRole('textbox', { name: 'Digit 6 of 6' })).toBeFocused();
        });

        test('OTP: rejects non-digits and Backspace goes back', async ({ page }) => {
            await open(page, 'form-controls', mode);

            await page.locator('#otp-code').focus();
            await page.keyboard.type('a');
            await expect(page.locator('input[type=hidden][name=code]')).toHaveValue('');

            await page.keyboard.type('12');
            await expect(page.getByRole('textbox', { name: 'Digit 3 of 6' })).toBeFocused();

            await page.keyboard.press('Backspace');
            await expect(page.getByRole('textbox', { name: 'Digit 2 of 6' })).toBeFocused();
            await expect(page.locator('input[type=hidden][name=code]')).toHaveValue('1');
        });

        test('OTP: pasting a full code distributes it, and boxes keep a left-to-right order', async ({ page }) => {
            await open(page, 'form-controls', mode);

            await pasteInto(page.locator('#otp-code'), '9 8-7 6 5 4');
            await expect(page.locator('input[type=hidden][name=code]')).toHaveValue('987654');

            const first = await page.getByRole('textbox', { name: 'Digit 1 of 6' }).boundingBox();
            const last = await page.getByRole('textbox', { name: 'Digit 6 of 6' }).boundingBox();
            expect(first.x).toBeLessThan(last.x);
        });

        test('tag input: adds with Enter and comma, ignores duplicates and enforces the maximum', async ({ page }) => {
            await open(page, 'form-controls', mode);

            const input = page.locator('#tags-tags');
            const hidden = page.locator('input[type=hidden][name="tags[]"]');

            await expect(hidden).toHaveCount(1);

            await input.fill('Blade');
            await input.press('Enter');
            await input.fill('LARAVEL');
            await input.press('Enter');
            await input.pressSequentially('alpine,');
            await expect(hidden).toHaveCount(3);

            await input.fill('php, tailwind');
            await input.press('Enter');
            await expect(hidden).toHaveCount(4);
            await expect(page.getByRole('button', { name: 'Remove tailwind' })).toHaveCount(0);
        });

        test('tag input: removes with the button and with Backspace, and announces changes', async ({ page }) => {
            await open(page, 'form-controls', mode);

            const input = page.locator('#tags-tags');
            const hidden = page.locator('input[type=hidden][name="tags[]"]');

            await input.fill('alpine');
            await input.press('Enter');
            await expect(page.getByRole('status').filter({ hasText: 'Added alpine' })).toHaveCount(1);

            await input.press('Backspace');
            await expect(hidden).toHaveCount(1);
            await expect(page.getByRole('status').filter({ hasText: 'Removed alpine' })).toHaveCount(1);

            await page.getByRole('button', { name: 'Remove laravel' }).click();
            await expect(hidden).toHaveCount(0);
            await expect(input).toBeFocused();
        });

        test('tag input: pasted lists become several tags', async ({ page }) => {
            await open(page, 'form-controls', mode);

            await pasteInto(page.locator('#tags-tags'), 'one,two\nthree');
            await expect(page.locator('input[type=hidden][name="tags[]"]')).toHaveCount(4);
        });

        test('rating: clicking fills the stars, keyboard changes the value, read-only has no inputs', async ({ page }) => {
            await open(page, 'form-controls', mode);

            const group = page.getByRole('radiogroup', { name: 'Rate us' });
            const filled = group.locator('svg.fill-current');

            await expect(filled).toHaveCount(0);
            await group.getByRole('radio', { name: '4 of 5' }).check({ force: true });
            await expect(filled).toHaveCount(4);

            // ArrowDown moves to the next option in DOM order in both text directions.
            await group.getByRole('radio', { name: '4 of 5' }).focus();
            await page.keyboard.press('ArrowDown');
            await expect(group.getByRole('radio', { name: '5 of 5' })).toBeChecked();
            await expect(filled).toHaveCount(5);

            await expect(page.getByRole('img', { name: 'Rated 3 out of 5' })).toBeVisible();
            await expect(page.getByRole('img', { name: 'Rated 3 out of 5' }).locator('input')).toHaveCount(0);
        });

        test('range: reflects the live value and responds to the keyboard', async ({ page }) => {
            await open(page, 'form-controls', mode);

            const range = page.locator('#range-volume');
            const output = page.locator('output[for=range-volume]');

            await expect(output).toHaveText('30%');
            await range.fill('70');
            await expect(output).toHaveText('70%');
            await expect(range).toHaveAttribute('aria-valuetext', '70%');

            await range.focus();
            await page.keyboard.press('Home');
            await expect(output).toHaveText('0%');
        });
    });
}
