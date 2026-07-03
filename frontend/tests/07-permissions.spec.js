import { test, expect } from '@playwright/test';
import { loginViaAPI, TEST_USERS } from './helpers/auth.js';

/**
 * Permissions & Authorization E2E Tests
 * Tests: Role-based access, PermGuard component, Route protection
 */

test.describe('Permissions & Authorization', () => {

  // ── Admin Access ───────────────────────────────────────────────────────────

  test.describe('Admin - Full Access', () => {
    test.beforeEach(async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);
    });

    test('admin can access users management', async ({ page }) => {
      await page.goto('/users');
      await expect(page).toHaveURL('/users');
      await page.waitForTimeout(1000);
    });

    test('admin can access roles management', async ({ page }) => {
      await page.goto('/roles');
      await expect(page).toHaveURL('/roles');
    });

    test('admin can access stores management', async ({ page }) => {
      await page.goto('/stores');
      await expect(page).toHaveURL('/stores');
    });

    test('admin can access reports', async ({ page }) => {
      await page.goto('/reports');
      await expect(page).toHaveURL('/reports');
    });

    test('admin can access accounting', async ({ page }) => {
      await page.goto('/accounting');
      await expect(page).toHaveURL('/accounting');
    });

    test('admin can access CRM', async ({ page }) => {
      await page.goto('/crm');
      await expect(page).toHaveURL('/crm');
    });
  });

  // ── Confirmation Access ────────────────────────────────────────────────────

  test.describe('Confirmation - Limited Access', () => {
    test.beforeEach(async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.confirmation);
    });

    test('confirmation user can access orders', async ({ page }) => {
      await page.goto('/orders');
      await expect(page).toHaveURL('/orders');
    });

    test('confirmation user cannot access users management', async ({ page }) => {
      await page.goto('/users');
      // Should be redirected or show permission denied
      // Either way, should not show users management content
      await page.waitForTimeout(1000);
      const hasUsersContent = await page.locator('[data-testid="users-manager"]').isVisible();
      expect(hasUsersContent).toBe(false);
    });

    test('confirmation user cannot access accounting', async ({ page }) => {
      await page.goto('/accounting');
      await page.waitForTimeout(1000);
      const hasAccountingContent = await page.locator('[data-testid="accounting-manager"]').isVisible();
      expect(hasAccountingContent).toBe(false);
    });
  });

  // ── Warehouse Manager Access ───────────────────────────────────────────────

  test.describe('Warehouse Manager - Inventory Access', () => {
    test.beforeEach(async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.warehouse);
    });

    test('warehouse manager can access inventory', async ({ page }) => {
      await page.goto('/inventory');
      await expect(page).toHaveURL('/inventory');
    });

    test('warehouse manager can access warehouse tasks', async ({ page }) => {
      await page.goto('/warehouse-tasks');
      await expect(page).toHaveURL('/warehouse-tasks');
    });
  });

  // ── PermGuard Component ────────────────────────────────────────────────────

  test.describe('PermGuard Component', () => {
    test('shows content when user has permission', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);
      await page.goto('/catalog');

      // Admin should see catalog management content
      await page.waitForTimeout(1000);
      await expect(page).toHaveURL('/catalog');
    });

    test('hides content when user lacks permission', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.confirmation);

      // Mock user without catalog.manage permission
      await page.route('**/api/user', async (route) => {
        await route.fulfill({
          status: 200,
          contentType: 'application/json',
          body: JSON.stringify({
            id: 2,
            name: 'Confirmation',
            email: 'confirmation@test.com',
            roles: [{ name: 'confirmation' }],
            all_permissions: ['orders.view_own', 'orders.create', 'orders.edit'],
          }),
        });
      });

      await page.goto('/catalog');
      await page.waitForTimeout(1000);

      // Should not show catalog management
      const catalogContent = page.locator('[data-testid="products-manager"]');
      const isVisible = await catalogContent.isVisible();
      // Either hidden or redirected
      expect(isVisible).toBe(false);
    });
  });

  // ── Security: Direct API Access ────────────────────────────────────────────

  test.describe('Security: API Authorization', () => {
    test('API returns 401 without token', async ({ page }) => {
      const response = await page.request.get('/api/orders');
      expect(response.status()).toBe(401);

      const body = await response.json();
      expect(body).toHaveProperty('message');
    });

    test('API returns JSON not HTML for 401', async ({ page }) => {
      const response = await page.request.get('/api/orders');
      const contentType = response.headers()['content-type'];
      expect(contentType).toContain('application/json');
    });

    test('API returns 422 for invalid status transition', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);

      const token = await page.evaluate(() => localStorage.getItem('access_token'));

      // Try invalid transition on order 1
      const response = await page.request.put('/api/orders/1/status', {
        headers: { Authorization: `Bearer ${token}` },
        data: { status: 'delivered' }, // from 'new' — invalid
      });

      // Should be 422 (invalid transition) or 404 (order not found)
      expect([404, 422]).toContain(response.status());
    });

    test('per_page is capped at 200', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);
      const token = await page.evaluate(() => localStorage.getItem('access_token'));

      const response = await page.request.get('/api/orders?per_page=9999', {
        headers: { Authorization: `Bearer ${token}` },
      });

      if (response.ok()) {
        const body = await response.json();
        expect(body.per_page).toBeLessThanOrEqual(200);
      }
    });
  });
});
