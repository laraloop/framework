import { useTranslator } from '@astryxdesign/core/i18n';
import { TextArea, Text, VStack } from '@astryxdesign/core';
import type { FieldRendererProps } from '@laraloop/core';
export function ParagraphTitle({
  field,
  value,
  onChange,
  error,
  disabled,
}: FieldRendererProps<string>) {
  const t = useTranslator();
  const count = value.trim() ? value.trim().split(/\s+/u).length : 0;
  return (
    <VStack gap={1}>
      <TextArea
        label={field.label}
        htmlName={field.name}
        description={field.props.description}
        labelTooltip={field.props.labelTooltip}
        value={value}
        onChange={onChange}
        isDisabled={disabled}
        status={error ? { type: 'error', message: error } : undefined}
        width="100%"
      />
      <Text
        color="secondary"
        role="status"
        aria-label={t('@app.editor.word_count_label')}
      >
        {t('@app.editor.word_count', { count })}
      </Text>
    </VStack>
  );
}
