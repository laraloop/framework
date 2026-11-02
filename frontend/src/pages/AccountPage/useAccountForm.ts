import type { FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import { useFormLayout } from '../../forms/useFormLayout';
import type { FieldValue, FormData } from '../../forms/types';
import type { AccountPageProps, AccountFormName } from './AccountPage';

export type AccountFormData = {
  form: FormData;
  submit: { method: 'patch'; url: string };
};

export function useAccountForm(
  name: AccountFormName,
  definition: AccountFormData,
  onInvalid: () => void,
) {
  const form = useForm<Record<string, FieldValue>>(definition.form.values);
  const { formRef, ...layout } = useFormLayout(definition.form.schema);
  const onSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (form.processing) return;
    form.submit(definition.submit.method, definition.submit.url, {
      errorBag: `laraloopAccount${name[0].toUpperCase()}${name.slice(1)}`,
      preserveScroll: true,
      onSuccess: (response) => {
        const confirmed = (response.props as unknown as AccountPageProps).forms[
          name
        ];
        if (confirmed) {
          form.setData(confirmed.form.values);
          form.setDefaults(confirmed.form.values);
        }
      },
      onError: (errors) => {
        onInvalid();
        layout.revealErrors(errors);
      },
      onFinish: () => {
        if (name === 'password') {
          form.setData((current) => ({
            ...current,
            current_password: '',
            password: '',
            password_confirmation: '',
          }));
        }
      },
    });
  };
  return { form, formRef, layout, onSubmit };
}
