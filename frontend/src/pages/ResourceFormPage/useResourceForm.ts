import { useRef, type FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import type { FormData, FieldValue } from '../../forms/types';

export function useResourceForm({
  values,
  formKey,
  submit,
  blocked,
}: {
  values: FormData['values'];
  formKey: string;
  submit: { method: 'post' | 'patch'; url: string };
  blocked: boolean;
}) {
  const form = useForm<Record<string, FieldValue>>(values);
  const element = useRef<HTMLFormElement>(null);
  const onSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (form.processing || blocked) return;
    form.submit(submit.method, submit.url, {
      errorBag: 'laraloopResource',
      onSuccess: (response) => {
        const confirmed = response.props as unknown as {
          formKey: string;
          form: FormData;
        };
        if (confirmed.formKey === formKey) {
          form.setData(confirmed.form.values);
          form.setDefaults(confirmed.form.values);
        }
      },
      onError: () =>
        requestAnimationFrame(() =>
          element.current
            ?.querySelector<HTMLElement>('[aria-invalid="true"]')
            ?.focus(),
        ),
    });
  };
  return { form, element, onSubmit };
}
