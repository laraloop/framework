import type { Locator, Page } from '@playwright/test';

/** Locate the same Action in its inline or native adaptive-menu presentation. */
export async function actionTrigger(
  page: Page,
  scope: Locator,
  label: string,
  menuLabel: string,
) {
  const options = { name: label, exact: true };
  const inline = scope
    .getByRole('button', options)
    .or(scope.getByRole('link', options));
  if (await inline.isVisible()) return inline;
  await scope.getByRole('button', { name: menuLabel, exact: true }).click();
  // Desktop exposes menuitems; the touch sheet uses ordinary buttons/links.
  const sheet = page.getByRole('dialog');
  return page
    .getByRole('menuitem', options)
    .or(sheet.getByRole('button', options))
    .or(sheet.getByRole('link', options));
}

export async function clickAction(
  page: Page,
  scope: Locator,
  label: string,
  menuLabel: string,
  waitForNavigation = false,
) {
  const trigger = await actionTrigger(page, scope, label, menuLabel);
  const href = await trigger.getAttribute('href');
  await trigger.click();
  // A generic invocation may redirect to login; only navigation journeys await the declared URL.
  if (waitForNavigation && href) await page.waitForURL(href);
}
