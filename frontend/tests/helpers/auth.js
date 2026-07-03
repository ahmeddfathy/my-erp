/**
 * Shared authentication helpers for Playwright E2E tests.
 * Handles login, token storage, and session management.
 */

export const TEST_USERS = {
  admin: {
    email: 'admin@majeek.com',
    password: 'password',
    role: 'admin',
  },
  confirmation: {
    email: 'confirmation@majeek.com',
    password: 'password',
    role: 'confirmation',
  },
  warehouse: {
    email: 'warehouse@majeek.com',
    password: 'password',
    role: 'warehouse_manager',
  },
};

/**
 * Login via API and store token in localStorage.
 * Faster than UI login — use for test setup.
 */
export async function loginViaAPI(page, user = TEST_USERS.admin) {
  const response = await page.request.post('/api/login', {
    data: { email: user.email, password: user.password },
  });

  if (!response.ok()) {
    throw new Error(`Login failed for ${user.email}: ${response.status()}`);
  }

  const { token } = await response.json();

  await page.goto('/');
  await page.evaluate((t) => localStorage.setItem('access_token', t), token);
  await page.reload();

  return token;
}

/**
 * Login via UI form — use when testing the login flow itself.
 */
export async function loginViaUI(page, user = TEST_USERS.admin) {
  await page.goto('/login');
  await page.getByPlaceholder('USERNAME').fill(user.email);
  await page.getByPlaceholder('PASSWORD').fill(user.password);
  await page.getByRole('button', { name: 'LOGIN' }).click();
  await page.waitForURL('/');
}

/**
 * Logout and clear session.
 */
export async function logout(page) {
  await page.evaluate(() => localStorage.removeItem('access_token'));
  await page.goto('/login');
}
