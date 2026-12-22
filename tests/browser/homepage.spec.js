// Homepage in both states: local with drafts (/) and as production would
// look today (/?as=live, honoured on local only).
import { test, expect } from '@playwright/test';

const STATES = { drafts: '/', live: '/?as=live' };
const WIDTHS = [360, 390, 768, 1024, 1440];

for (const [state, url] of Object.entries(STATES)) {
    for (const width of WIDTHS) {
        test(`${state}: no sideways scroll, panel titles fit at ${width}px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto(url);
            const r = await page.evaluate(() => {
                window.scrollTo(10000, 0);
                const x = window.scrollX;
                window.scrollTo(0, 0);
                const spare = [...document.querySelectorAll('article')].map((a) => {
                    const range = document.createRange();
                    range.selectNodeContents(a.querySelector('h2, h3, h4'));
                    const right = Math.max(...[...range.getClientRects()].map((b) => b.right));
                    return a.getBoundingClientRect().right - parseFloat(getComputedStyle(a).paddingRight) - right;
                });
                return { x, extra: document.documentElement.scrollWidth - innerWidth, spare };
            });
            expect(r.extra).toBeLessThanOrEqual(0);
            expect(r.x).toBe(0);
            for (const s of r.spare) expect(s, 'panel title inside padding').toBeGreaterThanOrEqual(0);
        });
    }
}

test('live state hides drafts, placeholders and empty menu links', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto(STATES.live);
    const html = await page.content();
    for (const marker of ['[PLACEHOLDER]', 'data-placeholder', 'Draft – confirm', 'Region to confirm']) {
        expect(html).not.toContain(marker);
    }
    const nav = page.getByRole('navigation', { name: 'Main', exact: true });
    await expect(nav.getByRole('link', { name: 'Gallery' })).toHaveCount(0);
    await expect(nav.getByRole('link', { name: 'Chefs' })).toHaveCount(0);
    await expect(page.locator('#dishes, [data-marquee]')).toHaveCount(0);
    // Every link on the page goes somewhere real.
    const hrefs = await page.$$eval('a[href]', (as) => [...new Set(as.map((a) => a.href))].filter((h) => h.startsWith(location.origin)));
    for (const href of hrefs) {
        const res = await page.request.get(href.split('#')[0]);
        expect(res.status(), href).toBeLessThan(400);
    }
});

test('WhatsApp is the round icon only, and hides while the footer is on screen', async ({ page }) => {
    for (const width of [390, 1440]) {
        await page.setViewportSize({ width, height: 800 });
        await page.goto(STATES.drafts);
        const wa = page.locator('body > [data-whatsapp]');
        await expect(wa).toHaveAccessibleName(/WhatsApp us/);
        const box = await wa.boundingBox();
        expect(box.width).toBeLessThanOrEqual(60);
        expect(box.height).toBeGreaterThanOrEqual(44);

        // Further down the page it stays the round icon.
        await page.evaluate(() => window.scrollTo(0, document.querySelector('[data-hero]').getBoundingClientRect().bottom + window.scrollY));
        await page.waitForTimeout(300);
        expect((await wa.boundingBox()).width).toBeLessThanOrEqual(60);
        await expect(wa).toBeVisible();

        // Footer on screen: hidden, and out of the tab order.
        await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
        await expect(wa).toHaveAttribute('data-hidden', 'true');
        await expect(wa).toBeHidden();
        await expect(wa).toHaveAttribute('tabindex', '-1');

        await page.evaluate(() => window.scrollTo(0, 0));
        await expect(wa).toHaveAttribute('data-hidden', 'false');
        await expect(wa).toBeVisible();
    }
});

test('menu button lines turn into an X when open', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(STATES.drafts);
    const lines = page.locator('[data-menu-toggle] .menu-icon > span');
    expect(await lines.first().evaluate((el) => getComputedStyle(el).transform)).toBe('none');
    await page.locator('[data-menu-toggle]').click();
    await page.waitForTimeout(400);
    const [a, b] = await lines.evaluateAll((els) => els.map((el) => {
        const r = el.getBoundingClientRect();
        return { t: getComputedStyle(el).transform, cy: r.top + r.height / 2 };
    }));
    expect(a.t).not.toBe('none');
    expect(b.t).not.toBe('none');
    expect(Math.abs(a.cy - b.cy)).toBeLessThanOrEqual(1);
});

for (const width of [360, 390]) {
    test(`strip: every full dish name fits beside Pause at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 844 });
        await page.goto(STATES.drafts);
        const viewport = await page.locator('[data-marquee-viewport]').boundingBox();
        const widths = await page.$$eval('[data-marquee-viewport] ul:not([data-marquee-copy]) li > span:first-child', (els) => els.map((e) => e.getBoundingClientRect().width));
        for (const w of widths) expect(w).toBeLessThanOrEqual(viewport.width);
    });
}

test('phones start the dish row on a real photo; draft badge has an outline', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(STATES.drafts);
    const first = page.locator('[data-filter-list] > li').first();
    await expect(first.locator('img')).toHaveCount(1);
    await expect(first.locator('[data-placeholder]')).toHaveCount(0);
    const badge = first.getByText('Draft', { exact: true });
    expect(await badge.evaluate((el) => getComputedStyle(el).boxShadow)).not.toBe('none');
});

test('enquiry links carry the chosen experience to /book', async ({ page }) => {
    await page.goto(STATES.live);
    const link = page.locator('#enquiry-title ~ ul a').first();
    await expect(link).toHaveAttribute('href', /\/book\?service=[a-z-]+$/);
    await link.click();
    await expect(page).toHaveURL(/\/book\?service=/);
});
