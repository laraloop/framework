import { useId, useState } from 'react';
import {
  Heading,
  Layout,
  LayoutHeader,
  LayoutContent,
  Tab,
  TabList,
  VStack,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { Head } from '@inertiajs/react';
import { Feedback } from '../../notifications/Feedback';
import type { PanelPageProps } from '../types';
import { AccountForm } from './AccountForm';
import type { AccountFormData } from './useAccountForm';

export type AccountFormName = 'profile' | 'password' | 'language';
export type AccountPageProps = PanelPageProps & {
  forms: {
    profile: AccountFormData;
    password: AccountFormData;
    language: AccountFormData | null;
  };
};

const categories = [
  { name: 'profile', label: '@laraloop.account.profile' },
  { name: 'password', label: '@laraloop.account.security' },
  { name: 'language', label: '@laraloop.account.preferences' },
] as const;

export function AccountPage(page: AccountPageProps) {
  const t = useTranslator();
  const title = t('@laraloop.account.settings');
  const id = useId();
  const [tab, setTab] = useState('profile');
  const available = categories.filter(({ name }) => page.forms[name]);
  const active = available.some(({ name }) => name === tab)
    ? tab
    : available[0]?.name;
  return (
    <>
      <Head title={`${title} · ${page.panel.label}`} />
      <Layout
        height="fill"
        header={
          <LayoutHeader padding={4} hasDivider>
            <VStack gap={4}>
              <Heading level={2} accessibilityLevel={1}>
                {title}
              </Heading>
              <TabList
                role="tablist"
                aria-label={title}
                value={active ?? ''}
                onChange={setTab}
              >
                {available.map(({ name, label }) => (
                  <Tab
                    key={name}
                    value={name}
                    label={t(label)}
                    id={`${id}-${name}-tab`}
                    panelId={`${id}-${name}-panel`}
                  />
                ))}
              </TabList>
            </VStack>
          </LayoutHeader>
        }
        content={
          <LayoutContent
            isScrollable
            padding={4}
            scroll-region=""
            label={title}
          >
            <Feedback />
            {/* Keep each renderer mounted: category changes must preserve drafts and errors. */}
            {available.map(({ name }) => {
              const definition = page.forms[name];
              if (!definition) return null;
              return (
                <div
                  key={name}
                  role="tabpanel"
                  id={`${id}-${name}-panel`}
                  aria-labelledby={`${id}-${name}-tab`}
                  hidden={active !== name}
                  tabIndex={0}
                >
                  <AccountForm
                    name={name}
                    definition={definition}
                    onInvalid={() => setTab(name)}
                  />
                </div>
              );
            })}
          </LayoutContent>
        }
      />
    </>
  );
}
