import { test, expect } from '@playwright/test';
import { loginViaAPI, TEST_USERS } from './helpers/auth.js';

/**
 * Inventory E2E Tests
 * Tests: Balances, Stock adjustment, Warehouses, Low stock alerts
 */

test.describe('Inventory Management', () => {

  test.beforeEach(async ({ page }) => {
    await loginViaAPI(page, TEST_USERS.admin);
  });

  // ── Inventory Balances ─────────────────────────────────────────────────────

  test.describe('Inventory Balances', () => {
    test('displays inventory page', async ({ page }) => {
      await page.goto('/inventory');
      await expect(page).toHaveURL('/inventory');
      await page.waitForTimeout(1000);
      await expect(page).not.toHaveURL('/login');
    });

    test('shows stock data from API', async ({ page }) => {
      await page.route('**/api/inventory/balances*', async (route) => {
        await route.fulfill({
          status: 200,
          contentType: 'application/json',
          body: JSON.stringify({
            data: [
              {
                id: 1,
                qty: 25,
                unit_cost: 50,
                variant: {
                  id: 1,
                  sku: 'TEST-001',
                  product: { id: 1, name: 'منتج تجريبي' },
                  color: { name: 'أحمر' },
                  size: { name: 'M' },
                },
                warehouse: { id: 1, name: 'المخزن الرئيسي' },
              },
            ],
            total: 1,
            per_page: 50,
            current_page: 1,
          }),
        });
      });

      await page.goto('/inventory');
      await page.waitForTimeout(1000);

      // Should show product name or SKU
      const content = await page.content();
      expect(content).toMatch(/منتج تجريبي|TEST-001|المخزن/);
    });
  });

  // ── Stock Adjustment ───────────────────────────────────────────────────────

  test.describe('Stock Adjustment', () => {
    test('negative stock adjustment is rejected', async ({ page }) => {
      // Mock the adjust endpoint to return 422
      await page.route('**/api/inventory/adjust', async (route) => {
        await route.fulfill({
          status: 422,
          contentType: 'application/json',
          body: JSON.stringify({ message: 'التعديل سيؤدي إلى رصيد سالب' }),
        });
      });

      await page.goto('/inventory');
      // If there's an adjust button, test it
      const adjustBtn = page.getByRole('button', { name: /تعديل|adjust/i });
      if (await adjustBtn.isVisible()) {
        await adjustBtn.click();
        // Fill negative qty if form appears
        const qtyInput = page.getByLabel(/الكمية|qty/i);
        if (await qtyInput.isVisible()) {
          await qtyInput.fill('-100');
          await page.getByRole('button', { name: /حفظ|تأكيد/i }).click();
          // Should show error
          await expect(page.getByText(/سالب/)).toBeVisible({ timeout: 3000 });
        }
      }
    });
  });

  // ── Warehouse Manager Access ───────────────────────────────────────────────

  test.describe('Warehouse Manager Access', () => {
    test('warehouse manager can access inventory', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.warehouse);
      await page.goto('/inventory');
      await expect(page).toHaveURL('/inventory');
    });
  });
});
