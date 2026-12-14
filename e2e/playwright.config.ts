import { defineConfig, devices } from '@playwright/test';

// BASE_URL points at the running stack: http://localhost in Docker Compose,
// or the EC2 address for a smoke test against production.
export default defineConfig({
  testDir: './tests',
  timeout: 60_000,
  retries: process.env['CI'] ? 1 : 0,
  reporter: [['list'], ['html', { open: 'never', outputFolder: 'playwright-report' }]],
  use: {
    baseURL: process.env['BASE_URL'] ?? 'http://localhost',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure'
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }]
});
