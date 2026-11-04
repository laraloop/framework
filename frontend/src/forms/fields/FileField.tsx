import type { FieldRendererProps, FileDraft, FileFieldProps } from '../types';
import { FileUploadControl } from './FileUploadControl';

export function FileField(
  props: FieldRendererProps<FileDraft, FileFieldProps>,
) {
  return <FileUploadControl {...props} />;
}
