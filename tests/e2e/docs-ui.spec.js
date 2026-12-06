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

test('home swaps fade the content without dimming the promo banner', async ({ page }) => {
    await page.goto('/');

    const main = page.locator('#main-content');
    const sidebar = page.locator('#sidebar');
    const body = page.locator('body');
    const content = { home: '.landing-hero', nav: '.doc-h1', changelog: '.changelog-page-head' };

    await main.evaluate((element) => {
        element.addEventListener('transitionrun', (event) => {
            if (event.propertyName === 'opacity') event.target.dataset.opacityTransition = 'started';
        });
    });

    for (const [from, to] of [['home', 'nav'], ['nav', 'home'], ['home', 'changelog'], ['changelog', 'home']]) {
        const link = page.locator(`[data-header-tab=${to}]`);
        const href = await link.evaluate((element) => element.href);
        let releaseRequest;
        const heldRequest = new Promise((resolve) => {
            releaseRequest = resolve;
        });
        await page.route(href, async (route) => {
            await heldRequest;
            await route.continue();
        }, { times: 1 });

        try {
            await link.click();
            await expect(link).toHaveAttribute('aria-current', 'page');
            await expect(main).toHaveClass(/is-navigating/);
            await expect(main.locator(content[from])).toHaveCSS('opacity', '0.55');

            if (from === 'home') {
                await expect(body).toHaveClass(/landing-route/);
                await expect(sidebar).toBeHidden();
            } else {
                await expect(body).not.toHaveClass(/landing-route/);
                await expect(sidebar).toBeVisible();
                const bannerIsUndimmed = await main.locator('.promo-banner-overlay').evaluate((element) => {
                    for (let ancestor = element; ancestor; ancestor = ancestor.parentElement) {
                        if (getComputedStyle(ancestor).opacity !== '1') return false;
                    }
                    return true;
                });
                expect(bannerIsUndimmed).toBe(true);
            }
        } finally {
            releaseRequest();
        }

        const incoming = main.locator(content[to]);
        await expect(incoming).toHaveAttribute('data-opacity-transition', 'started');
        await expect(incoming).toHaveCSS('opacity', '1');
        await expect(main).not.toHaveClass(/is-navigating/);

        if (to === 'home') {
            await expect(body).toHaveClass(/landing-route/);
            await expect(sidebar).toBeHidden();
        } else {
            await expect(body).not.toHaveClass(/landing-route/);
            await expect(sidebar).toBeVisible();
        }
    }
});

test('mobile homepage keeps its hamburger and search button on screen', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto('/');

    const menu = page.locator('#menuToggle');
    const search = page.locator('#mobileSearchButton');
    const sidebar = page.locator('#sidebar');
    await expect(page.locator('.header-search')).toBeHidden();
    await expect(menu).toBeInViewport({ ratio: 1 });
    await expect(search).toBeInViewport({ ratio: 1 });
    await expect(sidebar).toBeHidden();

    await menu.click();
    await expect(sidebar).toBeVisible();
    await expect(menu).toHaveAttribute('aria-expanded', 'true');
    await page.keyboard.press('Escape');
    await expect(sidebar).toBeHidden();
    await expect(menu).toBeFocused();

    await search.click();
    await expect(page.locator('#searchModal')).toBeVisible();
});

test('going back to home closes an open mobile drawer', async ({ page }) => {
    await page.setViewportSize({ width: 800, height: 900 });
    await page.goto('/');
    await page.locator('.landing-actions a[href$="/docs"]').click();
    await expect(page).toHaveURL(/\/docs\/start\/introduction$/);

    const menu = page.locator('#menuToggle');
    const overlay = page.locator('#drawerOverlay');
    await menu.click();
    await expect(overlay).toHaveClass(/open/);

    await page.goBack();
    await expect(page.locator('.landing-hero')).toBeVisible();
    await expect(menu).toBeVisible();
    await expect(page.locator('#sidebar')).toBeHidden();
    await expect(menu).toHaveAttribute('aria-expanded', 'false');
    await expect(overlay).not.toHaveClass(/open/);
});

