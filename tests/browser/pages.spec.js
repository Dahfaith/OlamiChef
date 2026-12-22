// Stage 3 layout checks on the real pages (local server only):
// - the WhatsApp button never covers the strip's Pause button, at any size
//   and at any scroll position while the strip passes through the screen;
// - experience panels have no large empty space at 768 and 1024;
// - no page scrolls sideways at 360/390/768/1024/1440.
import { test, expect } from '@playwright/test';

const SIZES = [
    { width: 360, height: 640 }, { width: 390, height: 844 }, { width: 768, height: 1024 },
    { width: 1024, height: 768 }, { width: 1280, height: 720 }, { width: 1366, height: 768 },
    { width: 1440, height: 900 }, { width: 1920, height: 1080 },
];

const overlap = (a, b) => !(a.right <= b.left || b.right <= a.left || a.bottom <= b.top || b.bottom <= a.top);

for (const size of SIZES) {
    for (const url of ['/', '/?as=live']) {
        test(`WhatsApp never covers Pause on ${url} at ${size.width}x${size.height}`, async ({ page }) => {
            await page.setViewportSize(size);
            await page.goto(url);
            const wa = page.locator('body > [data-whatsapp]');
            await expect(wa, 'WhatsApp button present (needs a number in local admin)').toHaveCount(1);
            // Production today has no approved dishes, so no strip: nothing to cover.
            if (url.includes('as=live') && (await page.locator('[data-marquee]').count()) === 0) {
                test.info().annotations.push({ type: 'note', description: 'no strip on this page' });
                return;
            }
            const strip = page.locator('[data-marquee]').first();
            const top = await strip.evaluate((el) => el.getBoundingClientRect().top + scrollY);

            // Walk the strip from the bottom of the screen to the top, in small steps.
            const hits = [];
            for (let y = top - size.height; y <= top + 200; y += 24) {
                await page.evaluate((v) => window.scrollTo(0, Math.max(0, v)), y);
                await page.waitForTimeout(30);
                const r = await page.evaluate(() => {
                    const box = (el) => { const b = el.getBoundingClientRect(); return { left: b.left, right: b.right, top: b.top, bottom: b.bottom }; };
                    const w = document.querySelector('body > [data-whatsapp]');
                    const p = document.querySelector('[data-marquee-toggle]');
                    return { w: box(w), p: box(p), visible: getComputedStyle(w).display !== 'none' };
                });
                if (r.visible && overlap(r.w, r.p)) hits.push(Math.round(y));
            }
            // The button also grows from round icon to full label: check after it settles.
            await page.waitForTimeout(400);
            expect(hits, 'scroll positions where WhatsApp covers Pause').toEqual([]);
        });
    }
}

for (const width of [768, 1024]) {
    test(`homepage panels have no large empty space at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 1000 });
        await page.goto('/?as=live');
        const gaps = await page.evaluate(() => [...document.querySelectorAll('[data-panel]')].map((a) => {
            // Vertical space used by the words (title, text, link). The photo is left
            // out on purpose: a tall photo beside short text still leaves a hole.
            const parts = [...a.querySelectorAll('h2, h3, h4, [data-panel-body], [data-panel-cta]')]
                .map((el) => el.getBoundingClientRect()).filter((b) => b.height > 0).sort((x, y) => x.top - y.top);
            let used = 0, end = -Infinity;
            for (const b of parts) {
                if (b.top > end) { used += b.height; end = b.bottom; } else if (b.bottom > end) { used += b.bottom - end; end = b.bottom; }
            }
            const box = a.getBoundingClientRect();
            const cs = getComputedStyle(a);
            const inner = box.height - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom);
            return { title: a.querySelector('h2,h3,h4').textContent.trim(), empty: Math.round(inner - used) };
        }));
        expect(gaps.length).toBeGreaterThan(0);
        for (const g of gaps) {
            // Designed gaps between title, text and link are about 32-48px each; no hole beyond that.
            expect(g.empty, `${g.title} empty space`).toBeLessThanOrEqual(140);
        }
    });
}

const PAGES = [
    '/', '/experiences', '/experiences/private-dining', '/experiences/luxury-villa-stays',
    '/experiences/celebrations-and-special-occasions', '/experiences/culinary-teams-for-larger-events',
    '/chefs', '/sample-menus', '/gallery', '/about', '/contact', '/book', '/track',
    '/track?reference_number=OCC-0&email=a@example.com', '/privacy', '/not-a-page',
];

for (const width of [360, 390, 768, 1024, 1440]) {
    test(`no sideways scroll on any page at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        const bad = [];
        for (const path of PAGES) {
            for (const live of [false, true]) {
                if (live && path === '/privacy') continue; // a 404 in production
                const url = live ? path + (path.includes('?') ? '&' : '?') + 'as=live' : path;
                await page.goto(url);
                const r = await page.evaluate(() => {
                    window.scrollTo(10000, window.scrollY);
                    const x = window.scrollX;
                    window.scrollTo(0, window.scrollY);
                    return { x, extra: document.documentElement.scrollWidth - window.innerWidth };
                });
                if (r.x !== 0 || r.extra > 0) bad.push(`${url} (+${r.extra}px)`);
            }
        }
        expect(bad).toEqual([]);
    });
}

test('every tap target on the booking form is at least 44px tall', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/book');
    const small = await page.evaluate(() => [...document.querySelectorAll('main input:not([type=hidden]):not([name=website]), main select, main textarea, main button, main a')]
        .filter((el) => el.offsetParent !== null && !el.closest('p'))
        .map((el) => ({ name: el.name || el.textContent.trim(), h: el.getBoundingClientRect().height }))
        .filter((x) => x.h < 44));
    expect(small).toEqual([]);
});
