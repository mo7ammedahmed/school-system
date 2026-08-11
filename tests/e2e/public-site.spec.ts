import { expect, test } from '@playwright/test';

const publicPages = [
    { name: 'Home', path: '/' },
    { name: 'About', path: '/about' },
    { name: 'Programs', path: '/programs' },
    { name: 'Contact', path: '/contact' },
];

for (const publicPage of publicPages) {
    test(`${publicPage.name} has the shared public semantic structure`, async ({ page }) => {
        await page.goto(publicPage.path);

        await expect(page.locator('.public-site')).toBeVisible();
        await expect(page.locator('h1')).toHaveCount(1);
        await expect(page.locator('main#public-main')).toHaveCount(1);
        await expect(page.getByRole('link', { name: 'Skip to content' })).toHaveAttribute(
            'href',
            '#public-main',
        );

        const activeLink = page.locator('nav[aria-label="Primary navigation"] [aria-current="page"]');
        await expect(activeLink).toHaveCount(1);
    });
}

test('public pages do not overflow at mobile width', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });

    for (const publicPage of publicPages) {
        await page.goto(publicPage.path);
        await expect(page.locator('.public-site')).toBeVisible();

        const hasHorizontalOverflow = await page.evaluate(
            () => document.documentElement.scrollWidth > document.documentElement.clientWidth,
        );

        expect(hasHorizontalOverflow, `${publicPage.path} has horizontal overflow`).toBe(false);
    }
});

test('mobile navigation is a keyboard-safe dialog', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/');

    const openButton = page.getByRole('button', { name: 'Open menu' });
    await openButton.click();

    await expect(page.getByRole('dialog', { name: 'Primary navigation' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Close menu' })).toBeFocused();

    await page.keyboard.press('Escape');

    await expect(page.getByRole('dialog', { name: 'Primary navigation' })).toHaveCount(0);
    await expect(openButton).toBeFocused();
});

test('skip link moves keyboard focus to public content', async ({ page }) => {
    await page.goto('/');

    const skipLink = page.getByRole('link', { name: 'Skip to content' });
    await expect(page.locator('.public-site > .public-skip-link:first-child')).toHaveCount(1);
    await skipLink.focus();
    await expect(skipLink).toBeFocused();

    await page.keyboard.press('Enter');
    await expect(page.locator('main#public-main')).toBeFocused();
});

test('reduced-motion preference disables cinematic movement', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');

    const motion = await page.evaluate(() => {
        const title = document.querySelector<HTMLElement>('.public-home-title span');
        const aperture = document.querySelector<HTMLElement>('.campus-scene-aperture');
        const reveal = document.querySelector<HTMLElement>('.reveal');

        return {
            titleDuration: title ? parseFloat(getComputedStyle(title).animationDuration) : 1,
            apertureDuration: aperture
                ? parseFloat(getComputedStyle(aperture).animationDuration)
                : 1,
            revealOpacity: reveal ? getComputedStyle(reveal).opacity : '0',
            revealTransform: reveal ? getComputedStyle(reveal).transform : 'missing',
        };
    });

    expect(motion.titleDuration).toBeLessThanOrEqual(0.001);
    expect(motion.apertureDuration).toBeLessThanOrEqual(0.001);
    expect(motion.revealOpacity).toBe('1');
    expect(motion.revealTransform).toBe('none');
});

test('homepage reflows when text is enlarged to 200 percent', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/');
    await page.evaluate(() => {
        document.documentElement.style.fontSize = '200%';
    });

    const layout = await page.evaluate(() => ({
        overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth,
        headingVisible: Boolean(document.querySelector('h1')?.getClientRects().length),
    }));

    expect(layout.overflow).toBe(false);
    expect(layout.headingVisible).toBe(true);
});

test('admissions form exposes browser and assistive-technology metadata', async ({ page }) => {
    await page.goto('/contact');

    await expect(page.locator('#lead-name')).toHaveAttribute('name', 'name');
    await expect(page.locator('#lead-name')).toHaveAttribute('autocomplete', 'name');
    await expect(page.locator('#lead-email')).toHaveAttribute('name', 'email');
    await expect(page.locator('#lead-email')).toHaveAttribute('autocomplete', 'email');
    await expect(page.locator('#lead-phone')).toHaveAttribute('name', 'phone');
    await expect(page.locator('#lead-phone')).toHaveAttribute('autocomplete', 'tel');
    await expect(page.locator('#lead-phone')).toHaveAttribute('inputmode', 'tel');
    await expect(page.locator('#lead-grade')).toHaveAttribute('name', 'grade_level');
    await expect(page.locator('#lead-message')).toHaveAttribute('name', 'message');
});