test('landing album fits desktop and keeps carousel controls working', async ({ page }, testInfo) => {
    await page.goto('/');

    const gallery = page.locator('[data-landing-gallery]');
    const active = gallery.locator('[data-gallery-position="current"]');
    const next = gallery.locator('[data-gallery-step="1"]');
    const video = gallery.locator('video').first();
    const play = active.locator('[data-gallery-play]');
    const frame = active.locator('.landing-frame');

    await expect.poll(() => video.evaluate((element) => element.videoWidth)).toBe(406);
    await expect(gallery.locator('.landing-slide:not([inert])')).toHaveCount(1);

    await expect(next).toHaveCSS('width', '80px');
    await expect(frame).toBeInViewport({ ratio: 1 });
    const { width, height } = await frame.boundingBox();
    expect(width / height).toBeCloseTo(406 / 704, 2);
    await page.screenshot({ path: testInfo.outputPath('landing-desktop.png') });

    await play.click();
    await expect.poll(() => video.evaluate((element) => element.paused)).toBe(false);
    await expect(play).toHaveClass(/is-hidden/);

    await next.press('ArrowLeft');
    await expect.poll(() => video.evaluate((element) => element.paused)).toBe(true);
    await active.locator('[data-image-lightbox]').click();
    await expect(page.locator('.image-lightbox')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('.image-lightbox')).toBeHidden();

    const stage = gallery.locator('.landing-media-stage');
    await stage.dispatchEvent('pointerdown', { isPrimary: true, pointerId: 1, button: 0, clientX: 180, clientY: 100 });
    await stage.dispatchEvent('pointerup', { pointerId: 1, clientX: 100, clientY: 100 });
    await expect(active.locator('video')).toBeVisible();
    await expect(play).not.toHaveClass(/is-hidden/);
});

test('landing album stacks inset previews and scrolls on mobile', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 740 });
    await page.goto('/');

    const gallery = page.locator('[data-landing-gallery]');
    const slides = gallery.locator('.landing-slide');
    const scroller = page.locator('.content-scroll');
    const next = gallery.locator('[data-gallery-step="1"]');
    const video = slides.first().locator('video');
    await expect(next).toBeHidden();
    const grid = await gallery.locator('.landing-media-grid').boundingBox();
    expect(grid.x).toBe(16);
    expect(grid.width).toBe(358);
    await expect(gallery.locator('.landing-slide[inert]')).toHaveCount(0);
    await expect.poll(() => video.evaluate((element) => element.videoWidth)).toBe(406);

    const first = await slides.first().locator('.landing-frame').boundingBox();
    const second = await slides.nth(1).locator('.landing-frame').boundingBox();
    expect(first.width).toBeLessThan(grid.width);
    expect(first.height).toBeLessThan(400);
    expect(first.width / first.height).toBeCloseTo(406 / 704, 2);
    expect(second.width).toBeLessThanOrEqual(grid.width);
    expect(second.y - (first.y + first.height)).toBeGreaterThanOrEqual(24);

    const caption = slides.nth(1).locator('figcaption p');
    await expect(caption).toBeVisible();
    expect(await caption.evaluate((element) => element.getBoundingClientRect().height - parseFloat(getComputedStyle(element).lineHeight))).toBeLessThan(1);

    await page.mouse.move(195, 450);
    await page.mouse.wheel(0, 900);
    await expect.poll(() => scroller.evaluate((element) => element.scrollTop)).toBeGreaterThan(0);
    const image = slides.nth(1).locator('[data-image-lightbox]');
    await expect(image).toBeInViewport();
    await image.click();
    const lightbox = page.locator('.image-lightbox');
    const close = lightbox.locator('.image-lightbox-close');
    await expect(lightbox).toBeVisible();
    const closeBounds = await close.boundingBox();
    const imageBounds = await lightbox.locator('img').boundingBox();
    expect(closeBounds.x + closeBounds.width).toBe(378);
    expect(closeBounds.y + closeBounds.height).toBeLessThan(imageBounds.y);
    await close.click();
    await expect(lightbox).toBeHidden();

    await page.setViewportSize({ width: 767, height: 740 });
    await expect(next).toBeHidden();
    await expect(gallery.locator('.landing-slide[inert]')).toHaveCount(0);

    await page.setViewportSize({ width: 768, height: 740 });
    await expect(next).toBeVisible();
    await expect(gallery.locator('.landing-slide:not([inert])')).toHaveCount(1);
});

