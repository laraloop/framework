import type { FieldValue } from './types';

export function prepareResourceFormPayload(
  values: Record<string, FieldValue>,
  method: 'post' | 'patch',
) {
  const hasUpload = Object.values(values).some(
    (value) =>
      value !== null &&
      !Array.isArray(value) &&
      typeof value === 'object' &&
      value.action === 'replace' &&
      typeof File !== 'undefined' &&
      value.file instanceof File,
  );
  if (!hasUpload) return { method, data: values };
  const empty = Object.entries(values)
    .filter(([, value]) => Array.isArray(value) && value.length === 0)
    .map(([name]) => name);
  return {
    method: 'post' as const,
    data: {
      ...values,
      ...(method === 'patch' ? { _method: 'patch' } : {}),
      ...(empty.length ? { _laraloop_empty_arrays: empty } : {}),
    },
  };
}
