import { useTranslator } from '@astryxdesign/core/i18n';
import { useResourceDialogPreparation } from '../../actions/useResourceDialogPreparation';
import type { ResourceFormDialogData } from '../types';

function isResourceForm(value: unknown): value is ResourceFormDialogData {
  if (
    !value ||
    typeof value !== 'object' ||
    !('formKey' in value) ||
    typeof value.formKey !== 'string' ||
    !('operation' in value) ||
    !['create', 'edit'].includes(String(value.operation)) ||
    !('title' in value) ||
    typeof value.title !== 'string' ||
    !('subtitle' in value) ||
    (value.subtitle !== null && typeof value.subtitle !== 'string') ||
    !('form' in value) ||
    !value.form ||
    typeof value.form !== 'object' ||
    !('submit' in value) ||
    !value.submit ||
    typeof value.submit !== 'object'
  )
    return false;
  return (
    'schema' in value.form &&
    Array.isArray(value.form.schema) &&
    'values' in value.form &&
    !!value.form.values &&
    typeof value.form.values === 'object' &&
    !Array.isArray(value.form.values) &&
    'url' in value.submit &&
    typeof value.submit.url === 'string' &&
    'method' in value.submit &&
    value.submit.method === (value.operation === 'create' ? 'post' : 'patch')
  );
}
export function useResourceFormPreparation(formUrl: string) {
  const t = useTranslator();
  return useResourceDialogPreparation(
    formUrl,
    isResourceForm,
    t('@laraloop.form.load_failed'),
    t('@laraloop.session_expired'),
  );
}
