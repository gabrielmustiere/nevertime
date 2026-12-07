import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './tests/e2e',
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: 1,
  reporter: 'html',
  use: {
    baseURL: process.env.PLAYWRIGHT_BASE_URL ?? 'https://template.wip',
    trace: 'on-first-retry',
    ignoreHTTPSErrors: true,
    // Désactive les View Transitions de Turbo (cf. assets/turbo.js) : pendant
    // une transition, les clics sont absorbés par la surcouche du navigateur.
    contextOptions: { reducedMotion: 'reduce' },
  },
  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
  ],
});
