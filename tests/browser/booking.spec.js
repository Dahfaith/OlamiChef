// Stage 4: step-by-step booking in a real browser (local server only).
// Bookings made here go into the local SQLite database only.
import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

// Send is limited to 10 enquiries per 15 minutes; this file sends more than
// that over repeated runs, so start from clear counters (local cache only).
test.beforeAll(() => {
    execFileSync(process.env.PHP_BINARY || 'C:/xampp/php/php.exe', ['artisan', 'cache:clear'], { stdio: 'ignore' });
});

const day = (n) => {
    const d = new Date(Date.now() + n * 864e5);
    return d.toISOString().slice(0, 10);
};

const EXPERIENCES = {
    event: 'private-dining',
    residency: 'luxury-villa-stays',
    placement: 'private-chef-services',
};

async function startFresh(page, query = '') {
    await page.goto('/book' + query);
    const reset = page.getByRole('button', { name: 'Clear my answers and start again' });
    if (await reset.count()) {
        await reset.click();
        await page.goto('/book' + query);
    }
}

/** Fill steps 1-4 for an experience; ends on the review step. */
async function fillAll(page, kind, query = '') {
    await startFresh(page, query);
    await page.locator(`#group-service_slug-${EXPERIENCES[kind]}`).check();
    await page.getByRole('button', { name: 'Continue' }).click();

    await page.locator('#field-preferred_date').fill(day(20));
    if (kind === 'event') await page.locator('#field-preferred_time').fill('19:30');
    if (kind === 'residency') await page.locator('#field-end_date').fill(day(27));
    await page.locator('#field-event_location').fill('Constantia, Cape Town');
    await page.getByRole('button', { name: 'Continue' }).click();

    await page.locator('#field-guest_count').fill('6');
    if (kind === 'residency') {
        await page.locator('#group-meals_needed-breakfast').check();
        await page.locator('#group-meals_needed-dinner').check();
    }
    if (kind === 'placement') await page.locator('#group-days_per_week-5').check();
    await page.locator('#group-has_allergies-yes').check();
    await page.locator('#field-allergies').fill('Peanuts (severe)');
    await page.getByRole('button', { name: 'Continue' }).click();

    await page.locator('#field-full_name').fill('Browser Test');
    await page.locator('#field-email').fill('browser.test@example.com');
    await page.locator('#field-phone_number').fill('82 000 0000');
    await page.locator('#field-privacy_consent').check();
    await page.getByRole('button', { name: 'Review your enquiry' }).click();
    await expect(page.getByRole('heading', { name: 'Review and send', level: 2 })).toBeVisible();
}

test.describe('without JavaScript', () => {
    test.use({ javaScriptEnabled: false });

    test('a private dining enquiry can be made from start to finish', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await fillAll(page, 'event');
        await expect(page.getByText('Peanuts (severe)')).toBeVisible();
        await page.getByRole('button', { name: 'Send enquiry' }).click();
        await expect(page).toHaveURL(/\/book\/received$/);
        await expect(page.locator('[data-reference]')).toHaveText(/^OCC-\d{4}-\d{4}[0-9A-F]{2}$/);
        // The Copy button needs JavaScript, so it stays out of the way.
        await expect(page.locator('[data-copy]')).toBeHidden();
    });

    test('Back keeps answers, and errors show beside the field', async ({ page }) => {
        await startFresh(page);
        await page.locator('#group-service_slug-luxury-villa-stays').check();
        await page.getByRole('button', { name: 'Continue' }).click();
        await page.locator('#field-event_location').fill('Camps Bay');
        await page.getByRole('button', { name: 'Back' }).click();
        await expect(page.locator('#group-service_slug-luxury-villa-stays')).toBeChecked();
        await page.getByRole('button', { name: 'Continue' }).click();
        await expect(page.locator('#field-event_location')).toHaveValue('Camps Bay');

        await page.getByRole('button', { name: 'Continue' }).click();
        await expect(page.locator('#field-preferred_date-error')).toHaveText('Choose a date.');
        await expect(page.locator('#field-end_date-error')).toHaveText('Choose a departure date.');
        await expect(page.locator('#field-preferred_date')).toBeFocused();
    });
});

test('the first field with an error gets focus (with JavaScript too)', async ({ page }) => {
    await startFresh(page, '?service=private-chef-services');
    await page.getByRole('button', { name: 'Continue' }).click();
    await page.locator('#field-preferred_date').fill(day(10));
    await page.getByRole('button', { name: 'Continue' }).click();
    await expect(page.locator('#field-event_location')).toBeFocused();
    await expect(page.locator('#field-event_location')).toHaveAttribute('aria-invalid', 'true');
});

test('pressing Send twice sends once', async ({ page }) => {
    await fillAll(page, 'placement');
    let posts = 0;
    page.on('request', (r) => { if (r.method() === 'POST' && new URL(r.url()).pathname === '/book') posts++; });
    const send = page.getByRole('button', { name: 'Send enquiry' });
    await send.evaluate((b) => { b.click(); b.click(); b.click(); });
    await expect(page).toHaveURL(/\/book\/received$/);
    expect(posts).toBe(1);
});

