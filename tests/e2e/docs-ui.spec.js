import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';

const isDocsScript = (url) => /\/(?:js\/docs\.js|build\/assets\/docs-site-[^/]+\.js)$/.test(url.pathname);

function elementColors(locator) {
    return locator.evaluate((element) => {
        const style = getComputedStyle(element);
        return {
            background: style.backgroundColor,
            text: style.color,
            border: style.borderTopColor,
        };
    });
}

test('Windows download button opens matching setup and portable links', async ({ page }) => {
    await page.goto('/docs/start/introduction');

    const windows = page.getByRole('button', { name: 'دانلود برای ویندوز', exact: true });
    const menu = page.locator('#windowsGroupMenu');
    const setup = menu.getByRole('link', { name: 'دانلود نصبی (Setup)', exact: true });
    const portable = menu.getByRole('link', { name: 'نسخه پرتابل', exact: true });

    await expect(windows).toBeVisible();
    await expect(windows).toHaveAttribute('aria-controls', 'windowsGroupMenu');
    await expect(windows).toHaveAttribute('aria-expanded', 'false');
    await expect(menu).toBeHidden();
    await windows.click();
    await expect(windows).toHaveAttribute('aria-expanded', 'true');
    await expect(setup).toBeVisible();
    await expect(portable).toBeVisible();
    await expect(setup).toHaveAttribute('href', 'https://example.com/windows-test.exe');
    await expect(portable).toHaveAttribute('href', 'https://example.com/portable-test.exe');

    expect(await elementColors(setup)).toEqual(await elementColors(portable));

    await setup.hover();
    const setupHover = await elementColors(setup);

    await portable.hover();
    expect(await elementColors(portable)).toEqual(setupHover);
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

test('TOC click flashes the heading background and clears the highlight', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await page.goto('/docs/start/introduction');

    await page.locator('.toc-link[data-target="sec-4"]').click();
    const heading = page.locator('#sec-4');

    await expect(heading).toHaveClass(/toc-flash/);
    await expect(heading).toHaveCSS('animation-name', 'search-hit-blink');
    await expect(heading).toHaveCSS('animation-duration', '2.6s');
    await expect(heading).toHaveCSS('background-color', /^rgba\(14, 165, 233, /);
    await expect(heading).not.toHaveClass(/toc-flash/, { timeout: 3500 });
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
    await page.emulateMedia({ reducedMotion: 'no-preference' });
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
        const currentLink = page.locator(`[data-header-tab="${from}"]`);
        const link = page.locator(`[data-header-tab="${to}"]`);
        const outgoing = main.locator(content[from]);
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
            await expect(main).toHaveClass(/is-navigating/);
            await expect(currentLink).toHaveAttribute('aria-current', 'page');
            await expect(link).not.toHaveAttribute('aria-current', 'page');
            await expect(outgoing).toHaveAttribute('data-opacity-transition', 'started');
            await expect(outgoing).toHaveCSS('opacity', '0.55');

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
        await expect(link).toHaveAttribute('aria-current', 'page');
        await expect(currentLink).not.toHaveAttribute('aria-current', 'page');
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

test('home loads the highlighter only after soft navigation to code', async ({ page }) => {
    const highlightRequests = [];
    page.on('request', (request) => {
        if (/\/highlight(?:-[^/]+)?\.js$/.test(new URL(request.url()).pathname)) {
            highlightRequests.push(request.url());
        }
    });
    await page.goto('/');
    const codePage = '/docs/app-types/native';
    await page.locator('.landing-actions a[href$="/docs"]').evaluate((link, url) => { link.href = url; }, codePage);
    expect(highlightRequests).toEqual([]);
    const [partial] = await Promise.all([
        page.waitForResponse((response) => response.url().endsWith(codePage)
            && response.request().headers()['x-docs-partial'] === '1', { timeout: 10000 }),
        page.locator(`.landing-actions a[href="${codePage}"]`).click(),
    ]);
    expect(partial.ok()).toBe(true);
    await expect(page.locator('.doc-body pre > code[data-highlighted="yes"]').first()).toHaveClass(/\bhljs\b/);
    expect(highlightRequests).toHaveLength(1);
});

test('landing info panels fade with the showcase during navigation', async ({ page }) => {
    await page.goto('/');

    const details = page.locator('.landing-details');
    const docsLink = page.locator('[data-header-tab=nav]');
    const href = await docsLink.evaluate((element) => element.href);
    let releaseRequest;
    const heldRequest = new Promise((resolve) => { releaseRequest = resolve; });
    await page.route(href, async (route) => {
        await heldRequest;
        await route.continue();
    }, { times: 1 });

    try {
        await expect(details).toHaveCSS('opacity', '1');
        await docsLink.click();
        await expect(page.locator('.landing-preview')).toHaveCSS('opacity', '0.55');
        await expect(details).toHaveCSS('opacity', '0.55');
    } finally {
        releaseRequest();
    }

    await expect(page.locator('.doc-h1')).toBeVisible();
    await page.locator('[data-header-tab=home]').click();
    await expect(details).toHaveCSS('opacity', '1');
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

test('landing renders the portrait layout before gallery JavaScript loads', async ({ page }) => {
    let releaseScript;
    const heldScript = new Promise((resolve) => { releaseScript = resolve; });
    await page.route(isDocsScript, async (route) => {
        await heldScript;
        await route.continue();
    });

    const showcase = page.locator('[data-landing-showcases]');
    const details = page.locator('.landing-details');
    let initialTop;
    try {
        await page.goto('/', { waitUntil: 'commit' });
        await expect(showcase.locator('[data-portrait-gallery]')).toBeVisible();
        await expect(details).toBeVisible();
        await expect(showcase).not.toHaveAttribute('data-ready', 'true');
        await page.evaluate(() => document.fonts.ready);
        initialTop = await details.evaluate((element) => element.getBoundingClientRect().top);
    } finally {
        releaseScript();
    }

    await expect(showcase).toHaveAttribute('data-ready', 'true');
    await expect.poll(() => details.evaluate((element) => element.getBoundingClientRect().top)).toBe(initialTop);
});

test('the development server streams video byte ranges', async ({ request }) => {
    const media = '/videos/store-demo.mp4';
    const head = await request.head(media);
    expect(head.status()).toBe(200);
    const length = Number(head.headers()['content-length']);
    expect(length).toBeGreaterThan(64);

    const response = await request.get(media, { headers: { Range: 'bytes=0-63' } });
    expect(response.status()).toBe(206);
    expect(response.headers()).toMatchObject({
        'accept-ranges': 'bytes',
        'content-range': `bytes 0-63/${length}`,
        'content-length': '64',
        'content-type': 'video/mp4',
    });
    expect(await response.body()).toHaveLength(64);
});

test('landing keeps the landscape video and caption above the portrait gallery', async ({ page }, testInfo) => {
    const landscape = Buffer.from(readFileSync(new URL('./fixtures/landscape.webm.base64', import.meta.url), 'utf8'), 'base64');
    await page.route('**/videos/store-demo.mp4', (route) => route.fulfill({ contentType: 'video/webm', body: landscape }));
    await page.setViewportSize({ width: 1920, height: 1080 });
    await page.goto('/');
    await page.evaluate(() => document.fonts.ready);

    const hero = page.locator('.landing-hero');
    const showcase = page.locator('[data-landing-gallery]');
    const frame = showcase.locator('.landing-frame');
    const video = frame.locator('video');
    const caption = showcase.locator('[data-gallery-caption]');
    const divider = page.locator('[data-landing-divider]');
    const row = page.locator('[data-portrait-gallery]');
    const scroller = page.locator('.content-scroll');
    const cards = page.locator('.landing-showcase-card, .landing-info-panel');
    const desktopDemoCount = await page.locator('.landing-desktop-demo').count();
    await expect(showcase).toBeVisible();
    await expect(showcase.locator('.landing-slide')).toHaveCount(1);
    await expect(showcase.locator('[data-gallery-step="1"]')).toBeHidden();
    await expect(showcase.locator('.landing-section-title')).toBeVisible();
    await expect(hero).toBeInViewport({ ratio: 1 });
    await expect(frame).toBeInViewport({ ratio: 1 });
    await expect(caption).toBeInViewport({ ratio: 1 });
    await expect(divider).toBeVisible();
    const dividerBox = await divider.boundingBox();
    const captionBox = await caption.boundingBox();
    expect(dividerBox.y).toBeGreaterThan(captionBox.y + captionBox.height);
    expect((await row.boundingBox()).y).toBeGreaterThan(dividerBox.y);

    for (const [width, height, cardCount] of [[1440, 1000, 3], [820, 900, 2], [540, 900, 1], [390, 740, 1]]) {
        await page.setViewportSize({ width, height });
        await expect(row.locator('.landing-slide:not([inert])')).toHaveCount(cardCount);
        const [showcaseBox, ...otherCards] = await cards.evaluateAll((elements) => elements.map((element) => {
            const { left, width } = element.getBoundingClientRect();
            return { left, width };
        }));
        expect(otherCards).toHaveLength(4 + desktopDemoCount);
        for (const card of otherCards) {
            expect(card.left).toBeCloseTo(showcaseBox.left, 0);
            expect(card.width).toBeCloseTo(showcaseBox.width, 0);
        }
        const frameBox = await frame.boundingBox();
        expect(frameBox.width / frameBox.height).toBeCloseTo(1.91, 2);
        expect(await video.boundingBox()).toEqual(frameBox);
        expect(frameBox.height).toBeLessThanOrEqual(width >= 1024 ? 555 : 480);
        if (width >= 1024) {
            expect(showcaseBox.width).toBeCloseTo(1000, 0);
            expect(frameBox.height).toBeGreaterThan(480);
        } else if (width < 768) {
            expect(frameBox.width).toBeCloseTo(showcaseBox.width - 22, 0);
            const arrow = row.locator('[data-portrait-step="1"]');
            await expect(arrow).toHaveCSS('width', '36px');
            await expect(arrow.locator('svg')).toHaveCSS('width', '16px');
            const arrowBox = await arrow.boundingBox();
            expect(arrowBox.x).toBeGreaterThan(showcaseBox.left);
            expect(arrowBox.x + arrowBox.width).toBeLessThan(showcaseBox.left + showcaseBox.width);
        }
        expect(await scroller.evaluate((element) => element.scrollWidth - element.clientWidth)).toBe(0);
        await page.screenshot({ path: testInfo.outputPath(`landing-${width}x${height}.png`), animations: 'disabled' });
    }

    await row.locator('[data-portrait-step="1"]').scrollIntoViewIfNeeded();
    await expect.poll(() => scroller.evaluate((element) => element.scrollTop)).toBeGreaterThan(0);
});

test('desktop demo waits for scrolling before requesting and autoplaying the video', async ({ page }) => {
    await page.setViewportSize({ width: 412, height: 430 });
    const requests = [];
    page.on('request', (request) => {
        if (new URL(request.url()).pathname === '/videos/desktop-demo-1080p.mp4') requests.push(request.url());
    });

    await page.goto('/');
    const demo = page.locator('.landing-desktop-stage video');
    test.skip(await demo.count() === 0, 'The desktop demo file is an optional host asset.');
    await demo.evaluate((video) => {
        const scroller = video.closest('.content-scroll');
        const frame = video.getBoundingClientRect();
        const visibleBottom = scroller.getBoundingClientRect().bottom;
        scroller.scrollTo({ top: scroller.scrollTop + frame.top - visibleBottom + frame.height / 10, behavior: 'instant' });
    });
    await expect(demo).toBeInViewport({ ratio: 0.05 });
    await expect(demo).not.toBeInViewport({ ratio: 0.25 });
    await expect(demo).toHaveAttribute('preload', 'none');
    expect(await demo.getAttribute('src')).toBeNull();
    expect(requests).toEqual([]);

    await demo.scrollIntoViewIfNeeded();
    await expect.poll(() => demo.evaluate((video) => video.muted && !video.paused && video.currentTime > 0)).toBe(true);
    expect(requests.length).toBeGreaterThan(0);
});

test('landing portrait carousel keeps controls close and supports video and lightbox', async ({ page }, testInfo) => {
    await page.goto('/');
    const row = page.locator('[data-portrait-gallery]');
    const track = row.locator('[data-portrait-track]');
    const slides = track.locator('.landing-slide');
    const previous = row.locator('[data-portrait-step="-1"]');
    const next = row.locator('[data-portrait-step="1"]');
    const video = slides.first().locator('video');
    const videoFrame = slides.first().locator('.landing-frame');
    await expect(page.locator('[data-landing-gallery]')).toBeHidden();
    await expect(page.locator('[data-landing-divider]')).toBeHidden();
    await expect.poll(() => slides.count()).toBeGreaterThan(3);
    await expect(track.locator('.landing-slide:not([inert])')).toHaveCount(3);
    await expect(track.locator('img[src][loading="eager"]')).toHaveCount(2);
    await expect(previous).toBeEnabled();
    await expect(next).toBeEnabled();
    const cardBox = await row.locator('.landing-showcase-card').boundingBox();
    const nextBox = await next.boundingBox();
    const arrowGap = await row.evaluate((element) => parseFloat(getComputedStyle(element).columnGap));
    expect(cardBox.x - nextBox.x - nextBox.width).toBeCloseTo(arrowGap, 1);
    await expect(slides.nth(3).locator('img')).toHaveAttribute('loading', 'lazy');
    await expect(slides.nth(3).locator('img')).not.toHaveAttribute('src', /.+/);

    await track.scrollIntoViewIfNeeded();
    await expect.poll(() => video.evaluate((element) => element.videoWidth)).toBe(406);
    const videoBox = await videoFrame.boundingBox();
    expect(videoBox.width / videoBox.height).toBeCloseTo(406 / 704, 2);
    await slides.first().locator('[data-gallery-play]').click();
    await expect.poll(() => video.evaluate((element) => element.paused)).toBe(false);
    await next.click();
    await expect(slides.first()).toHaveAttribute('inert', '');
    await expect.poll(() => video.evaluate((element) => element.paused)).toBe(true);
    await expect(video).toHaveAttribute('preload', 'none');
    await expect(slides.nth(3)).not.toHaveAttribute('inert', '');
    await expect(slides.nth(3).locator('img')).toHaveAttribute('src', /.+/);
    await expect(previous).toBeEnabled();

    const image = slides.nth(3).locator('[data-image-lightbox]');
    await image.click();
    const lightbox = page.locator('.image-lightbox');
    await expect(lightbox).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(lightbox).toBeHidden();
    const mediaBox = await slides.nth(3).locator('.landing-frame').boundingBox();
    const captionBox = await slides.nth(3).locator('figcaption').boundingBox();
    expect(captionBox.y).toBeGreaterThan(mediaBox.y + mediaBox.height);

    await page.setViewportSize({ width: 390, height: 740 });
    await track.evaluate((element) => element.scrollTo({ left: 0, behavior: 'instant' }));
    await expect(track.locator('.landing-slide:not([inert])')).toHaveCount(1);
    await expect(slides.first()).not.toHaveAttribute('inert', '');
    await next.click();
    await expect(slides.nth(1)).not.toHaveAttribute('inert', '');
    await page.screenshot({ path: testInfo.outputPath('landing-portrait-mobile.png'), animations: 'disabled' });
    await previous.click();
    await expect(slides.first()).not.toHaveAttribute('inert', '');
});

test('landing requests only the active page and jumps directly when wrapping', async ({ page }) => {
    await page.setViewportSize({ width: 1920, height: 1080 });
    let releaseScript;
    let releaseLandscape;
    const heldScript = new Promise((resolve) => { releaseScript = resolve; });
    const heldLandscape = new Promise((resolve) => { releaseLandscape = resolve; });
    await page.route(isDocsScript, async (route) => {
        await heldScript;
        await route.continue();
    });
    await page.route((url) => url.searchParams.has('portrait-card'), async (route) => {
        const order = Number(new URL(route.request().url()).searchParams.get('portrait-card'));
        const wide = order === 8 || order === 32;
        if (order === 8) await heldLandscape;
        const [width, height] = wide ? [640, 360] : [360, 640];
        await route.fulfill({
            contentType: 'image/svg+xml',
            body: `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><rect width="100%" height="100%" fill="teal"/></svg>`,
        });
    });

    const requests = new Set();
    page.on('request', (request) => {
        const order = new URL(request.url()).searchParams.get('portrait-card');
        if (order !== null) requests.add(Number(order));
    });
    const track = page.locator('[data-portrait-track]');
    const next = page.locator('[data-portrait-step="1"]');
    const previous = page.locator('[data-portrait-step="-1"]');
    try {
        await page.goto('/', { waitUntil: 'commit' });
        await track.waitFor({ state: 'attached' });
        await track.evaluate((element) => {
            const template = element.querySelector('.landing-slide:has(img)');
            const video = element.querySelector('.landing-slide:has(video)').cloneNode(true);
            video.dataset.galleryOrder = '0';
            const slides = Array.from({ length: 43 }, (_, index) => {
                const order = index + 1;
                const slide = template.cloneNode(true);
                const image = slide.querySelector('img');
                const source = new URL(image.dataset.imageSrc);
                source.searchParams.set('portrait-card', String(order));
                slide.dataset.galleryOrder = String(order);
                slide.dataset.galleryRatio = order === 8 || order === 32 ? String(16 / 9) : String(9 / 16);
                image.dataset.imageSrc = source.href;
                image.removeAttribute('src');
                return slide;
            });
            element.replaceChildren(video, ...slides);
        });
    } finally {
        releaseScript();
    }

    const requestedOrders = () => [...requests].sort((first, second) => first - second);
    const trackHeight = () => track.evaluate((element) => element.getBoundingClientRect().height);
    const trackWidth = () => track.evaluate((element) => element.clientWidth);
    const pageIsAnimating = () => track.evaluate((element) => [...element.children].some((slide) => slide.getAnimations().length));
    const expectPage = async (orders) => {
        await expect.poll(() => track.evaluate((element) => {
            const bounds = element.getBoundingClientRect();
            const active = [];
            const visible = [];
            const clipped = [];
            for (const slide of element.children) {
                const box = slide.getBoundingClientRect();
                const overlap = Math.min(bounds.right, box.right) - Math.max(bounds.left, box.left);
                const order = Number(slide.dataset.galleryOrder);
                if (!slide.inert) active.push(order);
                if (Math.abs(overlap - box.width) <= 2) visible.push(order);
                else if (overlap > 2) clipped.push(order);
            }
            return { active, visible, clipped };
        })).toEqual({ active: orders, visible: orders, clipped: [] });
    };
    const frame = track.locator('[data-gallery-order="8"] .landing-frame');
    let loadingBox;
    await expect(page.locator('[data-landing-showcases]')).toHaveAttribute('data-ready', 'true');
    await page.evaluate(() => document.fonts.ready);
    const initialHeight = await trackHeight();
    try {
        await expectPage([0, 1, 2]);
        await expect.poll(requestedOrders).toEqual([1, 2]);
        await expect.poll(() => page.evaluate(() => performance.getEntriesByType('resource')
            .map((entry) => new URL(entry.name).searchParams.get('portrait-card'))
            .filter(Boolean).map(Number).sort((first, second) => first - second))).toEqual([1, 2]);
        await expect(track.locator('img[src]')).toHaveCount(2);
        await expect(frame).not.toHaveClass(/is-loading/);
        await track.evaluate((element) => {
            element.scrollOffsets = [];
            element.addEventListener('scroll', () => element.scrollOffsets.push(element.scrollLeft));
        });

        await previous.click();
        await expectPage([41, 42, 43]);
        await expect.poll(requestedOrders).toEqual([1, 2, 41, 42, 43]);
        await expect.poll(() => track.evaluate((element) => element.scrollOffsets)).toEqual([await track.evaluate((element) => element.scrollLeft)]);
        expect(await pageIsAnimating()).toBe(false);
        await next.click();
        await expectPage([0, 1, 2]);
        expect(requestedOrders()).toEqual([1, 2, 41, 42, 43]);

        await next.click();
        await expectPage([3, 4, 5]);
        await expect.poll(requestedOrders).toEqual([1, 2, 3, 4, 5, 41, 42, 43]);
        await next.click();
        await expectPage([5, 6, 7]);
        await next.click();
        await expectPage([8]);
        await expect(frame).toHaveClass(/is-loading/);
        await expect.poll(() => frame.evaluate((element) => getComputedStyle(element, '::before').animationName)).toBe('docMediaShimmerRTL');
        await expect.poll(requestedOrders).toEqual([1, 2, 3, 4, 5, 6, 7, 8, 41, 42, 43]);
        loadingBox = await frame.boundingBox();
        expect(loadingBox.width / loadingBox.height).toBeCloseTo(16 / 9, 2);
        expect(await trackHeight()).toBe(initialHeight);
    } finally {
        releaseLandscape();
    }
    await expect(frame).not.toHaveClass(/is-loading/);
    expect(await frame.boundingBox()).toMatchObject({ width: loadingBox.width, height: loadingBox.height });
    await next.click();
    await expectPage([9, 10, 11]);
    expect(await trackHeight()).toBe(initialHeight);
    expect(await track.locator('.landing-slide').evaluateAll((slides) => slides.map((slide) => Number(slide.dataset.galleryOrder))))
        .toEqual(Array.from({ length: 44 }, (_, index) => index));

    await track.evaluate((element) => {
        const target = element.querySelector('[data-gallery-order="32"]');
        const left = element.scrollLeft + target.getBoundingClientRect().right - element.getBoundingClientRect().right;
        element.scrollTo({ left, behavior: 'instant' });
    });
    await expectPage([32]);
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const mobileFrame = track.locator('[data-gallery-order="32"] .landing-frame');
    for (const width of [540, 390]) {
        await page.setViewportSize({ width, height: 740 });
        await expectPage([32]);
        expect((await mobileFrame.boundingBox()).width).toBeCloseTo(await trackWidth(), 0);
    }
    await next.click();
    await expectPage([33]);
    expect(await pageIsAnimating()).toBe(false);
});

test('landing video and image show the Docs shimmer only while loading', async ({ page }) => {
    let releaseVideo;
    let releaseImage;
    const videoResponse = new Promise((resolve) => { releaseVideo = resolve; });
    const imageResponse = new Promise((resolve) => { releaseImage = resolve; });
    await page.route('**/videos/store-demo.mp4', async (route) => {
        await videoResponse;
        await route.continue();
    });
    await page.route((url) => url.pathname === '/images/docs/product.webp', async (route) => {
        await imageResponse;
        await route.continue();
    });

    const track = page.locator('[data-portrait-track]');
    const video = track.locator('video').first();
    const image = track.locator('.landing-slide:not([inert]) img[src*="/images/docs/product.webp"]');
    const animation = (media) => media.evaluate((element) => getComputedStyle(element.closest('.landing-frame'), '::before').animationName);

    try {
        await page.goto('/docs/start/introduction', { waitUntil: 'domcontentloaded' });
        await page.locator('[data-header-tab="home"]').click();
        await track.scrollIntoViewIfNeeded();
        await expect(video).toHaveCSS('opacity', '0');
        await expect.poll(() => animation(video)).toBe('docMediaShimmerRTL');
        await expect(image).toHaveCSS('opacity', '0');
        await expect.poll(() => animation(image)).toBe('docMediaShimmerRTL');

        releaseVideo();
        await expect(video).toHaveCSS('opacity', '1');
        await expect.poll(() => animation(video)).toBe('none');
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await expect.poll(() => animation(image)).toBe('none');
        releaseImage();
        await expect(image).toHaveCSS('opacity', '1');
    } finally {
        releaseVideo();
        releaseImage();
    }
});

test('landing shimmer clears when a video fails to load', async ({ page }) => {
    await page.route('**/videos/store-demo.mp4', (route) => route.abort());
    await page.goto('/');

    const track = page.locator('[data-portrait-track]');
    const frame = track.locator('.landing-frame').filter({ has: page.locator('video') }).first();
    await track.scrollIntoViewIfNeeded();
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
                <picture id="shared-picture"><source srcset="/images/docs/product.webp?new-media"><img src="/images/docs/product.webp?new-media" alt="تصویر جدید" width="120" height="200"></picture>
                <video id="manual-video" src="/videos/store-demo.mp4" preload="none" controls></video>
                <div data-no-shimmer><img id="unframed-image" src="/images/docs/catalog.webp" alt="بدون قاب"></div>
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
