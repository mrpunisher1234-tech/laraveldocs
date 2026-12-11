import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';

const credentials = {
    email: 'editor-e2e@example.test',
    password: 'EditorE2E123!',
};

async function login(page) {
    await page.goto('/admin/login');
    await page.locator('input[name="email"]').fill(credentials.email);
    await page.locator('input[name="password"]').fill(credentials.password);
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin$/);
}

test.beforeEach(async ({ page }) => {
    page.on('console', (message) => console.log(`[browser:${message.type()}] ${message.text()}`));
    page.on('pageerror', (error) => console.log(`[browser:error] ${error.message}`));
    page.on('requestfailed', (request) => console.log(`[requestfailed] ${request.url()} ${request.failure()?.errorText}`));
});

test('portrait thumbnail loads lazily and can be deleted without removing the video', async ({ page }) => {
    const adminPath = '/admin/settings/landing-media';
    await login(page);
    await page.goto(adminPath);
    const order = page.locator('#landing-media-order');
    const row = order.locator('[data-media-order-item="slot-video"]');
    await expect(order.locator('input[name^="portrait_poster_file["]')).toHaveCount(3);
    await expect(order.locator('[data-media-order-item="slot-product"] input[name^="portrait_poster_file["]')).toHaveCount(1);
    await row.locator('summary').click();
    await row.getByLabel('فایل تصویر بندانگشتی عمودی').setInputFiles('public/images/docs/catalog.webp');
    await row.getByRole('button', { name: 'ذخیره تصویر بندانگشتی' }).click();
    await expect(page).toHaveURL(/#landing-media-row-slot-video$/);
    const poster = await row.locator('.admin-media-order-preview img').getAttribute('src');
    expect(poster).toMatch(/\/images\/docs\/landing-poster-.*\.webp$/);

    const preview = await page.context().newPage();
    let releasePoster;
    let releaseVideo;
    const posterResponse = new Promise((resolve) => { releasePoster = resolve; });
    const videoResponse = new Promise((resolve) => { releaseVideo = resolve; });
    try {
        const html = await (await preview.request.get('/')).text();
        expect(html).toContain(`data-video-poster="${poster}"`);
        expect(html).not.toContain(` poster="${poster}"`);

        await preview.route(poster, async (route) => {
            await posterResponse;
            await route.continue();
        });
        await preview.route('**/videos/store-demo.mp4', async (route) => {
            await videoResponse;
            await route.continue();
        });
        await preview.goto('/', { waitUntil: 'domcontentloaded' });
        const track = preview.locator('[data-portrait-track]');
        const frame = track.locator('.landing-frame').first();
        const video = frame.locator('video');
        const play = frame.locator('[data-gallery-play]');
        await track.scrollIntoViewIfNeeded();
        await expect(video).toHaveAttribute('poster', poster);
        await expect(frame).toHaveClass(/is-loading/);
        await expect(play).toBeHidden();

        releasePoster();
        await expect(frame).not.toHaveClass(/is-loading/);
        await expect(play).toBeVisible();
        expect(await video.evaluate((element) => element.readyState)).toBe(0);
        await expect(video).toHaveCSS('object-fit', 'contain');
        const frameBox = await frame.boundingBox();
        expect(frameBox.width / frameBox.height).toBeCloseTo(9 / 16, 2);
        const columns = await track.locator('.landing-slide:not([inert])').evaluateAll((slides) => slides.map((slide) => ({
            width: slide.getBoundingClientRect().width,
            captionTop: slide.querySelector('figcaption').getBoundingClientRect().top,
        })));
        expect(columns).toHaveLength(3);
        expect(columns[1].width).toBeCloseTo(columns[0].width, 1);
        expect(columns[2].width).toBeCloseTo(columns[0].width, 1);
        expect(columns[1].captionTop).toBeCloseTo(columns[0].captionTop, 1);
        expect(columns[2].captionTop).toBeCloseTo(columns[0].captionTop, 1);

        releaseVideo();
        await play.click();
        await expect.poll(() => video.evaluate((element) => element.paused)).toBe(false);

        await preview.unroute(poster);
        await preview.route(poster, (route) => route.abort());
        await preview.reload({ waitUntil: 'domcontentloaded' });
        await track.scrollIntoViewIfNeeded();
        await expect(video).toHaveAttribute('poster', poster);
        await expect.poll(() => video.evaluate((element) => element.videoWidth)).toBe(406);
        await expect(frame).not.toHaveClass(/is-loading/);
        await expect(play).toBeVisible();

        const landscape = Buffer.from(readFileSync(new URL('./fixtures/landscape.webm.base64', import.meta.url), 'utf8'), 'base64');
        await preview.unroute('**/videos/store-demo.mp4');
        await preview.route('**/videos/store-demo.mp4', (route) => route.fulfill({ contentType: 'video/webm', body: landscape }));
        await preview.reload({ waitUntil: 'domcontentloaded' });
        await track.scrollIntoViewIfNeeded();
        const stageVideo = preview.locator('[data-landing-gallery] video');
        await expect(stageVideo).toBeVisible();
        await expect(stageVideo).not.toHaveAttribute('poster');
    } finally {
        releasePoster();
        releaseVideo();
        await preview.close();
        await row.locator('summary').click();
        await row.getByRole('button', { name: 'حذف تصویر بندانگشتی', exact: true }).click();
        await expect(page.getByRole('status').filter({ hasText: 'تصویر بندانگشتی حذف شد.' })).toBeVisible();
    }
    expect((await page.request.get(poster)).status()).toBe(404);
    expect((await page.request.get('/videos/store-demo.mp4')).ok()).toBe(true);
});

test('landing media has one list for adding, editing, and deleting homepage slides', async ({ page }) => {
    await login(page);
    const adminNav = page.locator('.admin-nav');
    const downloadTab = adminNav.getByRole('link', { name: 'تنظیمات دانلود' });
    const mediaTab = adminNav.getByRole('link', { name: 'رسانه‌های صفحهٔ اصلی' });
    const mediaList = page.locator('#landing-media-order');
    await downloadTab.click();
    await expect(downloadTab).toHaveAttribute('aria-current', 'page');
    await expect(mediaList).toHaveCount(0);

    await mediaTab.click();
    await expect(mediaTab).toHaveAttribute('aria-current', 'page');
    const presetVideo = mediaList.locator('[data-media-order-item="slot-video"]');
    await presetVideo.locator('summary').press('Enter');
    await expect(page.locator('#landing-source-video')).toBeVisible();
    await expect(page.locator('#landing-source-video')).toHaveValue('/videos/store-demo.mp4');
    await page.locator('#landing-caption-video').fill('متن اسلاید پیش‌فرض');
    await page.locator('#landing-link-video').fill('https://example.com/featured');
    await presetVideo.getByRole('button', { name: 'ذخیره تغییرات' }).click();
    await expect(page).toHaveURL(/#landing-media-row-slot-video$/);
    await expect(page.locator('#landing-link-video')).toHaveValue('https://example.com/featured');

    for (const [kind, source] of [['video', '/videos/store-demo.mp4'], ['image', '/images/docs/catalog.webp']]) {
        const gallery = page.locator(`#landing-gallery-${kind}`);
        await expect(gallery.locator('[data-gallery-save]')).toBeHidden();
        await gallery.locator('[data-gallery-add]').click();
        const row = gallery.locator('[data-gallery-rows] [data-gallery-row]');
        await expect(row.locator('[data-gallery-source]')).toBeFocused();
        await row.locator('input[name$="[caption]"]').fill(`رسانه ${kind}`);
        await row.locator('input[name$="[link_url]"]').fill(`https://example.com/${kind}`);
        await row.locator('[data-gallery-source]').fill(source);
        await gallery.locator('[data-gallery-save]').click();
        const savedItem = mediaList.locator('[data-media-order-item^="gallery-"]', { hasText: `رسانه ${kind}` });
        await expect(savedItem.locator('.admin-media-order-source')).toHaveAttribute('href', new RegExp(`${source}$`));
        await expect(page.getByText(`رسانه ${kind}`, { exact: true })).toHaveCount(1);
    }

    await page.goto('/');
    const gallery = page.locator('[data-portrait-gallery]');
    const featured = gallery.locator('.landing-slide[data-link="https://example.com/featured"]');
    await expect(featured.locator('figcaption a')).toHaveAttribute('href', 'https://example.com/featured');
    const linkedSlide = gallery.locator('.landing-slide[data-link="https://example.com/video"]');
    await expect(linkedSlide.locator('figcaption')).toContainText('رسانه video');
    await expect(linkedSlide.locator('figcaption a')).toHaveAttribute('href', 'https://example.com/video');

    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/admin/settings/landing-media');
    const savedVideo = mediaList.locator('[data-media-order-item^="gallery-"]', { hasText: 'رسانه video' });
    const savedSource = savedVideo.locator('.admin-media-order-source');
    await expect(savedSource).toHaveAttribute('href', /\/videos\/store-demo\.mp4$/);
    const savedId = await savedVideo.getAttribute('data-media-order-item');
    await savedVideo.locator('summary').click();

    const editor = savedVideo.locator('details form');
    const source = editor.locator('[data-gallery-source]');
    const replacement = 'https://example.com/replacement.mp4';
    await page.route(replacement, (route) => route.fulfill({ path: 'public/videos/store-demo.mp4' }));
    await expect(source).toBeVisible();
    await expect(source).toHaveValue('/videos/store-demo.mp4');
    const invalidSource = '/videos/missing-e2e-video.mp4';
    const save = editor.getByRole('button', { name: 'ذخیره تغییرات' });
    await source.fill(invalidSource);
    await save.click();
    await expect(page.getByRole('alert')).toContainText('نشانی مستقیم HTTPS');
    await expect(source).toBeVisible();
    await expect(source).toHaveValue(invalidSource);
    await source.fill(replacement);
    await editor.locator('input[name$="[link_url]"]').fill('');
    await save.click();
    await expect(page).toHaveURL(new RegExp(`#landing-media-row-${savedId}$`));
    await expect(savedSource).toHaveAttribute('href', replacement);
    await expect(savedVideo).toHaveAttribute('data-media-order-item', savedId);

    await page.goto('/');
    const editedSlide = page.locator('.landing-slide[data-caption="رسانه video"]');
    await expect(editedSlide.locator('video')).toHaveAttribute('src', replacement);
    await expect(editedSlide.locator('figcaption a')).toHaveCount(0);

    await page.goto('/admin/settings/landing-media');
    page.once('dialog', (dialog) => dialog.accept());
    await savedVideo.getByRole('button', { name: /^حذف/ }).click();
    await expect(page).toHaveURL(/#landing-media-order$/);
    await expect(savedVideo).toHaveCount(0);
    await page.goto('/');
    await expect(editedSlide).toHaveCount(0);
    await page.goto('/docs/start/shared-media');
    await expect(page.locator('.doc-video video')).toHaveAttribute('src', '/videos/store-demo.mp4?docs-media');
});

test('landing media order saves the first and second slide', async ({ page }) => {
    await login(page);
    const adminPath = '/admin/settings/landing-media';
    await page.goto(adminPath);

    const section = page.locator('#landing-media-order');
    const rows = section.locator('[data-media-order-item]');
    const moveButton = (id, direction) => section.locator(`[data-media-order-item="${id}"] [data-media-move="${direction}"]`);
    const save = section.getByRole('button', { name: 'ذخیره ترتیب نمایش' });
    const original = await rows.evaluateAll((items) => items.map((item) => item.dataset.mediaOrderItem));

    try {
        await page.setViewportSize({ width: 390, height: 844 });
        await moveButton('slot-catalog', 'first').press('Enter');
        await expect(moveButton('slot-catalog', 'down')).toBeFocused();
        await moveButton('slot-video', 'down').click();

        await save.click();
        await expect(page).toHaveURL(/#landing-media-order$/);
        await expect(rows.nth(0)).toHaveAttribute('data-media-order-item', 'slot-catalog');
        await expect(rows.nth(1)).toHaveAttribute('data-media-order-item', 'slot-product');

        await page.goto('/');
        const gallery = page.locator('[data-portrait-gallery]');
        const slides = gallery.locator('.landing-slide');
        await expect(slides.nth(0).locator('img')).toHaveAttribute('src', /\/images\/docs\/catalog\.webp$/);
        await expect(slides.nth(1).locator('img')).toHaveAttribute('data-image-src', /\/images\/docs\/product\.webp$/);
        await expect(slides.nth(0)).not.toHaveAttribute('inert');
        await gallery.locator('[data-portrait-step="1"]').click();
        await expect(slides.nth(1)).not.toHaveAttribute('inert');
    } finally {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto(adminPath);
        for (const id of original.reverse()) {
            const button = moveButton(id, 'first');
            if (await button.isEnabled()) await button.click();
        }
        await save.click();
    }
});

test('landing media confirms deletion and offers to restore hidden presets', async ({ page }) => {
    await login(page);
    const adminPath = '/admin/settings/landing-media';
    await page.goto(adminPath);
    const row = page.locator('[data-media-order-item="slot-product"]');
    const remove = row.getByRole('button', { name: /^حذف/ });
    const restore = page.locator('button[name="landing_reset[product]"]');
    await expect(row.locator('.admin-media-order-source')).toHaveAttribute('href', /\/images\/docs\/product\.webp$/);
    await expect(restore).toHaveCount(0);

    page.once('dialog', (dialog) => dialog.dismiss());
    await remove.click();
    await expect(row).toBeVisible();

    try {
        page.once('dialog', (dialog) => dialog.accept());
        await remove.click();
        await expect(page).toHaveURL(/#landing-media-order$/);
        await expect(row).toHaveCount(0);
        await expect(restore).toBeVisible();
        await page.goto('/');
        await expect(page.locator('.landing-slide img[src$="/product.webp"]')).toHaveCount(0);
    } finally {
        await page.goto(adminPath);
        if (await restore.isVisible()) {
            await restore.click();
            await expect(page).toHaveURL(/#landing-media-row-slot-product$/);
        }
        await expect(row).toBeVisible();
    }
});

test('Samandehi logo accepts SVG and a link and only shows on the wide landing page', async ({ page }) => {
    const adminPath = '/admin/settings/landing-media';
    const verificationUrl = 'https://example.test/samandehi/verify';
    const settings = page.getByRole('region', { name: 'لوگوی ساماندهی', exact: true });
    const logo = page.locator('.site-samandehi-logo');
    const contentScroll = page.locator('.content-scroll');
    await login(page);
    await page.goto('/');
    await expect(logo).toHaveCount(0);

    await page.goto(adminPath);
    await settings.getByLabel('کد SVG لوگو').fill('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 40"><rect width="80" height="40" fill="#008855"/></svg>');
    await settings.getByLabel('نشانی پیوند لوگو (اختیاری)').fill(verificationUrl);
    await settings.getByRole('button', { name: 'ذخیره تنظیمات لوگو' }).click();
    await expect(page.locator('.flash')).toHaveText('لوگوی ساماندهی ذخیره شد.');
    const logoUrl = await settings.getByRole('img', { name: 'پیش‌نمایش لوگوی ساماندهی' }).getAttribute('src');
    expect(logoUrl).toMatch(/\.svg$/);

    let releaseLogo;
    const loading = new Promise((resolve) => { releaseLogo = resolve; });
    await page.route(logoUrl, async (route) => {
        await loading;
        await route.continue();
    });

    try {
        await page.setViewportSize({ width: 1099, height: 900 });
        await page.goto('/', { waitUntil: 'domcontentloaded' });
        await expect(logo).toHaveCSS('display', 'none');

        await page.setViewportSize({ width: 1100, height: 900 });
        await expect(logo).toBeVisible();
        const frame = logo.locator('[data-media-frame]');
        await expect(frame).toHaveClass(/\bis-loading\b/);
        await expect.poll(() => frame.evaluate((element) => getComputedStyle(element, '::before').animationName)).toBe('docMediaShimmerRTL');

        releaseLogo();
        await expect(frame).not.toHaveClass(/\bis-loading\b/);
        await expect.poll(() => logo.getByRole('img').evaluate((image) => image.naturalWidth)).toBeGreaterThan(0);

        for (const width of [1440, 1920]) {
            await page.setViewportSize({ width, height: 1000 });
            const logoBox = await logo.boundingBox();
            const footerBox = await page.locator('.site-footer').boundingBox();
            expect(logoBox).toMatchObject({ x: 16, width: 100, height: 100 });
            expect(footerBox.y - logoBox.y - logoBox.height).toBe(12);
            expect(await logo.locator('img').boundingBox()).toEqual(logoBox);
            expect(await contentScroll.boundingBox()).toMatchObject({ x: 0, width });

            for (const selector of ['.landing-hero', '.landing-preview']) {
                const section = await page.locator(selector).boundingBox();
                expect(section.x).toBeCloseTo(width - section.x - section.width, 1);
            }
        }
        await expect(page.locator('.site-footer .site-samandehi-logo')).toHaveCount(0);

        await expect(logo).toHaveAttribute('href', verificationUrl);
        await page.context().route(verificationUrl, (route) => route.fulfill({ body: 'Verification page' }), { times: 1 });
        const [verificationPage] = await Promise.all([page.context().waitForEvent('page'), logo.click()]);
        await expect(verificationPage).toHaveURL(verificationUrl);
        await verificationPage.close();

        await logo.evaluate((element) => { element.dataset.softNavigation = 'preserved'; });
        await page.locator('[data-header-tab="nav"]').click();
        await expect(page).toHaveURL('/docs/start/introduction');
        await expect(logo).toHaveCSS('display', 'none');
        await expect(contentScroll).toHaveCSS('padding-left', '0px');

        await page.locator('[data-header-tab="home"]').click();
        await expect(page).toHaveURL('/');
        await expect(logo).toHaveAttribute('data-soft-navigation', 'preserved');
        await expect(logo).toBeVisible();

        for (const path of ['/blog', '/changelog', '/search?q=Laravel']) {
            await page.goto(path);
            await expect(logo).toHaveCSS('display', 'none');
            await expect(contentScroll).toHaveCSS('padding-left', '0px');
        }
    } finally {
        releaseLogo();
        await page.unroute(logoUrl);
        await page.goto(adminPath);
        await settings.getByRole('button', { name: 'حذف لوگو' }).click();
    }

    await expect(page.locator('.flash')).toHaveText('لوگوی ساماندهی حذف شد.');
    await expect(settings.getByRole('img')).toHaveCount(0);
    await expect(settings.getByLabel('نشانی پیوند لوگو (اختیاری)')).toHaveValue('');
    expect((await page.request.get(logoUrl)).status()).toBe(404);
    await page.goto('/');
    await expect(logo).toHaveCount(0);
});

test('landing page settings save CKEditor content and FAQ changes', async ({ page }) => {
    await login(page);
    await page.goto('/admin/settings/landing-media');
    const nav = page.getByRole('navigation', { name: 'مدیریت مستندات' });
    const settingsLink = nav.getByRole('link', { name: 'تنظیمات لندینگ پیج' });
    await settingsLink.click();
    await expect(settingsLink).toHaveAttribute('aria-current', 'page');

    const form = page.locator('#landing-content-form');
    const webviewField = form.locator('.field').filter({ has: page.locator('#webview_body') });
    const webview = webviewField.locator('.ck-content');
    await expect(form).toHaveAttribute('data-editor-ready', 'true');
    await webview.fill('توضیحات تازهٔ وب‌ویو');
    await webview.press('Control+a');
    await webviewField.getByRole('button', { name: 'درشت', exact: true }).click();
    await expect(webview.locator('strong')).toHaveText('توضیحات تازهٔ وب‌ویو');

    const rows = form.locator('[data-landing-faq-row]');
    const firstRow = rows.first();
    await firstRow.getByLabel('سوال', { exact: true }).fill('چطور افزونه را نصب کنم؟');
    await firstRow.locator('.ck-content').fill('راهنمای نصب را باز کنید.');
    const removedQuestion = await rows.nth(1).getByLabel('سوال', { exact: true }).inputValue();
    await rows.nth(1).getByRole('button', { name: 'حذف سوال' }).click();
    await expect(rows).toHaveCount(4);

    await form.getByRole('button', { name: 'افزودن سوال' }).click();
    await expect(rows).toHaveCount(5);
    const newRow = rows.last();
    await newRow.getByLabel('سوال', { exact: true }).fill('مستندات کجاست؟');
    await newRow.locator('.ck-content').fill('از منوی اصلی وارد شوید.');
    await form.getByRole('button', { name: 'ذخیره تغییرات' }).click();
    await expect(page.locator('.flash')).toHaveText('تنظیمات لندینگ پیج ذخیره شد.');
    await expect(rows.last().locator('.ck-content')).toHaveText('از منوی اصلی وارد شوید.');

    await page.goto('/');
    await expect(page.locator('.landing-mode-grid strong')).toHaveText('توضیحات تازهٔ وب‌ویو');
    const faq = page.locator('.landing-faq');
    await expect(faq.getByRole('heading', { name: 'چطور افزونه را نصب کنم؟' })).toBeVisible();
    await expect(faq.getByText('راهنمای نصب را باز کنید.')).toBeVisible();
    await expect(faq.getByRole('heading', { name: 'مستندات کجاست؟' })).toBeVisible();
    await expect(faq.getByRole('heading', { name: removedQuestion })).toHaveCount(0);
});

test('CKEditor saves Markdown, renders safely, and prevents duplicate submit', async ({ page }) => {
    await login(page);
    await page.goto('/admin/pages/create');

    await expect(page.locator('form[data-editor-ready="true"]')).toBeVisible();
    await expect(page.locator('.ck-editor')).toBeVisible();
    await expect(page.locator('textarea#content')).toBeHidden();

    for (const name of [
        'درشت', 'کج', 'خط خورده', 'لیست عددی', 'لیست نشانه‌دار', 'پیوند',
        'بلوک نقل قول', 'کد', 'درج بلوک کد', 'درج جدول', 'قرار دادن تصویر',
    ]) {
        await expect(page.getByRole('button', { name, exact: true }).first()).toBeVisible();
    }

    await page.locator('input[name="title"]').fill('صفحه آزمون ادیتور');
    await page.locator('input[name="slug"]').fill('editor-e2e');
    await page.locator('input[name="summary"]').fill('آزمون ذخیره Markdown');

    const editable = page.locator('.ck-content');
    await editable.click();
    await page.locator('.ck-heading-dropdown').click();
    await page.locator('.ck-heading_heading2').click();
    await editable.type('تیتر آزمون');
    await editable.press('Enter');

    await page.getByRole('button', { name: 'درشت', exact: true }).click();
    await editable.type('متن پررنگ');
    await page.getByRole('button', { name: 'درشت', exact: true }).click();
    await editable.press('Enter');

    await editable.type('لینک نمونه');
    await editable.press('Shift+Control+ArrowLeft');
    await page.getByRole('button', { name: 'پیوند', exact: true }).click();
    await expect(page.getByRole('textbox', { name: 'نشانی اینترنتی پیوند' })).toBeVisible();
    await page.getByRole('textbox', { name: 'نشانی اینترنتی پیوند' }).fill('https://example.com/a123');
    await page.getByRole('button', { name: 'Insert', exact: true }).click();
    await editable.press('ArrowRight');
    await editable.press('Enter');

    await page.getByRole('button', { name: 'درج جدول', exact: true }).click();
    await page.getByRole('button', { name: '2 × 2', exact: true }).click();
    await expect(editable.locator('table')).toBeVisible();
    await editable.locator('td').first().click();
    await editable.locator('td').first().type('سلول آزمون');
    await editable.press('ArrowDown');

    await page.getByRole('button', { name: 'قرار دادن تصویر', exact: true }).click();
    await page.getByRole('button', { name: 'Insert via URL', exact: true }).click();
    const imageUrlInput = page.locator('.ck-image-insert-form input, .ck-dialog input').last();
    await expect(imageUrlInput).toBeVisible();
    await imageUrlInput.fill('/images/wordpress-app-architecture.png');
    await page.getByRole('dialog').getByRole('button', { name: 'Insert', exact: true }).click();
    await page.getByRole('button', { name: 'تغییر متن جایگزین تصویر', exact: true }).click();
    const alternativeInput = page.getByRole('textbox', { name: /متن جایگزین|Text alternative/ });
    await expect(alternativeInput).toBeVisible();
    await alternativeInput.fill('نمودار معماری اپ ساز');
    await page.getByRole('button', { name: 'ذخیره', exact: true }).last().click();

    await editable.press('Enter');
    await page.getByRole('button', { name: 'درج بلوک کد', exact: true }).first().click();
    await editable.type('const x = 123;');

    const submitButton = page.getByRole('button', { name: 'ذخیره', exact: true });
    await Promise.all([
        page.waitForURL(/\/admin\/pages$/),
        submitButton.evaluate((button) => {
            button.click();
            button.click();
        }),
    ]);

    await expect(page.locator('tr', { hasText: 'صفحه آزمون ادیتور' })).toHaveCount(1);
    await page.locator('tr', { hasText: 'صفحه آزمون ادیتور' }).locator('a[href$="/edit"]').click();
    await expect(page.locator('form[data-editor-ready="true"]')).toBeVisible();

    const markdown = await page.locator('textarea#content').inputValue();
    expect(markdown).toContain('## تیتر آزمون');
    expect(markdown).toContain('**متن پررنگ**');
    expect(markdown).toContain('https://example.com/a123');
    expect(markdown).toContain('سلول آزمون');
    expect(markdown).toContain('wordpress-app-architecture.png');
    expect(markdown).toContain('نمودار معماری اپ ساز');
    expect(markdown).toContain('const x = 123;');

    await page.goto('/docs/start/editor-e2e');
    await expect(page.locator('h2', { hasText: 'تیتر آزمون' })).toBeVisible();
    await expect(page.locator('strong', { hasText: 'متن پررنگ' })).toBeVisible();
    await expect(page.locator('table')).toBeVisible();
    await expect(page.locator('img[src="/images/wordpress-app-architecture.png"]')).toHaveAttribute('alt', 'نمودار معماری اپ ساز');
    await expect(page.locator('code', { hasText: 'const x = 123;' })).toBeVisible();
    await expect(page.locator('script', { hasText: 'alert(' })).toHaveCount(0);
});

test('Source shows HTML, applies edits, cancels changes, and submits as Markdown', async ({ page }) => {
    await login(page);
    await page.goto('/admin/pages/create');
    await expect(page.locator('form[data-editor-ready="true"]')).toBeVisible();

    await page.locator('input[name="title"]').fill('آزمون Source');
    await page.locator('input[name="slug"]').fill('source-e2e');

    const editable = page.locator('.ck-content');
    await editable.click();
    await page.locator('.ck-heading-dropdown').click();
    await page.locator('.ck-heading_heading2').click();
    await editable.type('تیتر Source');
    await editable.press('Enter');

    await page.getByRole('button', { name: 'درشت', exact: true }).click();
    await editable.type('متن Source');
    await page.getByRole('button', { name: 'درشت', exact: true }).click();
    await editable.press('Enter');

    await page.getByRole('button', { name: 'لیست عددی', exact: true }).click();
    await editable.type('مورد Source');
    await editable.press('Enter');
    await editable.press('Enter');

    await page.getByRole('button', { name: 'درج جدول', exact: true }).click();
    await page.getByRole('button', { name: '2 × 2', exact: true }).click();
    await expect(editable.locator('table')).toBeVisible();
    await editable.locator('td').first().click();
    await editable.locator('td').first().type('سلول Source');

    const sourceButton = page.getByRole('button', { name: 'Source', exact: true });
    await sourceButton.click();

    const sourceArea = page.locator('.ck-source-editing-area textarea');
    await expect(sourceArea).toBeVisible();
    const html = await sourceArea.inputValue();
    expect(html).toContain('<h2>');
    expect(html).toContain('<strong>');
    expect(html).toContain('<ol>');
    expect(html).toContain('<table>');
    expect(html).not.toContain('## تیتر Source');
    expect(html).not.toContain('**متن Source**');

    await sourceArea.fill(`${html}\n<p>متن HTML جدید</p>`);
    await sourceButton.click();
    await expect(editable.locator('p', { hasText: 'متن HTML جدید' })).toBeVisible();

    await sourceButton.click();
    const beforeCancel = await sourceArea.inputValue();
    await sourceArea.fill(`${beforeCancel}\n<p>لغو شود</p>`);
    await page.getByRole('button', { name: 'لغو', exact: true }).click();
    await expect(editable.locator('p', { hasText: 'لغو شود' })).toHaveCount(0);
    await expect(editable.locator('p', { hasText: 'متن HTML جدید' })).toBeVisible();

    await sourceButton.click();
    await expect(sourceArea).toBeVisible();
    await page.getByRole('button', { name: 'ذخیره', exact: true }).click();
    await expect(page).toHaveURL(/\/admin\/pages$/);

    await page.locator('tr', { hasText: 'آزمون Source' }).locator('a[href$="/edit"]').click();
    await expect(page.locator('form[data-editor-ready="true"]')).toBeVisible();
    const markdown = await page.locator('textarea#content').inputValue();
    expect(markdown).toContain('## تیتر Source');
    expect(markdown).toContain('**متن Source**');
    expect(markdown).toContain('1. مورد Source');
    expect(markdown).toContain('سلول Source');
    expect(markdown).toContain('متن HTML جدید');
    expect(markdown).not.toContain('لغو شود');

    await page.goto('/docs/start/source-e2e');
    await expect(page.locator('h2', { hasText: 'تیتر Source' })).toBeVisible();
    await expect(page.locator('strong', { hasText: 'متن Source' })).toBeVisible();
    await expect(page.locator('p', { hasText: 'متن HTML جدید' })).toBeVisible();
    await expect(page.locator('p', { hasText: 'لغو شود' })).toHaveCount(0);
});

test('empty content shows an accessible error and submits after correction', async ({ page }) => {
    await login(page);
    await page.goto('/admin/pages/create');
    await expect(page.locator('form[data-editor-ready="true"]')).toBeVisible();

    await page.locator('input[name="title"]').fill('اعتبارسنجی خالی');
    await page.locator('input[name="slug"]').fill('editor-empty');
    await page.getByRole('button', { name: 'ذخیره', exact: true }).click();

    await expect(page.locator('.editor-required-error')).toBeVisible();
    await expect(page).toHaveURL(/\/admin\/pages\/create$/);

    await page.locator('.ck-content').click();
    await page.locator('.ck-content').type('محتوای معتبر');
    await page.getByRole('button', { name: 'ذخیره', exact: true }).click();

    await expect(page).toHaveURL(/\/admin\/pages$/);
    await expect(page.locator('tr', { hasText: 'اعتبارسنجی خالی' })).toHaveCount(1);
});

test('validation errors restore Markdown and initialize the editor again', async ({ page }) => {
    await login(page);
    await page.goto('/admin/pages/create');
    await expect(page.locator('form[data-editor-ready="true"]')).toBeVisible();

    await page.locator('input[name="title"]').fill('بازیابی محتوا');
    await page.locator('input[name="slug"]').fill('bad slug!');
    await page.locator('.ck-content').click();
    await page.locator('.ck-content').type('متن باقی‌مانده');
    await page.getByRole('button', { name: 'ذخیره', exact: true }).click();

    await expect(page.locator('.errors-box')).toBeVisible();
    await expect(page.locator('form[data-editor-ready="true"]')).toBeVisible();
    await expect(page.locator('textarea#content')).toHaveValue(/متن باقی‌مانده/);
});

test('the plain textarea remains available without JavaScript and raw HTML is stripped', async ({ browser }) => {
    const context = await browser.newContext({
        baseURL: 'http://127.0.0.1:8175',
        javaScriptEnabled: false,
    });
    const page = await context.newPage();

    await login(page);
    await page.goto('/admin/pages/create');
    await expect(page.locator('textarea#content')).toBeVisible();
    await expect(page.locator('.ck-editor')).toHaveCount(0);

    await page.locator('input[name="title"]').fill('حالت بدون JavaScript');
    await page.locator('input[name="slug"]').fill('editor-no-js');
    await page.locator('textarea#content').fill("## متن fallback\n\n<script>alert('x')</script>");
    await page.getByRole('button', { name: 'ذخیره', exact: true }).click();

    await expect(page).toHaveURL(/\/admin\/pages$/);
    await page.goto('/docs/start/editor-no-js');
    await expect(page.locator('h2', { hasText: 'متن fallback' })).toBeVisible();
    await expect(page.locator('script', { hasText: 'alert(' })).toHaveCount(0);

    await context.close();
});
