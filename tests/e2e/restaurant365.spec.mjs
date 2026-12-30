import { test, expect } from '@playwright/test';

const ADMIN_EMAIL = 'admin@restaurant365.lk';
const ADMIN_PASS = 'Password@123';

async function loginAs(page, email, password = ADMIN_PASS) {
    await page.goto('/login');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', password);
    await page.click('button[type="submit"]');
    await page.waitForLoadState('networkidle');
}

function attachErrorListeners(page) {
    const consoleErrors = [];
    const failedResponses = [];
    page.on('console', (msg) => {
        if (msg.type() === 'error') {
            consoleErrors.push(msg.text());
        }
    });
    page.on('response', (res) => {
        if (res.status() >= 400 && !res.url().includes('favicon.ico')) {
            failedResponses.push(`${res.status()} ${res.url()}`);
        }
    });
    return { consoleErrors, failedResponses };
}

test.describe('Restaurant365 End-to-End Verification', () => {
    test('01. Authentication: login & logout', async ({ page }) => {
        test.setTimeout(150_000);
        const { consoleErrors, failedResponses } = attachErrorListeners(page);
        await loginAs(page, ADMIN_EMAIL);
        await expect(page).toHaveURL(/\/dashboard/);
        await expect(page.locator('h1')).toContainText('Dashboard');
        expect(consoleErrors).toEqual([]);
        expect(failedResponses).toEqual([]);

        // Logout via user dropdown
        await page.locator('header > div:last-child > div:last-child > button').click();
        await page.getByRole('button', { name: 'Sign Out' }).click();
        await expect(page).toHaveURL(/\/login/);
    });

    test('02. RBAC & branch data isolation', async ({ page }) => {
        // Chef can access KDS, blocked from Settings & POS
        await loginAs(page, 'chef@restaurant365.lk');
        await expect(page).toHaveURL(/\/kds/);
        const settingsStatus = await page.evaluate(() => fetch('/settings').then(r => r.status));
        expect(settingsStatus).toBe(403);
        const posStatus = await page.evaluate(() => fetch('/pos').then(r => r.status));
        expect(posStatus).toBe(403);

        // Logout
        await page.locator('header > div:last-child > div:last-child > button').click();
        await page.getByRole('button', { name: 'Sign Out' }).click();
        await expect(page).toHaveURL(/\/login/);

        // Colombo manager cannot switch to Kandy branch (HTTP 403)
        await loginAs(page, 'manager@restaurant365.lk');
        const switchStatus = await page.evaluate(async () => {
            const token = document.querySelector('meta[name="csrf-token"]').content;
            const fd = new FormData();
            fd.append('_token', token);
            fd.append('branch_id', '2');
            return fetch('/branch/switch', { method: 'POST', body: fd }).then(r => r.status);
        });
        expect(switchStatus).toBe(403);
    });

    test('03. UI fixes & all 7 responsive viewports (360..1920)', async ({ page }) => {
        test.setTimeout(150_000);
        const { consoleErrors, failedResponses } = attachErrorListeners(page);
        await loginAs(page, ADMIN_EMAIL);

        // Check KPI cards on dashboard at 1280px: no ellipsis overflow
        const viewports = [
            [360, 780],
            [390, 844],
            [768, 1024],
            [1024, 768],
            [1280, 800],
            [1440, 900],
            [1920, 1080],
        ];

        for (const [w, h] of viewports) {
            await page.setViewportSize({ width: w, height: h });
            await page.goto('/dashboard', { waitUntil: 'networkidle' });
            const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            expect(overflow, `Dashboard horizontal overflow at ${w}px`).toBeLessThanOrEqual(2);

            if (w === 360 || w === 1280 || w === 1440 || w === 1920) {
                await page.screenshot({ path: `docs/screenshots/pw-dashboard-${w}.png`, fullPage: false });
            }
        }

        // Verify KPI cards do not use CSS truncate/ellipsis anymore at 1280px
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/dashboard', { waitUntil: 'networkidle' });
        const kpiClipped = await page.evaluate(() => {
            const values = Array.from(document.querySelectorAll('.r365-card p.tabular-nums'));
            return values.filter(el => el.scrollWidth > el.clientWidth + 2).map(el => el.textContent.trim());
        });
        expect(kpiClipped).toEqual([]);

        // Verify search icon padding on /pos and /digital-menu (!pl-10 -> >= 36px padding-left)
        await page.goto('/pos', { waitUntil: 'networkidle' });
        const posPad = await page.evaluate(() => parseFloat(getComputedStyle(document.querySelector('input[placeholder*="Search menu items"]')).paddingLeft));
        expect(posPad).toBeGreaterThanOrEqual(36);
        await page.screenshot({ path: 'docs/screenshots/pw-pos-1280.png', fullPage: false });

        await page.goto('/digital-menu', { waitUntil: 'networkidle' });
        const menuPad = await page.evaluate(() => parseFloat(getComputedStyle(document.querySelector('input[placeholder*="Search dishes"]')).paddingLeft));
        expect(menuPad).toBeGreaterThanOrEqual(36);
        const brokenImages = await page.evaluate(() => {
            return Array.from(document.querySelectorAll('img')).filter(img => !img.complete || img.naturalWidth === 0).map(img => img.src);
        });
        expect(brokenImages).toEqual([]);
        await page.screenshot({ path: 'docs/screenshots/pw-digital-menu-1280.png', fullPage: false });

        // Verify login hero renders on desktop (>=1024px)
        await page.goto('/kds', { waitUntil: 'networkidle' });
        await page.waitForSelector('text=Live Auto-Refresh');
        await page.screenshot({ path: 'docs/screenshots/pw-kds-1280.png', fullPage: false });

        // Check major pages have zero horizontal overflow at 360px & 1440px
        for (const route of ['/menu', '/tables', '/purchases', '/inventory', '/reports', '/reservations', '/settings']) {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.goto(route, { waitUntil: 'networkidle' });
            const ov1440 = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            expect(ov1440, `${route} overflow at 1440px`).toBeLessThanOrEqual(2);

            await page.setViewportSize({ width: 360, height: 780 });
            await page.goto(route, { waitUntil: 'networkidle' });
            const ov360 = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            expect(ov360, `${route} overflow at 360px`).toBeLessThanOrEqual(2);
        }

        expect(consoleErrors).toEqual([]);
        expect(failedResponses).toEqual([]);
    });

    test('04. Menu Edit, Branch Pricing & Combo Builder modals', async ({ page }) => {
        test.setTimeout(150_000);
        const { consoleErrors, failedResponses } = attachErrorListeners(page);
        await loginAs(page, ADMIN_EMAIL);
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/menu', { waitUntil: 'networkidle' });

        // Open Edit modal on first item
        await page.getByRole('button', { name: 'Edit' }).first().click();
        await expect(page.getByText('Edit Menu Item')).toBeVisible();
        await expect(page.getByText('Active Branch Override')).toBeVisible();
        await page.screenshot({ path: 'docs/screenshots/pw-menu-edit-modal.png' });
        await page.getByRole('button', { name: 'Cancel' }).click();

        // Open Branch Pricing modal
        await page.getByRole('button', { name: 'Branches' }).first().click();
        await expect(page.getByText('Branch Pricing & Availability')).toBeVisible();
        await page.screenshot({ path: 'docs/screenshots/pw-menu-branches-modal.png' });
        await page.getByRole('button', { name: 'Cancel' }).click();

        // Open Combo Meal Builder modal
        await page.getByRole('button', { name: 'Combo' }).first().click();
        await expect(page.getByText('Combo Meal Builder')).toBeVisible();
        await expect(page.getByText('Customer Savings:')).toBeVisible();
        await page.screenshot({ path: 'docs/screenshots/pw-menu-combo-modal.png' });

        expect(consoleErrors).toEqual([]);
        expect(failedResponses).toEqual([]);
    });

    test('05. POS -> KDS -> Order Detail (Split Bill UI) -> Receipt Preview', async ({ page }) => {
        test.setTimeout(150_000);
        const { consoleErrors, failedResponses } = attachErrorListeners(page);
        await loginAs(page, ADMIN_EMAIL);
        await page.setViewportSize({ width: 1280, height: 800 });

        // Create takeaway order with 2x Chicken Fried Rice (so split bill is testable!)
        await page.goto('/pos', { waitUntil: 'networkidle' });
        await page.getByRole('button', { name: 'Takeaway' }).click();

        const riceBtn = page.locator('button', { hasText: 'Chicken Fried Rice' }).first();
        await riceBtn.click();
        await page.getByRole('button', { name: 'Add to Order' }).click();
        await riceBtn.click();
        await page.getByRole('button', { name: 'Add to Order' }).click();

        await page.getByRole('button', { name: 'Send to Kitchen' }).click();
        await expect(page.getByText('Order Confirmed!')).toBeVisible();

        // Open Order Details
        await page.getByRole('link', { name: 'View Order Details' }).click();
        await page.waitForLoadState('networkidle');
        await expect(page.getByText('Split Bill to New Order')).toBeVisible();
        await page.screenshot({ path: 'docs/screenshots/pw-order-split-bill.png', fullPage: true });

        // Split 1 qty -> redirects to new child order
        const splitInput = page.locator('input[name^="quantities["]').first();
        await splitInput.fill('1');
        await page.getByRole('button', { name: 'Split Selected Items' }).click();
        await page.waitForLoadState('networkidle');
        await expect(page.getByText('Split into new order')).toBeVisible();

        // Verify thermal 80mm receipt preview loads cleanly
        const receiptHref = await page.getByRole('link', { name: '80mm Receipt' }).getAttribute('href');
        await page.goto(receiptHref, { waitUntil: 'networkidle' });
        await expect(page.getByText('GRAND TOTAL')).toBeVisible();
        await page.screenshot({ path: 'docs/screenshots/pw-receipt-80mm.png' });

        // Verify KDS feed works & displays live indicator
        await page.goto('/kds', { waitUntil: 'networkidle' });
        await expect(page.getByText('Live Auto-Refresh (5s)')).toBeVisible();

        // Verify Purchase Returns UI visible on /purchases
        await page.goto('/purchases', { waitUntil: 'networkidle' });
        await expect(page.getByText('Record Purchase Return')).toBeVisible();
        await expect(page.getByText('Purchase Returns Ledger')).toBeVisible();
        await page.screenshot({ path: 'docs/screenshots/pw-purchases-returns.png', fullPage: true });

        // Verify Reports render
        await page.goto('/reports?type=pnl', { waitUntil: 'networkidle' });
        await expect(page.getByRole('heading', { name: /Profit & Loss Statement/ })).toBeVisible();
        await page.screenshot({ path: 'docs/screenshots/pw-reports-pnl.png' });

        expect(consoleErrors).toEqual([]);
        expect(failedResponses).toEqual([]);
    });

    test('06. Desktop Login Hero visual check at 1280px', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto('/login', { waitUntil: 'networkidle' });
        const heroVisible = await page.locator('img[src="/images/hero-restaurant.jpg"]').isVisible();
        expect(heroVisible).toBe(true);
        await page.screenshot({ path: 'docs/screenshots/pw-login-1280.png' });
    });
});
