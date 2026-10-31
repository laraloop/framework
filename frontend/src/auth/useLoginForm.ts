import type { FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import type { AuthPageProps } from './types';

export function useLoginForm(page: AuthPageProps) {
  const form = useForm({ email: page.email, password: '' });
  function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (form.processing) return;
    form.post(page.submitUrl, {
      preserveScroll: true,
      onFinish: () => form.reset('password'),
    });
  }
  return { form, onSubmit };
}
