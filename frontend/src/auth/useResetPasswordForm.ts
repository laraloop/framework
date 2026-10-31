import type { FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import type { ResetPasswordPageProps } from './types';

export function useResetPasswordForm(page: ResetPasswordPageProps) {
  const form = useForm({
    email: page.email,
    token: page.token,
    password: '',
    password_confirmation: '',
  });
  function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (form.processing) return;
    form.post(page.submitUrl, {
      preserveScroll: true,
      onFinish: () => form.reset('password', 'password_confirmation'),
    });
  }
  return { form, onSubmit };
}
