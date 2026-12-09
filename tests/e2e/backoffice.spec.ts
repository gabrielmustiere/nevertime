import { test, expect, type Page } from '@playwright/test';

// POC story 004 : backoffice sur son propre domaine, firewall et type d'utilisateur.
const ADMIN_URL = process.env.PLAYWRIGHT_ADMIN_URL ?? 'https://admin.nevertime.wip';

async function login(page: Page) {
  await page.goto(`${ADMIN_URL}/login`);
  await page.fill('[data-test="admin-login-email"]', 'backoffice@example.com');
  await page.fill('[data-test="admin-login-password"]', 'password');
  await page.click('[data-test="admin-login-submit"]');
  await expect(page.locator('[data-test="admin-page-title"]')).toHaveText('Tableau de bord');
}

// Thème émeraude (--color-emerald-600), y compris juste après la soumission Turbo du login.
const EMERALD_600 = 'oklch(0.596 0.145 163.225)';

test('un admin bloque une carte depuis la fiche d\'un client', async ({ page }) => {
  await login(page);
  await expect(page.locator('[data-test="admin-logo"]')).toHaveCSS('background-color', EMERALD_600);
  await expect(page.locator('[data-test="admin-kpi"]')).toHaveCount(4);

  await page.click('[data-test="admin-nav-clients"]');
  await page.fill('[data-test="admin-customers-query"]', 'moreau');
  await page.press('[data-test="admin-customers-query"]', 'Enter');
  await expect(page.locator('[data-test="admin-customer-row"]')).toHaveCount(1);

  await page.click('[data-test="admin-customer-link-NS-2049-7731"]');
  await expect(page.locator('[data-test="admin-customer-name"]')).toHaveText('Camille Moreau');

  await page.click('[data-test="admin-card-toggle-c-1001"]');
  await expect(page.locator('[role="alert"]')).toContainText('Carte •••• •••• •••• 4821 de Camille Moreau bloquée.');
});

test('un admin valide un dossier d\'ouverture', async ({ page }) => {
  await login(page);

  await page.click('[data-test="admin-nav-applications"]');
  await page.click('[data-test="admin-application-approve-OUV-2026-0418"]');

  await expect(page.locator('[role="alert"]')).toContainText('Dossier OUV-2026-0418 de Manon Lambert validé.');
});

test('l\'app mobile (Hotwire Native) n\'accède pas au backoffice', async ({ browser }) => {
  const context = await browser.newContext({
    ignoreHTTPSErrors: true,
    userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Hotwire Native iOS; Turbo Native iOS',
  });
  const page = await context.newPage();

  const response = await page.goto(`${ADMIN_URL}/login`);

  expect(response?.status()).toBe(403);
  await expect(page.locator('[data-test="admin-mobile-blocked"]')).toBeVisible();
  await context.close();
});
