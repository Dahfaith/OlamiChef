// The open mobile menu must fill the screen below the header, show every link
// plus "Plan an evening", scroll when needed, hide the WhatsApp button and
// close with Escape. Runs on the styleguide and the homepage in both states.
import { test, expect } from '@playwright/test';

const PAGES = process.env.MENU_PAGE ? [process.env.MENU_PAGE] : ['/styleguide', '/', '/?as=live'];
const VIEWPORTS = [
    { width: 360, height: 640 },
    { width: 390, height: 844 },
];

for (const PAGE of PAGES) for (const viewport of VIEWPORTS) {
    test.describe(`mobile menu on ${PAGE} at ${viewport.width}x${viewport.height}`, () => {
        test.use({ viewport });

        test('every link is visible and tappable', async ({ page }) => {
            await page.goto(PAGE);
            const toggle = page.locator('[data-menu-toggle]');
            const drawer = page.locator('#site-menu');

            await expect(toggle).toBeVisible();
            await expect(toggle).toHaveAttribute('aria-expanded', 'false');
            await toggle.click();
            await expect(toggle).toHaveAttribute('aria-expanded', 'true');
            await expect(drawer).toBeVisible();
            await page.waitForTimeout(400); // let the slide-in transition finish

            // Drawer runs from the bottom of the header to the bottom of the screen.
            const header = await page.locator('body > header').first().boundingBox();
            const box = await drawer.boundingBox();
            expect(Math.abs(box.y - (header.y + header.height))).toBeLessThanOrEqual(2);
            expect(Math.abs(box.y + box.height - viewport.height)).toBeLessThanOrEqual(1);
            expect(box.width).toBeGreaterThanOrEqual(viewport.width - 1);

            const items = drawer.locator('a');
            const count = await items.count();
            expect(count).toBeGreaterThanOrEqual(2);
            await expect(drawer.getByRole('link', { name: 'Plan an evening' })).toHaveCount(1);

            for (let i = 0; i < count; i++) {
                const link = items.nth(i);
                const name = (await link.innerText()).trim();
                await link.scrollIntoViewIfNeeded();
                await expect(link, name).toBeVisible();

                const r = await link.boundingBox();
                expect(r.height, `${name} tap height`).toBeGreaterThanOrEqual(44);
                expect(r.width, `${name} tap width`).toBeGreaterThanOrEqual(44);
                expect(r.x, `${name} left edge`).toBeGreaterThanOrEqual(0);
                expect(r.x + r.width, `${name} right edge`).toBeLessThanOrEqual(viewport.width);

                // Nothing covers the link: the element at its centre is the link.
                const onTop = await link.evaluate((el) => {
                    const b = el.getBoundingClientRect();
                    const hit = document.elementFromPoint(b.left + b.width / 2, b.top + b.height / 2);
                    return hit === el || el.contains(hit);
                });
                expect(onTop, `${name} is not covered`).toBe(true);
            }

            // WhatsApp button is hidden while the menu is open; page is not scrollable sideways.
            await expect(page.locator('body > [data-whatsapp]')).toBeHidden();
            const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            expect(overflow).toBeLessThanOrEqual(0);

            await page.keyboard.press('Escape');
            await expect(toggle).toHaveAttribute('aria-expanded', 'false');
            await expect(drawer).toBeHidden();
            await expect(toggle).toBeFocused();
            await expect(page.locator('body > [data-whatsapp]')).toBeVisible();
        });
    });
}
