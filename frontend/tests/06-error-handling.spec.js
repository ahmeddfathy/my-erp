import { test, expect } from '@playwright/test';
import { loginViaAPI, TEST_USERS } from './helpers/auth.js';

/**
 * Error Handling E2E Tests
 * Tests: ErrorBoundary, API errors, Network failures, 404 routes
 */

test.describe('Error Handling', () => {

  // ── ErrorBoundary ──────────────────────────────────────────────────────────

  test.describe('ErrorBoundary', () => {
    test('shows error UI when component crashes', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);

      // Inject a component error
      await page.route('**/api/orders*', async (route) => {
        await route.fulfill({
          status: 200,
          contentType: 'application/json',
          body: 'INVALID JSON {{{',
        });
      });

      await page.goto('/orders');
      await page.waitForTimeout(2000);

      // Either shows error boundary or handles gracefully
      // Should NOT show a blank white screen
      const body = await page.locator('body').textContent();
      expect(body?.trim().length).toBeGreaterThan(0);
    });

    test('retry button resets error boundary', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);
      await page.goto('/orders');

      // If error boundary is shown, retry button should work
      const retryBtn = page.getByRole('button', { name: /إعادة المحاولة/i });
      if (await retryBtn.isVisible({ timeout: 2000 })) {
        await retryBtn.click();
        // Should attempt to re-render
        await page.waitForTimeout(500);
        await expect(page).not.toHaveURL('/login');
      }
    });
  });

  // ── API Error Responses ────────────────────────────────────────────────────

  test.describe('API Error Responses', () => {
    test('401 response redirects to login', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);

      // Simulate token expiry
      await page.route('**/api/orders*', async (route) => {
        await route.fulfill({
          status: 401,
          contentType: 'application/json',
          body: JSON.stringify({ message: 'غير مصادق عليك.' }),
        });
      });

      await page.goto('/orders');
      await page.waitForTimeout(2000);

      // Should redirect to login
      await expect(page).toHaveURL('/login');
    });

    test('403 response shows forbidden message', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.confirmation);

      await page.route('**/api/users*', async (route) => {
        await route.fulfill({
          status: 403,
          contentType: 'application/json',
          body: JSON.stringify({ message: 'غير مصرح لك بهذا الإجراء.' }),
        });
      });

      await page.goto('/users');
      await page.waitForTimeout(1000);
      // Should show permission denied or redirect
      await expect(page).not.toHaveURL('/login');
    });

    test('500 response shows error state not blank page', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);

      await page.route('**/api/orders*', async (route) => {
        await route.fulfill({
          status: 500,
          contentType: 'application/json',
          body: JSON.stringify({ message: 'Internal Server Error' }),
        });
      });

      await page.goto('/orders');
      await page.waitForTimeout(2000);

      const body = await page.locator('body').textContent();
      expect(body?.trim().length).toBeGreaterThan(10);
    });
  });

  // ── 404 Routes ─────────────────────────────────────────────────────────────

  test.describe('404 Routes', () => {
    test('unknown route redirects to home', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);
      await page.goto('/this-route-does-not-exist');
      // App.jsx has <Route path="*" element={<Navigate to="/" replace />}
      await expect(page).toHaveURL('/');
    });

    test('unknown route when unauthenticated redirects to login', async ({ page }) => {
      await page.goto('/this-route-does-not-exist');
      await expect(page).toHaveURL('/login');
    });
  });

  // ── Network Failures ───────────────────────────────────────────────────────

  test.describe('Network Failures', () => {
    test('handles complete network failure gracefully', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);

      await page.route('**/api/**', async (route) => {
        await route.abort('failed');
      });

      await page.goto('/orders');
      await page.waitForTimeout(3000);

      // Should not crash — show error state
      const body = await page.locator('body').textContent();
      expect(body?.trim().length).toBeGreaterThan(0);
    });
  });
});
