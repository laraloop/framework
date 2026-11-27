/* global getComputedStyle */
import assert from 'node:assert/strict';
import { mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { chromium, expect } from '@playwright/test';
import { openConsumerBrowser } from '../../../scripts/consumer-browser.mjs';

class ParagraphFormPage {
  constructor(page) {
    this.page = page;
  }
  get title() {
    return this.page.getByRole('textbox', { name: 'Title', exact: true });
  }
  get body() {
    return this.page.getByRole('textbox', { name: 'Body', exact: true });
  }
  async save() {
    await this.page.getByRole('button', { name: 'Save', exact: true }).click();
  }
}

export async function verifyParagraph({
  base,
  credentials,
  output,
  revision,
  previous,
}) {
  const browser = await openConsumerBrowser(chromium);
  const context = await browser.newContext({
    viewport: { width: 1360, height: 900 },
    colorScheme: 'light',
  });
  const page = await context.newPage();
  page.setDefaultTimeout(15_000);
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  const failedAssets = [];
  page.on('response', (response) => {
    if (response.url().includes('/build/') && !response.ok())
      failedAssets.push(response.url());
  });
  const form = new ParagraphFormPage(page);
  const title = 'Browser paragraph';
  const body =
    'First saved paragraph.\n\nSecond saved paragraph. <b>Escaped</b>';
  const edited = `${body}\n\nEdited after creation.`;
  mkdirSync(join(output, 'screenshots'), { recursive: true });
  try {
    await page.goto(`${base}/admin/login`);
    await page
      .getByRole('textbox', { name: 'Email', exact: true })
      .fill(credentials.email);
    await page
      .getByLabel('Password', { exact: true })
      .fill(credentials.password);
    await page.getByRole('button', { name: /sign in|log in/i }).click();
    await expect(page).toHaveURL(/\/admin\/posts$/);
    let id = previous?.id;
    if (!previous) {
      await page.goto(`${base}/admin/posts/create`);
      await form.title.fill(title);
      await expect(form.body).toHaveAttribute('rows', '4');
      await form.save();
      await expect(
        page
          .getByLabel('Create · Posts', { exact: true })
          .getByText('The Body field is required.', { exact: true }),
      ).toBeVisible();
      await expect(form.title).toHaveValue(title);
      await form.body.fill(body);
      await form.save();
      await expect(page).toHaveURL(/\/admin\/posts\/\d+\/edit$/);
      id = page.url().match(/posts\/(\d+)\/edit$/)[1];
      // Reopen Edit as a new visit, after completing the Create flow.
      await page.goto(`${base}/admin/posts/${id}/edit`);
      await expect(form.body).toHaveValue(body);
      await form.body.fill(edited);
      await Promise.all([
        page.waitForResponse(
          (response) =>
            response.request().method() === 'PATCH' &&
            response.url().endsWith(`/posts/${id}`),
        ),
        form.save(),
      ]);
      // A fresh GET proves the saved value, not just the form's optimistic state.
      await expect(
        page.getByRole('button', { name: 'Dismiss notification', exact: true }),
      ).toBeVisible();
      await page.reload();
      await expect(form.body).toHaveValue(edited);
    } else {
      await page.goto(`${base}/admin/posts/${id}/edit`);
      await expect(form.title).toHaveValue(title);
      await expect(form.body).toHaveValue(previous.body);
    }
    await page.screenshot({
      path: join(output, 'screenshots', `${revision}-form.png`),
      fullPage: true,
    });
    await page.goto(`${base}/admin/posts/${id}`);
    const paragraph = page.getByText(edited, { exact: true });
    await expect(paragraph).toBeVisible();
    await expect(paragraph).toHaveCSS('white-space', 'pre-wrap');
    assert.equal(await paragraph.locator('b').count(), 0);
    const weight = await paragraph.evaluate(
      (el) => getComputedStyle(el).fontWeight,
    );
    if (previous) {
      assert.equal(weight, '600');
      assert.notEqual(weight, previous.weight);
    }
    await page.screenshot({
      path: join(output, 'screenshots', `${revision}-detail.png`),
      fullPage: true,
    });
    if (previous) {
      // Read-only visual captures; CRUD is not repeated for each viewport or color mode.
      for (const [name, width, colorScheme] of [
        ['compact-light', 390, 'light'],
        ['compact-dark', 390, 'dark'],
        ['desktop-dark', 1360, 'dark'],
      ]) {
        await page.setViewportSize({ width, height: 900 });
        await page.emulateMedia({ colorScheme });
        for (const [surface, suffix] of [
          ['form', '/edit'],
          ['detail', ''],
        ]) {
          await page.goto(`${base}/admin/posts/${id}${suffix}`);
          await expect(
            surface === 'form'
              ? form.body
              : page.getByText(edited, { exact: true }),
          ).toBeVisible();
          await page.screenshot({
            path: join(
              output,
              'screenshots',
              `${revision}-${name}-${surface}.png`,
            ),
            fullPage: true,
          });
        }
      }
    }
    assert.deepEqual(errors, []);
    assert.deepEqual(failedAssets, []);
    assert.ok(
      await page.locator('link[rel="stylesheet"][href*="/build/"]').count(),
    );
    return { id, body: edited, weight };
  } catch (error) {
    await page.screenshot({
      path: join(output, 'screenshots', `${revision}-failure.png`),
      fullPage: true,
    });
    throw error;
  } finally {
    await browser.close();
  }
}
