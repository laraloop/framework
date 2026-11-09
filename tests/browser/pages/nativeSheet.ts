import { expect, type Locator, type Page } from '@playwright/test';

// Exercise the native dirty-close guard, then dismiss through its real scrim.
export async function discardAfterCanceledClose(page: Page, sheet: Locator) {
  // A value editor may still be leaving; dismiss the settled top-level sheet.
  await expect(page.locator('dialog[open]')).toHaveCount(1);
  await page.keyboard.press('Escape');
  const confirmation = page.getByRole('alertdialog');
  await confirmation
    .getByRole('button', { name: 'Keep editing', exact: true })
    .click();
  await expect(confirmation).toBeHidden();
  await expect(sheet).toBeVisible();
  const panel = sheet.locator('.astryx-bottom-sheet');
  await expect
    .poll(async () => (await panel.boundingBox())?.y ?? 0)
    .toBeGreaterThan(8);
  await page.touchscreen.tap(8, 8);
  await confirmation
    .getByRole('button', { name: 'Discard changes', exact: true })
    .click();
  await expect(sheet).toBeHidden();
}
