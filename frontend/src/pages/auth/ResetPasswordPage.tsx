import {
  Banner,
  Button,
  Heading,
  Link,
  Text,
  TextInput,
  VStack,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { Head, Link as InertiaLink } from '@inertiajs/react';
import { useResetPasswordForm } from '../../auth/useResetPasswordForm';
import type { ResetPasswordPageProps } from '../../auth/types';

export function ResetPasswordPage(page: ResetPasswordPageProps) {
  const t = useTranslator();
  const { form, onSubmit } = useResetPasswordForm(page);
  return (
    <form noValidate onSubmit={onSubmit}>
      <Head title={t('@laraloop.auth.reset_password')} />
      <VStack gap={4}>
        <VStack gap={1} hAlign="center">
          <Heading level={1}>{t('@laraloop.auth.reset_password')}</Heading>
          <Text color="secondary">{t('@laraloop.auth.reset_description')}</Text>
        </VStack>
        {(page.errors.auth || form.errors.token || form.errors.email) && (
          <Banner
            status="error"
            title={page.errors.auth || form.errors.token || form.errors.email}
          />
        )}
        <TextInput
          label={t('@laraloop.auth.new_password')}
          type="password"
          htmlName="password"
          autoComplete="new-password"
          value={form.data.password}
          onChange={(value) => form.setData('password', value)}
          status={
            form.errors.password
              ? { type: 'error', message: form.errors.password }
              : undefined
          }
          isDisabled={form.processing}
          width="100%"
        />
        <TextInput
          label={t('@laraloop.auth.confirm_password')}
          type="password"
          htmlName="password_confirmation"
          autoComplete="new-password"
          value={form.data.password_confirmation}
          onChange={(value) => form.setData('password_confirmation', value)}
          isDisabled={form.processing}
          width="100%"
        />
        <Button
          type="submit"
          variant="primary"
          label={t('@laraloop.auth.reset_password')}
          isLoading={form.processing}
          isDisabled={form.processing}
        />
        {page.links.forgotPassword && (
          <Link as={InertiaLink} href={page.links.forgotPassword}>
            {t('@laraloop.auth.request_new_link')}
          </Link>
        )}
        <Link href={page.links.login}>{t('@laraloop.auth.back_login')}</Link>
      </VStack>
    </form>
  );
}
