/* global localStorage, getComputedStyle, document, innerWidth */
import { URL } from 'node:url';
import {
  cpSync,
  mkdirSync,
  mkdtempSync,
  readFileSync,
  writeFileSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';
import { expect } from '@playwright/test';

export function prepareThemes(directory, core, archive) {
  // Authoring is separate. The actual consumer receives JS/CSS/declarations,
  // never this source or an Astryx/StyleX compiler dependency.
  const author = mkdtempSync(join(tmpdir(), 'laraloop-theme-author-'));
  writeFileSync(
    join(author, 'package.json'),
    JSON.stringify({
      private: true,
      type: 'module',
      dependencies: {
        '@laraloop/core': `file:${join(directory, archive)}`,
        ...core.peerDependencies,
      },
      devDependencies: { '@astryxdesign/cli': '0.7.24' },
    }),
  );
  execFileSync(
    'npm',
    ['install', '--ignore-scripts', '--no-audit', '--no-fund'],
    { cwd: author, stdio: 'inherit' },
  );
  writeFileSync(
    join(author, 'ocean-icons.js'),
    `import {createElement} from 'react';
export const icons = {
  'consumer:mark': ({size,variant}) => createElement('svg', {'data-consumer-art':variant ?? 'outline',width:size,height:size,viewBox:'0 0 24 24'},createElement('path',{d:'M3 12L12 3L21 12L12 21Z'})),
  'consumer:override': createElement('svg', {'data-original-override':true}),
  'laraloop:edit': createElement('svg', {'data-theme-edit':true,viewBox:'0 0 24 24'},createElement('circle',{cx:12,cy:12,r:8})),
};`,
  );
  writeFileSync(
    join(author, 'oceanTheme.ts'),
    `import {defineTheme} from '@astryxdesign/core/theme';
import {petrolTheme} from '@laraloop/core/themes';
import {icons} from './ocean-icons.js';
export const oceanTheme = defineTheme({name:'consumer-ocean',extends:petrolTheme,iconVariants:['filled'],icons,tokens:{'--radius-container':'18px'}});`,
  );
  execFileSync(
    join(author, 'node_modules/.bin/astryx'),
    ['theme', 'build', 'oceanTheme.ts'],
    { cwd: author, stdio: 'inherit' },
  );
  const output = join(directory, 'theme');
  mkdirSync(output);
  for (const file of [
    'consumer-ocean.js',
    'consumer-ocean.css',
    'consumer-ocean.d.ts',
    'consumer-ocean.variants.d.ts',
    'ocean-icons.js',
  ])
    cpSync(join(author, file), join(output, file));
  cpSync(
    new URL('./panel-themes.tsx', import.meta.url),
    join(directory, 'themes.tsx'),
  );
  writeFileSync(
    join(directory, 'themes.html'),
    '<html><meta name="viewport" content="width=device-width, initial-scale=1"><div id="app"></div><script type="module" src="/themes.tsx"></script></html>',
  );
  return author;
}

export async function verifyThemes(page, url, directory) {
  await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce' });
  await page.evaluate(() =>
    localStorage.setItem('laraloop:consumer:color-mode', 'light'),
  );
  await page.goto(new URL('ocean.html', url).href);
  await expect(page.locator('html')).toHaveAttribute(
    'data-astryx-theme',
    'consumer-ocean',
  );
  await expect(page.locator('html')).toHaveCSS('--radius-container', '18px');
  await expect(page.locator('html')).toHaveCSS('--color-accent', '#005c73');
  await expect(page.locator('[data-theme-edit]')).toBeVisible();
  await expect(page.locator('[data-host-override]')).toBeVisible();
  await expect(page.locator('[data-original-override]')).toHaveCount(0);
  await expect(page.locator('[data-consumer-art="filled"]')).toBeVisible();
  await expect(page.locator('[data-core-fallback] svg')).toBeVisible();
  await expect(
    page.locator('style[data-astryx-theme], style[data-astryx-theme-prose]'),
  ).toHaveCount(0);
  // Public declarations must be self-contained in the installed tarball.
  expect(
    readFileSync(
      join(directory, 'node_modules/@laraloop/core/dist/themes/index.d.ts'),
      'utf8',
    ),
  ).not.toContain('../../themes/');
  const screenshots = join(directory, 'theme-screenshots');
  mkdirSync(screenshots);
  for (const skin of [
    'neutral',
    'petrol',
    'sage',
    'sand',
    'indigo',
    'plum',
    'terracotta',
  ]) {
    for (const mode of ['light', 'dark']) {
      for (const width of [1280, 390]) {
        await page.setViewportSize({ width, height: 1000 });
        await page.goto(
          new URL(`themes.html?skin=${skin}&mode=${mode}`, url).href,
        );
        await expect(
          page.getByRole('heading', { name: `${skin} · ${mode}`, exact: true }),
        ).toBeVisible();
        await page.getByRole('textbox', { name: 'Name', exact: true }).focus();
        await page.keyboard.press('Tab');
        await page.keyboard.press('Shift+Tab');
        await page.screenshot({
          path: join(screenshots, `${skin}-${mode}-${width}.png`),
          fullPage: true,
          animations: 'disabled',
        });
        await page
          .getByRole('button', { name: 'Actions', exact: true })
          .click();
        const menu = page.getByRole('menu');
        await expect(menu).toBeVisible();
        await expect(menu.getByRole('menuitem').first()).toBeInViewport();
        expect(
          await menu.evaluate((el) =>
            getComputedStyle(el).getPropertyValue('--color-accent'),
          ),
        ).toBe(
          await page
            .locator('html')
            .evaluate((el) =>
              getComputedStyle(el).getPropertyValue('--color-accent'),
            ),
        );
        await page.screenshot({
          path: join(screenshots, `${skin}-${mode}-${width}-menu.png`),
          fullPage: true,
          animations: 'disabled',
        });
        expect(
          await page.evaluate(
            () => document.documentElement.scrollWidth <= innerWidth,
          ),
        ).toBe(true);
      }
    }
  }
  await page.setViewportSize({ width: 1280, height: 800 });
  return screenshots;
}
