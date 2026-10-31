import type { FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import type { AuthPageProps } from './types';

export function useForgotPasswordForm(page: AuthPageProps) {
  const form = useForm({ email: page.email });
  function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (form.processing) return;
    form.post(page.submitUrl, {
      preserveScroll: true,
    });
  }
  return { form, onSubmit };
}
