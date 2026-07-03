import { test, expect } from '@playwright/test';
import { loginViaAPI, loginViaUI, logout, TEST_USERS } from './helpers/auth.js';

/**
 * Authentication E2E Tests
 * Tests: Login, Logout, Session restore, Protected routes, Error handling
 */

test.describe('Authentication', () => {

  // ── Login Page ─────────────────────────────────────────────────────────────

  test.describe('Login Page', () => {
    test.beforeEach(async ({ page }) => {
      await page.goto('/login');
    });

    test('shows login form with email and password fields', async ({ page }) => {
      await expect(page.getByPlaceholder('USERNAME')).toBeVisible();
      await expect(page.getByPlaceholder('PASSWORD')).toBeVisible();
      await expect(page.getByRole('button', { name: 'LOGIN' })).toBeVisible();
    });

    test('submit button is disabled when fields are empty', async ({ page }) => {
      const btn = page.getByRole('button', { name: 'LOGIN' });
      await expect(btn).toBeDisabled();
    });

    test('submit button enables when both fields are filled', async ({ page }) => {
      await page.getByPlaceholder('USERNAME').fill('test@test.com');
      await page.getByPlaceholder('PASSWORD').fill('password');
      await expect(page.getByRole('button', { name: 'LOGIN' })).toBeEnabled();
    });

    test('can toggle password visibility', async ({ page }) => {
      const passwordInput = page.getByPlaceholder('PASSWORD');
      await passwordInput.fill('mypassword');

      // Initially hidden
      await expect(passwordInput).toHaveAttribute('type', 'password');

      // Click eye button to show
      await page.getByRole('button', { name: /إظهار|إخفاء/ }).click();
      await expect(passwordInput).toHaveAttribute('type', 'text');

      // Click again to hide
      await page.getByRole('button', { name: /إظهار|إخفاء/ }).click();
      await expect(passwordInput).toHaveAttribute('type', 'password');
    });

    test('shows error on invalid credentials', async ({ page }) => {
      await page.getByPlaceholder('USERNAME').fill('wrong@email.com');
      await page.getByPlaceholder('PASSWORD').fill('wrongpassword');
      await page.getByRole('button', { name: 'LOGIN' }).click();

      await expect(page.getByRole('alert')).toBeVisible({ timeout: 5000 });
    });

    test('redirects to dashboard on successful login', async ({ page }) => {
      await loginViaUI(page, TEST_USERS.admin);
      await expect(page).toHaveURL('/');
    });

    test('page has correct RTL direction', async ({ page }) => {
      const root = page.locator('[dir="rtl"]');
      await expect(root).toBeVisible();
    });
  });

  // ── Session Management ─────────────────────────────────────────────────────

  test.describe('Session Management', () => {
    test('restores session from localStorage token', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);
      await expect(page).toHaveURL('/');
      // Should not redirect to login
      await expect(page).not.toHaveURL('/login');
    });

    test('redirects to login when no token', async ({ page }) => {
      await page.goto('/');
      await expect(page).toHaveURL('/login');
    });

    test('redirects to login when token is invalid', async ({ page }) => {
      await page.goto('/');
      await page.evaluate(() => localStorage.setItem('access_token', 'invalid-token'));
      await page.reload();
      await expect(page).toHaveURL('/login');
    });

    test('logout clears token and redirects to login', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);
      await logout(page);
      await expect(page).toHaveURL('/login');

      // Token should be gone
      const token = await page.evaluate(() => localStorage.getItem('access_token'));
      expect(token).toBeNull();
    });
  });

  // ── Protected Routes ───────────────────────────────────────────────────────

  test.describe('Protected Routes', () => {
    test('unauthenticated user cannot access /orders', async ({ page }) => {
      await page.goto('/orders');
      await expect(page).toHaveURL('/login');
    });

    test('unauthenticated user cannot access /inventory', async ({ page }) => {
      await page.goto('/inventory');
      await expect(page).toHaveURL('/login');
    });

    test('authenticated user can access dashboard', async ({ page }) => {
      await loginViaAPI(page, TEST_USERS.admin);
      await page.goto('/');
      await expect(page).not.toHaveURL('/login');
    });
  });
});
