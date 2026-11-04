import type { FieldRendererProps, FileDraft, FileFieldProps } from '../types';
import { FileUploadControl } from './FileUploadControl';

export function ImageField(
  props: FieldRendererProps<FileDraft, FileFieldProps>,
) {
  return <FileUploadControl {...props} image />;
}
