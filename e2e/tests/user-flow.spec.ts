import { expect, test } from '@playwright/test';

// One unique account per run so the test can be repeated against the same database.
const email = `e2e-${Date.now()}@example.com`;
const password = 'e2e-password-123';

test.describe.configure({ mode: 'serial' });

test('the stack is healthy: Nginx -> PHP -> MySQL + ML service', async ({ request }) => {
  const response = await request.get('/api/health');
  expect(response.status()).toBe(200);
  expect(await response.json()).toMatchObject({ status: 'ok', database: 'ok', ml_service: 'ok' });
});

test('catalog listing and details load in the UI', async ({ page }) => {
  await page.goto('/');
  await expect(page.getByTestId('api-status')).toContainText('API online');

  await page.getByRole('button', { name: 'Flight catalog' }).click();
  await expect(page.getByRole('heading', { name: 'Delay rate by airline' })).toBeVisible();

  await page.getByRole('row', { name: /American Airlines/ }).click();
  const detail = page.getByTestId('catalog-detail');
  await expect(detail).toContainText('Airline details');
  await expect(detail).toContainText('American Airlines');
});

test('register, predict a flight and see it in the history', async ({ page }) => {
  await page.goto('/');

  // Logged-out users are asked to log in before predicting.
  await page.getByRole('button', { name: 'Log in to predict' }).click();
  const form = page.getByTestId('auth-form');
  await form.getByRole('button', { name: 'Register' }).click();
  await form.getByLabel('Name').fill('E2E Tester');
  await form.getByLabel('Email').fill(email);
  await form.getByLabel('Password').fill(password);
  await form.locator('button[type=submit]').click();

  await expect(page.getByTestId('user-chip')).toHaveText('E2E Tester');

  // Research flow: submit pre-departure flight features to the model.
  await page.getByRole('combobox', { name: 'From' }).selectOption('LAX');
  await page.getByRole('combobox', { name: 'To' }).selectOption('JFK');
  await page.getByTestId('predict-button').click();

  const result = page.getByTestId('prediction-result');
  await expect(result).toBeVisible();
  await expect(result).toContainText(/Likely (delayed|on time)/);
  await expect(result).toContainText('delay risk');

  // The result was saved by the PHP backend.
  await page.getByRole('button', { name: 'My history' }).click();
  const history = page.getByTestId('history-table');
  await expect(history).toContainText('LAX → JFK');
  await expect(history).toContainText('American Airlines');
});

test('log out and log back in', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('button', { name: 'Log in', exact: true }).click();
  const form = page.getByTestId('auth-form');
  await form.getByLabel('Email').fill(email);
  await form.getByLabel('Password').fill('wrong-password');
  await form.locator('button[type=submit]').click();
  await expect(page.getByTestId('auth-error')).toContainText('Incorrect email or password');

  await form.getByLabel('Password').fill(password);
  await form.locator('button[type=submit]').click();
  await expect(page.getByTestId('user-chip')).toHaveText('E2E Tester');

  await page.getByRole('button', { name: 'Log out' }).click();
  await expect(page.getByTestId('user-chip')).toHaveCount(0);
});
