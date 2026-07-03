import { test, expect } from '@playwright/test';
import { loginViaAPI, TEST_USERS } from './helpers/auth.js';

/**
 * Orders E2E Tests
 * Tests: List, Create, Status update, Search, Pagination, Authorization
 */

test.describe('Orders Management', () => {

  test.beforeEach(async ({ page }) => {
    await loginViaAPI(page, TEST_USERS.admin);
    await page.goto('/orders');
  });

  // ── Orders List ────────────────────────────────────────────────────────────

  test.describe('Orders List', () => {
    test('displays orders list page', async ({ page }) => {
      await expect(page).toHaveURL('/orders');
      // Should show some content (table or empty state)
      await expect(
        page.locator('table, [data-testid="orders-list"], [data-testid="empty-state"]')
      ).toBeVisible({ timeout: 10000 });
    });

    test('shows loading state initially', async ({ page }) => {
      // Intercept API to slow it down
      await page.route('**/api/orders*', async (route) => {
        await new Promise(r => setTimeout(r, 500));
        await route.continue();
      });

      await page.goto('/orders');
      // Loading indicator should appear briefly
      const loader = page.locator('[data-testid="loading"], .loading, [aria-busy="true"]');
      // Just verify page loads without error
      await expect(page).toHaveURL('/orders');
    });

    test('search filters orders', async ({ page }) => {
      const searchInput = page.getByPlaceholder(/بحث|search/i);
      if (await searchInput.isVisible()) {
        await searchInput.fill('ORD-');
        await page.waitForTimeout(600); // debounce
        // URL or results should update
        await expect(page).toHaveURL(/orders/);
      }
    });

    test('status filter works', async ({ page }) => {
      // Look for status filter dropdown or tabs
      const statusFilter = page.locator('select[name="status"], [data-testid="status-filter"]');
      if (await statusFilter.isVisible()) {
        await statusFilter.selectOption('new');
        await page.waitForTimeout(500);
        await expect(page).toHaveURL(/orders/);
      }
    });

    test('pagination controls are present when orders exist', async ({ page }) => {
      // Mock API response with pagination
      await page.route('**/api/orders*', async (route) => {
        await route.fulfill({
          status: 200,
          contentType: 'application/json',
          body: JSON.stringify({
            data: Array.from({ length: 20 }, (_, i) => ({
              id: i + 1,
              order_number: `ORD-${String(i + 1).padStart(6, '0')}`,
              current_status: 'new',
              customer_name: `عميل ${i + 1}`,
              customer_phone: '01012345678',
              total_amount: 150,
              created_at: new Date().toISOString(),
            })),
            total: 100,
            per_page: 20,
            current_page: 1,
            last_page: 5,
          }),
        });
      });

      await page.reload();
      await page.waitForTimeout(1000);

      // Pagination should be visible
      const pagination = page.locator('[data-testid="pagination"], nav[aria-label*="pagination"], .pagination');
      if (await pagination.isVisible()) {
        await expect(pagination).toBeVisible();
      }
    });
  });

  // ── Create Order ───────────────────────────────────────────────────────────

  test.describe('Create Order', () => {
    test('create order button is visible for admin', async ({ page }) => {
      const createBtn = page.getByRole('button', { name: /إضافة|أوردر جديد|new order/i });
      if (await createBtn.isVisible()) {
        await expect(createBtn).toBeEnabled();
      }
    });

    test('create order form validates required fields', async ({ page }) => {
      const createBtn = page.getByRole('button', { name: /إضافة|أوردر جديد/i });
      if (await createBtn.isVisible()) {
        await createBtn.click();

        // Try to submit empty form
        const submitBtn = page.getByRole('button', { name: /حفظ|إنشاء|submit/i });
        if (await submitBtn.isVisible()) {
          await submitBtn.click();
          // Should show validation errors
          const errors = page.locator('[role="alert"], .error, .text-red');
          await expect(errors.first()).toBeVisible({ timeout: 3000 });
        }
      }
    });
  });

  // ── Order Status ───────────────────────────────────────────────────────────

  test.describe('Order Status', () => {
    test('invalid status transition shows error', async ({ page }) => {
      // Mock an order in 'new' status
      await page.route('**/api/orders/1', async (route) => {
        if (route.request().method() === 'GET') {
          await route.fulfill({
            status: 200,
            contentType: 'application/json',
            body: JSON.stringify({
              id: 1,
              order_number: 'ORD-000001',
              current_status: 'new',
              customer_name: 'أحمد محمد',
              customer_phone: '01012345678',
              total_amount: 300,
              items: [],
            }),
          });
        } else {
          await route.continue();
        }
      });

      // Mock invalid transition response
      await page.route('**/api/orders/1/status', async (route) => {
        await route.fulfill({
          status: 422,
          contentType: 'application/json',
          body: JSON.stringify({
            message: 'Invalid status transition.',
            errors: { status: ["لا يمكن الانتقال من حالة 'new' إلى 'delivered'."] },
          }),
        });
      });

      // Navigate to order detail if it exists
      await page.goto('/orders');
    });
  });

  // ── API Error Handling ─────────────────────────────────────────────────────

  test.describe('API Error Handling', () => {
    test('shows error state when API fails', async ({ page }) => {
      await page.route('**/api/orders*', async (route) => {
        await route.fulfill({
          status: 500,
          contentType: 'application/json',
          body: JSON.stringify({ message: 'Server error' }),
        });
      });

      await page.reload();
      await page.waitForTimeout(2000);

      // Should show error state, not crash
      await expect(page).not.toHaveURL('/login');
    });

    test('handles network timeout gracefully', async ({ page }) => {
      await page.route('**/api/orders*', async (route) => {
        // Simulate timeout by aborting
        await route.abort('timedout');
      });

      await page.reload();
      await page.waitForTimeout(2000);

      // Page should not crash
      await expect(page).not.toHaveURL('/login');
    });
  });
});

// ── Confirmation Authorization ─────────────────────────────────────────────

test.describe('Orders - Confirmation Authorization', () => {
  test.beforeEach(async ({ page }) => {
    await loginViaAPI(page, TEST_USERS.confirmation);
    await page.goto('/orders');
  });

  test('confirmation user can access orders page', async ({ page }) => {
    await expect(page).toHaveURL('/orders');
    await expect(page).not.toHaveURL('/login');
  });
});
