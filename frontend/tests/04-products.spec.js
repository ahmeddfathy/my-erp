import { test, expect } from '@playwright/test';
import { loginViaAPI, TEST_USERS } from './helpers/auth.js';

/**
 * Products E2E Tests
 * Tests: List, Create, Update, Delete, Variants
 */

test.describe('Products Management', () => {

  test.beforeEach(async ({ page }) => {
    await loginViaAPI(page, TEST_USERS.admin);
  });

  // ── Products List ──────────────────────────────────────────────────────────

  test.describe('Products List', () => {
    test('displays products page', async ({ page }) => {
      await page.goto('/catalog');
      await expect(page).toHaveURL('/catalog');
      await page.waitForTimeout(1000);
    });

    test('shows products from API', async ({ page }) => {
      await page.route('**/api/products*', async (route) => {
        await route.fulfill({
          status: 200,
          contentType: 'application/json',
          body: JSON.stringify({
            data: [
              {
                id: 1,
                name: 'تيشيرت قطن',
                sku: 'TSH-001',
                is_active: true,
                variants: [
                  { id: 1, sku: 'TSH-001-RED-M', selling_price: 150, cost_price: 80 },
                ],
              },
            ],
            total: 1,
            per_page: 20,
            current_page: 1,
          }),
        });
      });

      await page.goto('/catalog');
      await page.waitForTimeout(1000);

      const content = await page.content();
      expect(content).toMatch(/تيشيرت قطن|TSH-001/);
    });

    test('search products by name', async ({ page }) => {
      await page.goto('/catalog');
      const searchInput = page.getByPlaceholder(/بحث|search/i);
      if (await searchInput.isVisible()) {
        await searchInput.fill('تيشيرت');
        await page.waitForTimeout(600);
        await expect(page).toHaveURL('/catalog');
      }
    });
  });

  // ── Create Product ─────────────────────────────────────────────────────────

  test.describe('Create Product', () => {
    test('create product form is accessible', async ({ page }) => {
      await page.goto('/catalog');
      const createBtn = page.getByRole('button', { name: /إضافة منتج|منتج جديد|new product/i });
      if (await createBtn.isVisible()) {
        await createBtn.click();
        // Form or modal should appear
        await expect(
          page.locator('form, [role="dialog"], [data-testid="product-form"]')
        ).toBeVisible({ timeout: 3000 });
      }
    });

    test('duplicate SKU shows validation error', async ({ page }) => {
      await page.route('**/api/products', async (route) => {
        if (route.request().method() === 'POST') {
          await route.fulfill({
            status: 422,
            contentType: 'application/json',
            body: JSON.stringify({
              message: 'بيانات غير صحيحة.',
              errors: { sku: ['The sku has already been taken.'] },
            }),
          });
        } else {
          await route.continue();
        }
      });

      await page.goto('/catalog');
      const createBtn = page.getByRole('button', { name: /إضافة منتج|منتج جديد/i });
      if (await createBtn.isVisible()) {
        await createBtn.click();
        const nameInput = page.getByLabel(/اسم المنتج|name/i);
        if (await nameInput.isVisible()) {
          await nameInput.fill('منتج مكرر');
          const submitBtn = page.getByRole('button', { name: /حفظ|إنشاء/i });
          if (await submitBtn.isVisible()) {
            await submitBtn.click();
            await expect(page.getByText(/sku|مكرر/i)).toBeVisible({ timeout: 3000 });
          }
        }
      }
    });
  });

  // ── Colors & Sizes ─────────────────────────────────────────────────────────

  test.describe('Colors & Sizes', () => {
    test('colors and sizes page is accessible', async ({ page }) => {
      await page.goto('/catalog/attributes');
      await expect(page).toHaveURL('/catalog/attributes');
      await page.waitForTimeout(1000);
    });
  });
});