test('no answers in browser storage or in any URL', async ({ page }) => {
    const urls = [];
    page.on('request', (r) => urls.push(r.url()));
    await fillAll(page, 'residency');
    await page.getByRole('button', { name: 'Send enquiry' }).click();
    await expect(page).toHaveURL(/\/book\/received$/);

    const stored = await page.evaluate(() => ({ local: localStorage.length, session: sessionStorage.length }));
    expect(stored).toEqual({ local: 0, session: 0 });
    const leaked = urls.filter((u) => /browser|example\.com|Peanuts|Constantia|82%20000|OCC-/i.test(decodeURIComponent(u)));
    expect(leaked).toEqual([]);
});

for (const width of [360, 390, 1440]) {
    test(`the reference stays on one line, with a Copy button, at ${width}px`, async ({ page, context, browserName }) => {
        await context.grantPermissions(['clipboard-read', 'clipboard-write']).catch(() => {});
        await page.setViewportSize({ width, height: 844 });
        await fillAll(page, 'event');
        await page.getByRole('button', { name: 'Send enquiry' }).click();
        const ref = page.locator('[data-reference]');
        const r = await ref.evaluate((el) => {
            const lh = parseFloat(getComputedStyle(el).lineHeight);
            const panel = el.closest('.tone-aubergine').getBoundingClientRect();
            const b = el.getBoundingClientRect();
            return { lines: Math.round(b.height / lh), fits: b.right <= panel.right - 8, font: getComputedStyle(el).fontFamily };
        });
        expect(r.lines).toBe(1);
        expect(r.fits).toBe(true);
        expect(r.font).toMatch(/Instrument Sans/);

        const copy = page.getByRole('button', { name: 'Copy reference' });
        await expect(copy).toBeVisible();
        expect((await copy.boundingBox()).height).toBeGreaterThanOrEqual(44);
        await copy.click();
        await expect(page.locator('#copy-status')).toHaveText(/Reference copied|Couldn’t copy/);
    });
}

test('Holiday culinary experiences asks one event or several days first', async ({ page }) => {
    await startFresh(page, '?service=holiday-culinary-experiences');
    await page.getByRole('button', { name: 'Continue' }).click();
    await expect(page.getByRole('group', { name: /Is this for one event or several days/ })).toBeVisible();
    await expect(page.locator('#field-preferred_date')).toHaveCount(0);
    await page.locator('#group-holiday_length-several').check();
    await page.getByRole('button', { name: 'Continue' }).click();
    await expect(page.locator('#field-end_date')).toBeVisible();
    await expect(page.locator('#field-preferred_time')).toHaveCount(0);
    await page.locator('#group-holiday_length-one').check();
    await page.getByRole('button', { name: 'Continue' }).click();
    // Switched to one event: the time question appears, with an error to fill it.
    await expect(page.locator('#field-preferred_time')).toBeVisible();
    await expect(page.locator('#field-end_date')).toHaveCount(0);
});

test('no floating WhatsApp button on the form pages; a normal link instead', async ({ page }) => {
    for (const url of ['/book', '/contact', '/track']) {
        await page.goto(url);
        await expect(page.locator('body > [data-whatsapp]'), url).toHaveCount(0);
        await expect(page.locator('main a[href^="https://wa.me/"]').first(), url).toBeVisible();
    }
    await page.goto('/about');
    await expect(page.locator('body > [data-whatsapp]')).toHaveCount(1);
});

const STEP_URLS = async (page, kind) => {
    // Reach the review step so every step can be opened directly.
    await fillAll(page, kind);
    return [1, 2, 3, 4, 5].map((n) => `/book?step=${n}`);
};

for (const kind of Object.keys(EXPERIENCES)) {
    test(`every step for ${EXPERIENCES[kind]}: 44px tap targets, no sideways scroll`, async ({ page }) => {
        test.setTimeout(300_000);
        const urls = await STEP_URLS(page, kind);
        const bad = [];
        for (const width of [360, 390, 768, 1024, 1440]) {
            await page.setViewportSize({ width, height: 900 });
            for (const url of urls) {
                for (const live of [false, true]) {
                    await page.goto(live ? `${url}&as=live` : url);
                    const r = await page.evaluate(() => {
                        window.scrollTo(10000, window.scrollY);
                        const x = window.scrollX;
                        window.scrollTo(0, window.scrollY);
                        const small = [...document.querySelectorAll('main input:not([type=hidden]):not([name=website]), main select, main textarea, main button, main a')]
                            .filter((el) => el.offsetParent !== null && !el.closest('p, dd, li'))
                            .map((el) => {
                                // A tick box or radio is tapped through its whole label.
                                const target = ['checkbox', 'radio'].includes(el.type) ? el.closest('label') : el;
                                return { name: el.name || el.textContent.trim(), h: target.getBoundingClientRect().height };
                            })
                            .filter((t) => t.h < 44);
                        return { x, extra: document.documentElement.scrollWidth - window.innerWidth, small };
                    });
                    const tag = `${url}${live ? ' live' : ''} @${width}`;
                    if (r.x !== 0 || r.extra > 0) bad.push(`${tag} scrolls sideways +${r.extra}px`);
                    for (const s of r.small) bad.push(`${tag} ${s.name} is ${Math.round(s.h)}px`);
                }
            }
        }
        expect(bad).toEqual([]);
    });
}
