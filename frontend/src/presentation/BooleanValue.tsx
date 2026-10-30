import { useTranslator } from '@astryxdesign/core/i18n';
import { Text } from '@astryxdesign/core';
export type BooleanContent = { value: boolean | null };
export function BooleanValue({ value }: BooleanContent) {
  const t = useTranslator();
  return (
    <Text>
      {value === null ? '—' : value ? t('@laraloop.yes') : t('@laraloop.no')}
    </Text>
  );
}
