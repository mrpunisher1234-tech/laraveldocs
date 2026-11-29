import { test, expect } from '@playwright/test';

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
