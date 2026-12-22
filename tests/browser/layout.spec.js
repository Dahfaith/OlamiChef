// Layout checks for the Stage 1 components on the styleguide (local only):
// no sideways page scroll, hero fits above the fold, strip controls have their
// own space, dish row swipes on phones and works with the keyboard.
import { test, expect } from '@playwright/test';

const PAGE = '/styleguide';
const WIDTHS = [360, 390, 768, 1024, 1440];

for (const width of WIDTHS) {
    test(`no sideways page scroll at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto(PAGE);
        const r = await page.evaluate(() => {
            window.scrollTo(10000, 0);
            const x = window.scrollX;
            window.scrollTo(0, 0);
            return { x, extra: document.documentElement.scrollWidth - window.innerWidth };
        });
        expect(r.extra, 'scrollWidth beyond viewport').toBeLessThanOrEqual(0);
        expect(r.x, 'page scrolled sideways').toBe(0);
    });

    test(`panel titles fit inside their panel at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto(PAGE);
        const spare = await page.evaluate(() => [...document.querySelectorAll('article')].map((a) => {
            const range = document.createRange();
            range.selectNodeContents(a.querySelector('h2, h3, h4'));
            const right = Math.max(...[...range.getClientRects()].map((x) => x.right));
            return a.getBoundingClientRect().right - parseFloat(getComputedStyle(a).paddingRight) - right;
        }));
        for (const s of spare) expect(s).toBeGreaterThanOrEqual(0);
    });
}

for (const viewport of [{ width: 1440, height: 800 }, { width: 1366, height: 768 }, { width: 390, height: 844 }]) {
    test(`hero at ${viewport.width}x${viewport.height}`, async ({ page }) => {
        await page.setViewportSize(viewport);
        await page.goto(PAGE);
        const hero = page.locator('section[aria-labelledby="sg-title"]');
        const h1 = hero.locator('h1');
        const button = hero.getByRole('link', { name: 'Plan an evening' });
        const img = hero.locator('[data-hero-dish] img');
        await img.evaluate((el) => el.decode());

        const b = await button.boundingBox();
        if (viewport.width >= 1024) {
            // Headline, text and button all above the fold on laptop screens.
            expect(b.y + b.height, 'button bottom').toBeLessThanOrEqual(viewport.height);
        }

        // Never shown larger than the photo's real size.
        const sizes = await img.evaluate((el) => ({ shown: el.getBoundingClientRect().width, real: Number(el.getAttribute('width')) }));
        expect(sizes.shown).toBeLessThanOrEqual(sizes.real + 0.5);

        // The visible bowl (an ellipse inside the image box, clipped by the
        // hero) must not touch the headline lines or the text and button.
        const overlaps = await page.evaluate(() => {
            const hero = document.querySelector('section[aria-labelledby="sg-title"]');
            const heroBox = hero.getBoundingClientRect();
            const img = hero.querySelector('[data-hero-dish] img').getBoundingClientRect();
            const cx = img.left + img.width / 2, cy = img.top + img.height * 0.55;
            const rx = img.width * 0.5, ry = img.height * 0.5;
            const inBowl = (x, y) => y <= heroBox.bottom && ((x - cx) / rx) ** 2 + ((y - cy) / ry) ** 2 <= 1;
            const rects = [];
            const range = document.createRange();
            range.selectNodeContents(hero.querySelector('h1'));
            rects.push(...range.getClientRects());
            hero.querySelectorAll('h1 + div p, h1 + div a').forEach((el) => rects.push(el.getBoundingClientRect()));
            const hits = [];
            for (const r of rects) {
                for (let i = 0; i <= 10; i++) for (let j = 0; j <= 4; j++) {
                    const x = r.left + (r.width * i) / 10, y = r.top + (r.height * j) / 4;
                    if (inBowl(x, y)) { hits.push([Math.round(x), Math.round(y)]); i = 11; break; }
                }
            }
            return hits;
        });
        expect(overlaps, 'bowl overlaps text').toEqual([]);
    });
}

for (const width of [390, 1440]) {
    test(`strip pause button has its own space at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto(PAGE);
        const viewport = await page.locator('[data-marquee-viewport]').first().boundingBox();
        const controls = page.locator('[data-marquee-controls]').first();
        await expect(controls).toBeVisible();
        const c = await controls.boundingBox();
        expect(c.x, 'controls start after the moving names').toBeGreaterThanOrEqual(viewport.x + viewport.width - 0.5);
        const btn = await controls.locator('button').boundingBox();
        expect(btn.height).toBeGreaterThanOrEqual(44);
        expect(btn.width).toBeGreaterThanOrEqual(44);
    });
}

test('dish row swipes on phones, works with the keyboard', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(PAGE);
    const row = page.locator('[data-filter-list]');
    const info = await row.evaluate((el) => {
        const cards = [...el.children].map((c) => c.getBoundingClientRect());
        return { scrollable: el.scrollWidth > el.clientWidth, first: cards[0], second: cards[1], vw: innerWidth };
    });
    expect(info.scrollable).toBe(true);
    expect(info.first.left).toBeGreaterThanOrEqual(0);
    // Next card partly visible.
    expect(info.second.left).toBeLessThan(info.vw);
    expect(info.second.right).toBeGreaterThan(info.vw);

    await row.focus();
    await expect(row).toBeFocused();
    await page.keyboard.press('ArrowRight');
    await page.waitForTimeout(600);
    expect(await row.evaluate((el) => el.scrollLeft)).toBeGreaterThan(0);
});

test('dish list is a grid from 640px', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto(PAGE);
    const row = page.locator('[data-filter-list]');
    expect(await row.evaluate((el) => getComputedStyle(el).display)).toBe('grid');
    expect(await row.evaluate((el) => el.scrollWidth <= el.clientWidth)).toBe(true);
});
