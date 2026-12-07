import { test, expect, type Page } from '@playwright/test';

// POC story 003 : composant React (Symfony UX React) qui appelle l'API du projet.
async function login(page: Page) {
  await page.goto('/login');
  await page.fill('input[name="_username"]', 'admin@example.com');
  await page.fill('input[name="_password"]', 'password');
  await page.click('button[type="submit"]');
  await expect(page.locator('body')).toContainText('Patrimoine total');
}

test('le composant React affiche les opérations venant de l\'API', async ({ page }) => {
  const errors: string[] = [];
  page.on('pageerror', (error) => errors.push(error.message));
  page.on('console', (message) => message.type() === 'error' && errors.push(message.text()));

  await login(page);
  const apiCall = page.waitForResponse((response) => response.url().endsWith('/api/comptes/courant/transactions'));
  await page.goto('/react');

  const response = await apiCall;
  expect(response.status()).toBe(200);
  // Sans cet en-tête, un appel hors session deviendrait la cible de redirection après login.
  expect(response.request().headers()['x-requested-with']).toBe('XMLHttpRequest');
  await expect(page.locator('[data-test="react-transaction"]').first()).toBeVisible();
  // Date formatée par date-fns en français.
  await expect(page.locator('[data-test="react-transactions"]')).toContainText(/(lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche) \d+ \S+ \d{4}/);
  expect(errors).toEqual([]);
});

test('« Recharger » rappelle l\'API', async ({ page }) => {
  await login(page);
  await page.goto('/react');
  await expect(page.locator('[data-test="react-transaction"]').first()).toBeVisible();

  const reload = page.waitForResponse((response) => response.url().endsWith('/api/comptes/courant/transactions'));
  await page.click('[data-test="react-reload"]');

  expect((await reload).status()).toBe(200);
  await expect(page.locator('[data-test="react-transaction"]').first()).toBeVisible();
});

test('aller-retour Turbo : un seul composant monté, sans erreur', async ({ page }) => {
  const errors: string[] = [];
  page.on('pageerror', (error) => errors.push(error.message));

  await login(page);
  await page.goto('/react');
  await expect(page.locator('[data-test="react-transaction"]').first()).toBeVisible();

  await page.locator('[data-test="nav-app_bank_home"]:visible').click();
  await expect(page.locator('body')).toContainText('Patrimoine total');
  await page.goBack();

  await expect(page).toHaveURL(/\/react$/);
  await expect(page.locator('[data-test="react-transaction"]').first()).toBeVisible();
  await expect(page.locator('[data-test="react-account-transactions"]')).toHaveCount(1);
  await expect(page.locator('[data-test="react-transactions"]')).toHaveCount(1);
  expect(errors).toEqual([]);
});
