import { prepareResourceFormPayload } from '../../forms/prepareResourceFormPayload';
import type { FormEvent } from 'react';
import { useFormLayout } from '../../forms/useFormLayout';
import { useForm } from '@inertiajs/react';
import type { FormData, FieldValue } from '../../forms/types';

export function useResourceForm({
  values,
  schema,
  formKey,
  submit,
  blocked,
}: {
  values: FormData['values'];
  schema: FormData['schema'];
  formKey: string;
  submit: { method: 'post' | 'patch'; url: string };
  blocked: boolean;
}) {
  const form = useForm<Record<string, FieldValue>>(values);
  const { formRef, ...layout } = useFormLayout(schema);
  const onSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (form.processing || blocked) return;
    const payload = prepareResourceFormPayload(form.data, submit.method);
    form.transform(() => payload.data);
    form.submit(payload.method, submit.url, {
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
      onError: layout.revealErrors,
    });
  };
  return { form, formRef, layout, onSubmit };
}
