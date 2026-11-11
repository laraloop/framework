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
import { Head, Link } from '@inertiajs/react';
import { useRef } from 'react';
import { Feedback } from '../../notifications/Feedback';
import type { PanelPageProps } from '../types';
import { AccountColorMode } from './AccountColorMode';
import { AccountForm } from './AccountForm';
import type { AccountFormData } from './useAccountForm';

export type AccountPageProps = PanelPageProps & {
  accountNavigation: Array<{ key: string; label: string; url: string }>;
  accountForm: AccountFormData;
};

export function AccountPage(page: AccountPageProps) {
  const t = useTranslator();
  const navigation = useRef<HTMLDivElement>(null);
  const title = t('@laraloop.account.settings');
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
                ref={navigation}
                aria-label={title}
                value={page.accountForm.key}
                // Links navigate; native selection keeps focus on the activated link.
                onChange={(key) => {
                  const link = Array.from(
                    navigation.current?.querySelectorAll<HTMLElement>(
                      '[data-tab-value]',
                    ) ?? [],
                  ).find((element) => element.dataset.tabValue === key);
                  link?.focus();
                }}
              >
                {page.accountNavigation.map((item) => (
                  <Tab
                    key={item.key}
                    as={Link}
                    href={item.url}
                    label={item.label}
                    value={item.key}
                    aria-current={
                      page.accountForm.key === item.key ? 'page' : undefined
                    }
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
            <VStack gap={6}>
              <AccountForm
                key={`${page.panel.key}:${page.accountForm.key}`}
                panelKey={page.panel.key}
                definition={page.accountForm}
              />
              {page.accountForm.submit.method === 'local' && (
                <AccountColorMode />
              )}
            </VStack>
          </LayoutContent>
        }
      />
    </>
  );
}
