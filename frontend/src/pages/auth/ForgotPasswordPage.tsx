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
import { Head } from '@inertiajs/react';
import { useForgotPasswordForm } from '../../auth/useForgotPasswordForm';
import type { AuthPageProps } from '../../auth/types';

export function ForgotPasswordPage(page: AuthPageProps) {
  const t = useTranslator();
  const { form, onSubmit } = useForgotPasswordForm(page);
  return (
    <form noValidate onSubmit={onSubmit}>
      <Head title={t('@laraloop.auth.forgot_password')} />
      <VStack gap={4}>
        <VStack gap={1} hAlign="center">
          <Heading level={1}>{t('@laraloop.auth.forgot_password')}</Heading>
          <Text color="secondary">
            {t('@laraloop.auth.forgot_description')}
          </Text>
        </VStack>
        {page.status && <Banner status="success" title={page.status} />}
        {page.errors.auth && <Banner status="error" title={page.errors.auth} />}
        <TextInput
          label={t('@laraloop.auth.email')}
          type="email"
          htmlName="email"
          autoComplete="email"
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
        <Button
          type="submit"
          variant="primary"
          label={t('@laraloop.auth.send_link')}
          isLoading={form.processing}
          isDisabled={form.processing}
        />
        <Link href={page.links.login}>{t('@laraloop.auth.back_login')}</Link>
      </VStack>
    </form>
  );
}
