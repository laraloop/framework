import { expect, type Locator } from '@playwright/test';

export async function expectFooterAtEnd(surface: Locator) {
  await expect
    .poll(() =>
      surface.locator('.astryx-layout-footer > div').evaluate((footer) => {
        const commands = Array.from(footer.querySelectorAll('a,button')).filter(
          (el) => el.getClientRects().length > 0,
        );
        const last = commands.at(-1)!.getBoundingClientRect();
        const box = footer.getBoundingClientRect();
        const inset = parseFloat(getComputedStyle(footer).paddingRight);
        return Math.abs(last.right - (box.right - inset));
      }),
    )
    .toBeLessThan(1);
}
