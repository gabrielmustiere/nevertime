import { test, expect } from '@playwright/test';

test('login flow', async ({ page }) => {
  await page.goto('/login');

  await expect(page.locator('h1')).toContainText('Se connecter');

  await page.fill('input[name="_username"]', 'admin@example.com');
  await page.fill('input[name="_password"]', 'password');
  await page.click('button[type="submit"]');

  await expect(page).not.toHaveURL(/\/login/);
  await expect(page.locator('body')).toContainText('Patrimoine total');
});

// Turbo 8 précharge les liens au survol : celui de déconnexion ne doit pas l'être.
test('survoler le lien de déconnexion ne déconnecte pas', async ({ page }) => {
  await page.goto('/login');
  await page.fill('input[name="_username"]', 'admin@example.com');
  await page.fill('input[name="_password"]', 'password');
  await page.click('button[type="submit"]');
  await expect(page.locator('body')).toContainText('Patrimoine total');

  const logoutRequests: string[] = [];
  page.on('request', (request) => {
    if (new URL(request.url()).pathname === '/logout') {
      logoutRequests.push(request.url());
    }
  });

  await page.locator('[data-test="logout"]:visible').first().hover();
  await page.waitForTimeout(500);

  expect(logoutRequests).toEqual([]);
  await page.goto('/profil');
  await expect(page).not.toHaveURL(/\/login/);
});
