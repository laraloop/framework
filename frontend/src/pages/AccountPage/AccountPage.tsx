import {
  Heading,
  Layout,
  LayoutHeader,
  LayoutContent,
  Section,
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

export function AccountPage(page: AccountPageProps) {
  const t = useTranslator();
  const title = t('@laraloop.account.title');
  return (
    <>
      <Head title={`${title} · ${page.panel.label}`} />
      <Layout
        height="fill"
        header={
          <LayoutHeader padding={4} hasDivider>
            <Heading level={1}>{title}</Heading>
          </LayoutHeader>
        }
        content={
          <LayoutContent
            isScrollable
            padding={0}
            scroll-region=""
            label={title}
          >
            <Section variant="transparent" padding={4}>
              <VStack gap={8}>
                <Feedback />
                <AccountForm name="profile" definition={page.forms.profile} />
                <AccountForm name="password" definition={page.forms.password} />
                {page.forms.language && (
                  <AccountForm
                    name="language"
                    definition={page.forms.language}
                  />
                )}
              </VStack>
            </Section>
          </LayoutContent>
        }
      />
    </>
  );
}
