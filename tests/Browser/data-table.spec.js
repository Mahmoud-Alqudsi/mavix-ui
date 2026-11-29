import { test, expect } from '@playwright/test';
import { directions, open } from './helpers.js';

/** Text of the name column (second column, after the selection checkbox) for visible rows. */
const names = async (page) =>
    (await page.locator('tbody tr:visible td:nth-child(2)').allTextContents()).map((text) => text.trim());

for (const mode of directions) {
    test.describe(`data table · ${mode.name}`, () => {
        test('shows the first page with a summary and page indicator', async ({ page }) => {
            await open(page, 'data-table', mode);

            expect(await names(page)).toEqual(['Olivia', 'Bob', 'Mallory', 'Alice', 'Judy']);
            await expect(page.getByText('Showing 1 to 5 of 13')).toBeVisible();
            await expect(page.getByText('Page 1 of 3')).toBeVisible();
            await expect(page.getByRole('button', { name: 'Previous' })).toBeDisabled();
        });

        test('searches the searchable columns, resets the page and announces the count', async ({ page }) => {
            await open(page, 'data-table', mode);

            const search = page.getByRole('searchbox', { name: 'Search the table' });

            await page.getByRole('button', { name: 'Next' }).click();
            await expect(page.getByText('Page 2 of 3')).toBeVisible();

            await search.fill('admin');
            expect((await names(page)).sort()).toEqual(['Alice', 'Grace', 'Olivia']);
            await expect(page.getByText('Page 1 of 1')).toBeVisible();
            await expect(page.getByRole('status').filter({ hasText: '3 results' })).toHaveCount(1);

            await search.fill('pend');
            expect((await names(page)).sort()).toEqual(['Bob', 'Carol', 'Erin', 'Ivan']);
        });

        test('shows an empty state when nothing matches', async ({ page }) => {
            await open(page, 'data-table', mode);

            await page.getByRole('searchbox', { name: 'Search the table' }).fill('zzzz');

            await expect(page.getByRole('cell', { name: 'No results found' })).toBeVisible();
            await expect(page.getByText('Page 1 of 1')).toBeVisible();
        });

        test('sorts ascending, descending, then back to the original order', async ({ page }) => {
            await open(page, 'data-table', mode);

            const header = page.getByRole('columnheader', { name: /Name/ });

            await page.getByRole('button', { name: 'Sort by Name' }).click();
            await expect(header).toHaveAttribute('aria-sort', 'ascending');
            expect(await names(page)).toEqual(['Alice', 'Bob', 'Carol', 'Dave', 'Erin']);

            await page.getByRole('button', { name: 'Sort by Name' }).click();
            await expect(header).toHaveAttribute('aria-sort', 'descending');
            expect(await names(page)).toEqual(['Olivia', 'Niaj', 'Mallory', 'Judy', 'Ivan']);

            await page.getByRole('button', { name: 'Sort by Name' }).click();
            await expect(header).toHaveAttribute('aria-sort', 'none');
            expect(await names(page)).toEqual(['Olivia', 'Bob', 'Mallory', 'Alice', 'Judy']);
        });

        test('sorts numeric columns numerically', async ({ page }) => {
            await open(page, 'data-table', mode);

            await page.getByRole('button', { name: 'Sort by Score' }).click();
            await page.getByRole('button', { name: 'Sort by Score' }).click();

            expect(await names(page)).toEqual(['Grace', 'Olivia', 'Alice', 'Judy', 'Dave']);
        });

        test('changes the page size and navigates between pages', async ({ page }) => {
            await open(page, 'data-table', mode);

            await page.getByRole('combobox', { name: 'Rows per page' }).selectOption('10');
            await expect(page.getByText('Page 1 of 2')).toBeVisible();
            expect(await names(page)).toHaveLength(10);

            await page.getByRole('button', { name: 'Next' }).click();
            expect(await names(page)).toHaveLength(3);
            await expect(page.getByRole('button', { name: 'Next' })).toBeDisabled();
        });

        test('selects rows across pages and reports the selection', async ({ page }) => {
            await open(page, 'data-table', mode);

            const headerBox = page.getByRole('checkbox', { name: 'Select all rows on this page' });
            const bulk = page.getByRole('button', { name: 'Delete selected' });

            await expect(bulk).toBeHidden();

            await page.getByRole('checkbox', { name: 'Select row Olivia' }).check();
            await expect(page.getByText('1 selected')).toBeVisible();
            await expect(bulk).toBeVisible();
            await expect(headerBox).toHaveJSProperty('indeterminate', true);

            await headerBox.check();
            await expect(page.getByText('5 selected')).toBeVisible();
            await expect(headerBox).toBeChecked();

            await page.getByRole('button', { name: 'Next' }).click();
            await expect(headerBox).not.toBeChecked();
            await expect(page.getByText('5 selected')).toBeVisible();

            await page.getByRole('checkbox', { name: 'Select row Carol' }).check();
            await expect(page.getByText('6 selected')).toBeVisible();
            await expect(page.locator('input[type=hidden][name="users[]"]')).toHaveCount(6);
            expect(await page.evaluate(() => window.__selection.selected.length)).toBe(6);

            await page.getByRole('button', { name: 'Clear selection' }).click();
            await expect(bulk).toBeHidden();
            await expect(page.locator('input[type=hidden][name="users[]"]')).toHaveCount(0);
        });

        test('keeps the selection while searching', async ({ page }) => {
            await open(page, 'data-table', mode);

            await page.getByRole('checkbox', { name: 'Select row Olivia' }).check();
            await page.getByRole('searchbox', { name: 'Search the table' }).fill('pend');
            await expect(page.getByText('1 selected')).toBeVisible();

            await page.getByRole('searchbox', { name: 'Search the table' }).fill('');
            await expect(page.getByRole('checkbox', { name: 'Select row Olivia' })).toBeChecked();
        });

        test('renders row actions and aligns numeric cells to the logical end', async ({ page }) => {
            await open(page, 'data-table', mode);

            await expect(page.getByRole('link', { name: 'View' })).toHaveCount(5);
            await expect(page.getByRole('link', { name: 'View' }).first()).toHaveAttribute('href', '#user-1');

            const align = await page.locator('tbody tr:visible td:nth-child(5)').first()
                .evaluate((cell) => getComputedStyle(cell).textAlign);
            expect(align).toBe('end');
        });
    });
}
