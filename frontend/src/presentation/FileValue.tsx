import { HStack, Link, Text } from '@astryxdesign/core';
import { useLocale } from '@astryxdesign/core/i18n';
import { TextValue } from './TextValue';
export type FileContent = {
  name: string;
  size: number | null;
  downloadUrl: string | null;
} | null;

export function FileValue({ file }: { file: FileContent }) {
  const locale = useLocale();
  if (file === null) return <TextValue text={null} />;
  return (
    <HStack gap={2} vAlign="center">
      {file.downloadUrl ? (
        <Link href={file.downloadUrl}>{file.name}</Link>
      ) : (
        <Text>{file.name}</Text>
      )}
      {file.size !== null && (
        <Text type="supporting" color="secondary">
          {new Intl.NumberFormat(locale, {
            style: 'unit',
            unit: 'byte',
            unitDisplay: 'short',
          }).format(file.size)}
        </Text>
      )}
    </HStack>
  );
}
