import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { expect, it } from 'vitest';
import { InternationalizationProvider } from '@astryxdesign/core/i18n';
import { AccountMenu } from './AccountMenu';

it('renders only supported account/logout controls with a single native POST form', () => {
  const account = { url: '/example/account' };
  const logout = { url: '/example/logout', csrfToken: 'test-token' };
  const render = (hasAccount: boolean, hasLogout: boolean) =>
    renderToStaticMarkup(
      createElement(
        InternationalizationProvider,
        {
          locale: 'en',
          overrides: {
            en: {
              '@laraloop.account.title': 'Account',
              '@laraloop.auth.logout': 'Sign out',
            },
          },
        },
        createElement(AccountMenu, {
          account: hasAccount ? account : null,
          logout: hasLogout ? logout : null,
        }),
      ),
    );
  expect(render(false, false)).toBe('');
  expect(render(true, false)).toContain('aria-label="Account"');
  expect(render(true, false)).not.toContain('<form');
  for (const hasAccount of [false, true]) {
    const html = render(hasAccount, true);
    expect(html.match(/<form/g)).toHaveLength(1);
    expect(html).toContain('method="post"');
    expect(html).toContain('action="/example/logout"');
    expect(html).toContain('name="_token" value="test-token"');
    expect(html).toContain(
      `aria-label="${hasAccount ? 'Account' : 'Sign out'}"`,
    );
  }
});
