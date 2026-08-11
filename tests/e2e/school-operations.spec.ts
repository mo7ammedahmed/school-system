import { expect, test, type Page } from '@playwright/test';

async function loginAsAdmin(page: Page): Promise<void> {
    await page.goto('/login');
    // Wait for the React-rendered email input to be available
    await page.waitForSelector('input[name="email"]');
    await page.fill('input[name="email"]', 'admin@school.test');
    await page.fill('input[name="password"]', 'password');
    await Promise.all([
        page.waitForURL('**/dashboard'),
        page.click('button[type="submit"]'),
    ]);
}

test.beforeEach(async ({ page }) => {
    await loginAsAdmin(page);
});

test('admin dashboard exposes the school day operations', async ({ page }) => {
    const operations = page.getByRole('region', {
        name: 'Run the school day',
    });

    await expect(operations).toBeVisible();
    await expect(
        operations.getByRole('link', { name: /Take attendance/i }),
    ).toBeVisible();
    await expect(
        operations.getByRole('link', { name: /Open gradebook/i }),
    ).toBeVisible();
    await expect(
        operations.getByRole('link', { name: /Manage students/i }),
    ).toBeVisible();
    await expect(
        operations.getByRole('link', { name: /Review invoices/i }),
    ).toBeVisible();
});

test('student records preserve compound filters', async ({ page }) => {
    await page.goto('/students');
    await page.getByLabel('Search').fill('Sara');
    await Promise.all([
        page.waitForURL(/search=Sara/),
        page.getByRole('button', { name: 'Search records' }).click(),
    ]);

    await page.getByLabel('Status').selectOption('active');
    await page.waitForURL(/status=active/);

    const url = new URL(page.url());
    expect(url.searchParams.get('search')).toBe('Sara');
    expect(url.searchParams.get('status')).toBe('active');
});

test('attendance context switches load the matching roster', async ({ page }) => {
    await page.goto('/attendance');

    const initialCount = await page
        .getByRole('table', { name: 'Attendance roster' })
        .locator('tbody tr')
        .count();
    const classSelect = page.getByLabel('Class');
    const options = await classSelect.locator('option').count();

    expect(options).toBeGreaterThan(1);
    await classSelect.selectOption({ index: 1 });
    await page.waitForURL(/school_class_id=/);

    const nextCount = await page
        .getByRole('table', { name: 'Attendance roster' })
        .locator('tbody tr')
        .count();
    expect(nextCount).not.toBe(initialCount);
    await expect(page.getByText(new RegExp(`${nextCount} student`))).toBeVisible();
});

test('student table scrolls locally without document overflow on phones', async ({
    page,
}) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/students');

    await expect(page.getByText(/4 student records/i)).toBeVisible();
    await expect(
        page.getByRole('table', { name: 'Student records' }),
    ).toBeVisible();

    const dimensions = await page.evaluate(() => {
        const region = document.querySelector<HTMLElement>('[data-table-scroll]');

        return {
            pageScrollWidth: document.documentElement.scrollWidth,
            pageClientWidth: document.documentElement.clientWidth,
            tableScrollWidth: region?.scrollWidth ?? 0,
            tableClientWidth: region?.clientWidth ?? 0,
        };
    });

    expect(dimensions.pageScrollWidth).toBeLessThanOrEqual(
        dimensions.pageClientWidth,
    );
    expect(dimensions.tableScrollWidth).toBeGreaterThan(
        dimensions.tableClientWidth,
    );
});

test('core school ledgers use named semantic table regions', async ({ page }) => {
    const ledgers = [
        ['/students', 'Student records'],
        ['/teachers', 'Teacher records'],
        ['/attendance', 'Attendance roster'],
        ['/grades', 'Grade ledger'],
        ['/invoices', 'Invoice ledger'],
    ] as const;

    for (const [path, name] of ledgers) {
        await page.goto(path);
        await expect(page.getByRole('table', { name })).toBeVisible();
        await expect(page.locator('[data-table-scroll]')).toHaveCount(1);
    }
});

test('wide empty ledgers keep their guidance inside the visible table viewport', async ({
    page,
}) => {
    await page.setViewportSize({ width: 768, height: 1024 });
    await page.goto('/invoices?status=void');

    const emptyState = page.locator('.school-table-empty');
    await expect(emptyState).toBeVisible();

    const bounds = await page.evaluate(() => {
        const region = document
            .querySelector<HTMLElement>('[data-table-scroll]')
            ?.getBoundingClientRect();
        const empty = document
            .querySelector<HTMLElement>('.school-table-empty')
            ?.getBoundingClientRect();

        return {
            regionLeft: region?.left ?? 0,
            regionRight: region?.right ?? 0,
            emptyLeft: empty?.left ?? 0,
            emptyRight: empty?.right ?? 0,
        };
    });

    expect(bounds.emptyLeft).toBeGreaterThanOrEqual(bounds.regionLeft);
    expect(bounds.emptyRight).toBeLessThanOrEqual(bounds.regionRight + 1);
});
