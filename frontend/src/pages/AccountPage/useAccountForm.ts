import type { FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import { useFormLayout } from '../../forms/useFormLayout';
import type { FieldValue, FormData } from '../../forms/types';
import type { AccountPageProps } from './AccountPage';

export type AccountFormData = {
  key: string;
  label: string;
  description: string | null;
  submitLabel: string;
  clearOnFinish: string[];
  form: FormData;
  submit: { method: 'patch'; url: string };
};

export function useAccountForm(panelKey: string, definition: AccountFormData) {
  const form = useForm<Record<string, FieldValue>>(definition.form.values);
  const { formRef, ...layout } = useFormLayout(definition.form.schema);
  const onSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (form.processing) return;
    form.submit(definition.submit.method, definition.submit.url, {
      errorBag: 'laraloopAccount',
      preserveScroll: true,
      onSuccess: (response) => {
        const page = response.props as unknown as AccountPageProps;
        const confirmed = page.accountForm;
        if (page.panel.key === panelKey && confirmed?.key === definition.key) {
          form.setData(confirmed.form.values);
          form.setDefaults(confirmed.form.values);
        }
      },
      onError: (errors) => {
        layout.revealErrors(errors);
      },
      onFinish: () => {
        form.setData((current) => {
          const values = { ...current };
          for (const name of definition.clearOnFinish) {
            if (name in values) values[name] = '';
          }
          return values;
        });
      },
    });
  };
  return { form, formRef, layout, onSubmit };
}
