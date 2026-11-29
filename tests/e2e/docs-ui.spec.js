import { test, expect } from '@playwright/test';

function buttonColors(locator) {
    return locator.evaluate((element) => {
        const style = getComputedStyle(element);
        return {
            background: style.backgroundColor,
            text: style.color,
            border: style.borderTopColor,
        };
    });
}

test('current platform button matches portable in normal and hover states', async ({ page }) => {
    await page.goto('/docs/start/introduction');

    const windows = page.locator('a.download-btn[data-platform="windows"]');
    const portable = page.locator('a.download-btn', { hasText: 'نسخه پرتابل' });

    await expect(windows).toBeVisible();
    await expect(portable).toBeVisible();

    expect(await buttonColors(windows)).toEqual(await buttonColors(portable));

    await windows.hover();
    const windowsHover = await buttonColors(windows);

    await portable.hover();
    const portableHover = await buttonColors(portable);

    expect(windowsHover).toEqual(portableHover);
});

test('one TOC click applies active color and aria-current immediately', async ({ page }) => {
    await page.goto('/docs/start/introduction');

    const link = page.locator('.toc-link[data-target="sec-5"]');
    await link.click();

    await expect(link).toHaveClass(/active/);
    await expect(link).toHaveAttribute('aria-current', 'location');

    await page.waitForTimeout(650);

    await expect(link).toHaveClass(/active/);
    await expect(link).toHaveAttribute('aria-current', 'location');

    const color = await link.evaluate((element) => getComputedStyle(element).color);
    expect(color).toBe('rgb(2, 132, 199)');
});

test('TOC click shows a gray underline for two seconds and removes it', async ({ page }) => {
    await page.goto('/docs/start/introduction');

    await page.locator('.toc-link[data-target="sec-4"]').click();
    const heading = page.locator('#sec-4');

    await expect(heading).toHaveClass(/toc-flash/);

    await page.waitForTimeout(320);
    const underline = await heading.evaluate((element) => {
        const style = getComputedStyle(element, '::after');
        return { color: style.backgroundColor, width: parseFloat(style.width) };
    });

    expect(underline.color).toBe('rgb(228, 228, 231)');
    expect(underline.width).toBeGreaterThan(0);

    await expect(heading).not.toHaveClass(/toc-flash/, { timeout: 2500 });
});

test('back to top returns to the real page top and shows the promo banner', async ({ page }) => {
    await page.goto('/docs/start/introduction');
    await expect(page.locator('.promo-banner')).toBeVisible();

    await page.evaluate(() => {
        const scroller = document.querySelector('.content-scroll');
        scroller.scrollTop = scroller.scrollHeight;
        window.scrollTo(0, document.body.scrollHeight);
    });

    await page.locator('.toc-top').click();

    await expect.poll(() => page.evaluate(() => document.querySelector('.content-scroll').scrollTop)).toBe(0);
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
    await expect(page.locator('.promo-banner')).toBeInViewport();
});

test('TOC stays visible at every width and shows the page title when no headings exist', async ({ page }) => {
    await page.goto('/docs/start/toc-empty');

    for (const width of [1440, 1100, 800]) {
        await page.setViewportSize({ width, height: 900 });
        const toc = page.locator('aside.toc');

        await expect(toc).toBeVisible();
        await expect(toc.locator('.toc-link[data-target="doc-title"]')).toHaveText('صفحه بدون تیتر');

        const display = await toc.evaluate((element) => getComputedStyle(element).display);
        expect(display).toBe('flex');

        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow).toBeLessThanOrEqual(0);
    }
});
