import { useRef } from 'react';
import { IconButton, DropdownMenu, Icon } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { router } from '@inertiajs/react';
import type { PanelPageProps } from '../../pages/types';

export function AccountMenu({
  account,
  logout,
}: Pick<PanelPageProps['panel'], 'account' | 'logout'>) {
  const t = useTranslator();
  const form = useRef<HTMLFormElement>(null);
  if (!account && !logout) return null;
  const signOut = () => form.current?.requestSubmit();
  return (
    <>
      {account ? (
        <DropdownMenu
          presentation="adaptive"
          hasChevron={false}
          button={{
            label: t('@laraloop.account.title'),
            tooltip: t('@laraloop.account.title'),
            icon: <Icon icon="laraloop:account" />,
            isIconOnly: true,
            variant: 'ghost',
          }}
          items={[
            {
              icon: <Icon icon="laraloop:account" />,
              label: t('@laraloop.account.title'),
              href: account.url,
              onClick: (event) => {
                event.preventDefault();
                router.visit(account.url);
              },
            },
            ...(logout
              ? [
                  {
                    icon: <Icon icon="laraloop:logout" />,
                    label: t('@laraloop.auth.logout'),
                    onClick: signOut,
                  },
                ]
              : []),
          ]}
        />
      ) : (
        <IconButton
          label={t('@laraloop.auth.logout')}
          tooltip={t('@laraloop.auth.logout')}
          icon={<Icon icon="laraloop:logout" />}
          variant="ghost"
          onClick={signOut}
        />
      )}
      {logout && (
        <form ref={form} method="post" action={logout.url} hidden>
          <input type="hidden" name="_token" value={logout.csrfToken} />
        </form>
      )}
    </>
  );
}
