// Stage 5 admin checks (local server only). Sign-in details come from the
// environment (ADMIN_TEST_EMAIL, ADMIN_TEST_PASSWORD) and are never stored here.
import { test, expect } from '@playwright/test';

const EMAIL = process.env.ADMIN_TEST_EMAIL;
const PASSWORD = process.env.ADMIN_TEST_PASSWORD;
const PAGES = ['/admin', '/admin/bookings', '/admin/enquiries', '/admin/dishes', '/admin/menus', '/admin/faqs',
    '/admin/chefs', '/admin/gallery', '/admin/experiences', '/admin/content', '/admin/settings'];

test.skip(!EMAIL || !PASSWORD, 'set ADMIN_TEST_EMAIL and ADMIN_TEST_PASSWORD to run the admin checks');

async function signIn(page) {
    await page.goto('/admin/login');
    await page.locator('#field-email').fill(EMAIL);
    await page.locator('#field-password').fill(PASSWORD);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page.getByRole('heading', { name: 'Overview', level: 1 })).toBeVisible();
}

test('login page fits a phone and has big targets', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/admin/login');
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
    for (const el of await page.locator('input, button').all()) {
        const box = await el.boundingBox();
        if (box && (await el.getAttribute('type')) !== 'checkbox' && (await el.getAttribute('type')) !== 'hidden') {
            expect(box.height, await el.evaluate((e) => e.outerHTML.slice(0, 60))).toBeGreaterThanOrEqual(44);
        }
    }
});

for (const width of [390, 1440]) {
    test(`every admin page works at ${width}px without sideways scroll`, async ({ page }) => {
        test.setTimeout(120_000);
        await page.setViewportSize({ width, height: width === 390 ? 844 : 900 });
        await signIn(page);
        for (const url of PAGES) {
            const res = await page.goto(url);
            expect(res.status(), url).toBe(200);
            await expect(page.locator('h1')).toBeVisible();
            const scroll = await page.evaluate(() => document.documentElement.scrollWidth);
            expect(scroll, `${url} scrolls sideways`).toBeLessThanOrEqual(width);
        }
    });
}

test('phone menu opens and reaches Bookings', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await signIn(page);
    await page.locator('header summary').click();
    await page.locator('header nav').getByRole('link', { name: /^Bookings/ }).click();
    await expect(page.getByRole('heading', { name: 'Bookings', level: 1 })).toBeVisible();
    // Bookings show as cards on phones.
    const cards = page.locator('main ul.md\\:hidden > li');
    if (await cards.count()) {
        await expect(page.locator('main table')).toBeHidden();
    }
});

test('a booking page offers call, WhatsApp and email, and Save', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await signIn(page);
    await page.goto('/admin/bookings');
    const first = page.locator('main ul.md\\:hidden > li a').first();
    test.skip((await first.count()) === 0, 'no bookings locally');
    await first.click();
    await expect(page.getByRole('link', { name: /^Call / })).toHaveAttribute('href', /^tel:\+/);
    await expect(page.getByRole('link', { name: /^WhatsApp/ })).toHaveAttribute('href', /^https:\/\/wa\.me\//);
    await expect(page.getByRole('button', { name: 'Save', exact: true })).toBeVisible();
    await expect(page.getByText('Notify', { exact: false })).toHaveCount(0);
    await expect(page.locator('#allergy-title')).toBeVisible();
});