test('landing video and image show the Docs shimmer only while loading', async ({ page }) => {
    let releaseVideo;
    let releaseImage;
    const videoResponse = new Promise((resolve) => { releaseVideo = resolve; });
    const imageResponse = new Promise((resolve) => { releaseImage = resolve; });
    await page.route('**/landing/store-demo.mp4', async (route) => {
        await videoResponse;
        await route.continue();
    });
    await page.route('**/landing/product.webp', async (route) => {
        await imageResponse;
        await route.continue();
    });

    const gallery = page.locator('[data-landing-gallery]');
    const frame = gallery.locator('[data-gallery-position="current"] .landing-frame');
    const animation = () => frame.evaluate((element) => getComputedStyle(element, '::before').animationName);

    try {
        await page.goto('/docs/start/introduction', { waitUntil: 'domcontentloaded' });
        await page.locator('[data-header-tab="home"]').click();
        await expect(frame.locator('video')).toHaveCSS('opacity', '0');
        await expect(frame.locator('[data-gallery-play]')).toBeVisible();
        await expect.poll(animation).toBe('docMediaShimmerRTL');

        releaseVideo();
        await expect(frame.locator('video')).toHaveCSS('opacity', '1');
        await expect.poll(animation).toBe('none');

        await gallery.locator('[data-gallery-step="1"]').click();
        await expect(frame.locator('img')).toHaveCSS('opacity', '0');
        await expect.poll(animation).toBe('docMediaShimmerRTL');

        await page.emulateMedia({ reducedMotion: 'reduce' });
        await expect.poll(animation).toBe('none');
        await expect(frame).toHaveClass(/is-loading/);

        releaseImage();
        await expect(frame.locator('img')).toHaveCSS('opacity', '1');
        await expect(frame).not.toHaveClass(/is-loading/);
    } finally {
        releaseVideo();
        releaseImage();
    }
});

test('landing shimmer clears when a video fails to load', async ({ page }) => {
    await page.route('**/landing/store-demo.mp4', (route) => route.abort());
    await page.goto('/');

    const frame = page.locator('[data-gallery-position="current"] .landing-frame');
    await expect.poll(() => frame.locator('video').evaluate((element) => Boolean(element.error))).toBe(true);
    await expect(frame).not.toHaveClass(/is-loading/);
});

test('shared media shimmer styles Docs and automatically frames newly inserted media', async ({ page }) => {
    let releaseMedia;
    const heldMedia = new Promise((resolve) => { releaseMedia = resolve; });
    await page.route((url) => ['?docs-media', '?new-media'].includes(url.search), async (route) => {
        await heldMedia;
        await route.continue();
    });

    try {
        await page.goto('/docs/start/shared-media', { waitUntil: 'domcontentloaded' });
        const frames = page.locator('.doc-body :is(.doc-video, .doc-image)');
        await expect(frames).toHaveCount(2);
        for (const frame of await frames.all()) {
            await expect(frame).toHaveClass(/is-loading/);
            await expect(frame).toHaveCSS('background-color', 'rgb(244, 244, 245)');
            await expect(frame).toHaveCSS('border-top-color', 'rgb(228, 228, 231)');
            await expect(frame).toHaveCSS('border-radius', '12px');
        }
        await expect(page.locator('.promo-banner-bg')).not.toHaveClass(/site-media-item/);

        await page.locator('.doc-body').evaluate((article) => {
            article.insertAdjacentHTML('beforeend', `
                <picture id="shared-picture"><source srcset="/landing/product.webp?new-media"><img src="/landing/product.webp?new-media" alt="تصویر جدید" width="120" height="200"></picture>
                <video id="manual-video" src="/landing/store-demo.mp4" preload="none" controls></video>
                <div data-no-shimmer><img id="unframed-image" src="/landing/catalog.webp" alt="بدون قاب"></div>
            `);
        });
        const newPicture = page.locator('.site-media-auto:has(> #shared-picture)');
        await expect(newPicture).toHaveClass(/is-loading/);
        await expect(newPicture.locator('picture > source')).toHaveCount(1);
        const manualVideo = page.locator('.site-media-auto:has(> #manual-video)');
        await expect(manualVideo).toBeVisible();
        await expect(manualVideo).not.toHaveClass(/is-loading/);
        await expect(page.locator('#unframed-image')).not.toHaveClass(/site-media-item/);

        releaseMedia();
        await expect(newPicture.locator('img')).toHaveCSS('opacity', '1');
        for (const frame of await frames.all()) await expect(frame).not.toHaveClass(/is-loading/);
        const docsVideo = page.locator('.doc-video');
        await docsVideo.locator('button').click();
        await expect(docsVideo).toHaveClass(/is-playing/);
    } finally {
        releaseMedia();
    }
});
