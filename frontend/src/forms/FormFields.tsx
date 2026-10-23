import { useRuntime } from '../bootstrap/context';
import type { FieldData, FieldValue } from './types';
export function FormFields({
  fields,
  values,
  errors,
  onChange,
  processing,
}: {
  fields: FieldData[];
  values: Record<string, FieldValue>;
  errors: Record<string, string>;
  onChange: (name: string, value: FieldValue) => void;
  processing: boolean;
}) {
  const runtime = useRuntime();
  return fields.map((field) => {
    const Renderer = runtime.field(field.type);
    return (
      <Renderer
        key={field.name}
        field={field}
        value={values[field.name]}
        error={errors[field.name]}
        onChange={(value) => onChange(field.name, value)}
        disabled={processing}
      />
    );
  });
}
