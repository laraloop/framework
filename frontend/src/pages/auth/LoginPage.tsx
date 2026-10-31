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
import { useLoginForm } from '../../auth/useLoginForm';
import type { AuthPageProps } from '../../auth/types';

export function LoginPage(page: AuthPageProps) {
  const t = useTranslator();
  const { form, onSubmit } = useLoginForm(page);
  return (
    <form noValidate onSubmit={onSubmit}>
      <Head title={t('@laraloop.auth.login')} />
      <VStack gap={4}>
        <VStack gap={1} hAlign="center">
          <Heading level={1}>{t('@laraloop.auth.login')}</Heading>
          <Text color="secondary">{t('@laraloop.auth.login_description')}</Text>
        </VStack>
        {page.status && <Banner status="success" title={page.status} />}
        {page.errors.auth && <Banner status="error" title={page.errors.auth} />}
        <TextInput
          label={t('@laraloop.auth.email')}
          type="email"
          htmlName="email"
          autoComplete="username"
          value={form.data.email}
          onChange={(value) => form.setData('email', value)}
          status={
            form.errors.email
              ? { type: 'error', message: form.errors.email }
              : undefined
          }
          isDisabled={form.processing}
          width="100%"
        />
        <TextInput
          label={t('@laraloop.auth.password')}
          type="password"
          htmlName="password"
          autoComplete="current-password"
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
        {page.links.forgotPassword && (
          <Link as={InertiaLink} href={page.links.forgotPassword}>
            {t('@laraloop.auth.forgot_password')}
          </Link>
        )}
        <Button
          type="submit"
          variant="primary"
          label={t('@laraloop.auth.login')}
          isLoading={form.processing}
          isDisabled={form.processing}
        />
      </VStack>
    </form>
  );
}
