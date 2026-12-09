import { test, expect, devices, type Page } from '@playwright/test';

// Story 005 : navigation commune (Comptes, Cartes, Profil) et chrome web absent dans l'app native.
const HOTWIRE_NATIVE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Hotwire Native iOS; Turbo Native iOS';

async function login(page: Page) {
  await page.goto('/login');
  await page.fill('input[name="_username"]', 'admin@example.com');
  await page.fill('input[name="_password"]', 'password');
  await page.click('button[type="submit"]');
  await expect(page.locator('body')).toContainText('Patrimoine total');
}

test('desktop : la sidebar liste trois sections et le Labo mène à SCA', async ({ page }) => {
  await login(page);

  const sidebar = page.locator('[data-test="sidebar"]');
  await expect(sidebar.locator('a[data-test^="nav-"]')).toHaveText(['Comptes', 'Cartes', 'Profil']);

  await sidebar.locator('[data-test="nav-app_bank_profile"]').click();
  await page.locator('[data-test="labo-app_sca"]').click();
  await expect(page).toHaveURL(/\/sca$/);
  await expect(page.locator('h1')).toContainText('Labo SCA');
});

test('navigateur mobile : la barre d\'onglets web liste trois sections', async ({ browser }) => {
  const context = await browser.newContext({ ...devices['iPhone 15'], reducedMotion: 'reduce' });
  const page = await context.newPage();
  await login(page);

  const tabBar = page.locator('[data-test="web-tab-bar"]');
  await expect(tabBar).toBeVisible();
  await expect(tabBar.locator('a[data-test^="nav-"]')).toHaveText(['Comptes', 'Cartes', 'Profil']);
  await context.close();
});

test('app native : aucune barre d\'onglets web', async ({ browser }) => {
  const context = await browser.newContext({ ...devices['iPhone 15'], userAgent: HOTWIRE_NATIVE_UA, reducedMotion: 'reduce' });
  const page = await context.newPage();
  // Dans l'app, la connexion redirige vers une « historical location » (fermeture de modale)
  // que seule l'app sait interpréter : on rejoint l'accueil à la main.
  await page.goto('/login');
  await page.fill('input[name="_username"]', 'admin@example.com');
  await page.fill('input[name="_password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/\/refresh_historical_location$/);
  await page.goto('/');

  await expect(page.locator('body')).toContainText('Patrimoine total');
  await expect(page.locator('[data-test="web-tab-bar"]')).toHaveCount(0);
  await page.goto('/cartes');
  await expect(page).toHaveTitle('Ma carte');
  await context.close();
});
