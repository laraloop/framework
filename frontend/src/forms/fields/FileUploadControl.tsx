import { useId } from 'react';
import {
  Button,
  Field,
  FileInput,
  FormLayout,
  HStack,
  Text,
  Thumbnail,
  VStack,
} from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import { FileValue } from '../../presentation/FileValue';
import type { FieldRendererProps, FileDraft, FileFieldProps } from '../types';
import { useFilePreview } from './useFilePreview';

export function FileUploadControl({
  field,
  value,
  onChange,
  error,
  disabled,
  image = false,
}: FieldRendererProps<FileDraft, FileFieldProps> & { image?: boolean }) {
  const t = useTranslator();
  const inputId = useId();
  const selected = value.action === 'replace' ? value.file : null;
  const preview = useFilePreview(image ? selected : null);
  const current = value.action === 'keep' ? field.props.currentFile : null;
  const src =
    preview ?? (image ? (current?.previewUrl ?? undefined) : undefined);
  return (
    <Field
      label={field.label}
      description={field.props.description}
      labelTooltip={field.props.labelTooltip}
      inputID={inputId}
      isDisabled={disabled}
      width="100%"
    >
      <VStack gap={2}>
        <FormLayout direction="vertical">
          <FileInput
            id={inputId}
            isLabelHidden
            label={field.label}
            description={field.props.description}
            value={selected}
            onChange={(file) =>
              onChange(
                file instanceof File
                  ? { action: 'replace', file }
                  : { action: 'keep' },
              )
            }
            accept={field.props.acceptedFileTypes.join(',')}
            maxSize={field.props.maxSize}
            mode={field.props.mode}
            isDisabled={disabled}
            status={error ? { type: 'error', message: error } : undefined}
            width="100%"
          />
        </FormLayout>
        {(current || src) && (
          <HStack gap={2} vAlign="center">
            {image && src && (
              <Thumbnail
                src={src}
                alt={field.label}
                label={selected?.name ?? current?.name}
                isDisabled={disabled}
                onRemove={() =>
                  onChange({ action: selected ? 'keep' : 'remove' })
                }
              />
            )}
            {current && <FileValue file={current} />}
            {current && !image && (
              <Button
                label={t('@laraloop.file.remove')}
                variant="ghost"
                size="sm"
                isDisabled={disabled}
                onClick={() => onChange({ action: 'remove' })}
              />
            )}
          </HStack>
        )}
        {value.action === 'remove' && (
          <Text color="secondary">{t('@laraloop.file.removal_pending')}</Text>
        )}
        {value.action !== 'keep' && (
          <Button
            label={t('@laraloop.file.undo')}
            variant="ghost"
            size="sm"
            isDisabled={disabled}
            onClick={() => onChange({ action: 'keep' })}
          />
        )}
      </VStack>
    </Field>
  );
}
