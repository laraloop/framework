import './style.css';
import type { RegistryConfigurator } from '@laraloop/core';
import { ParagraphField } from './ParagraphField';
import { ParagraphEntryContent } from './ParagraphEntryContent';

export { ParagraphField, ParagraphEntryContent };

export function registerParagraph(registry: RegistryConfigurator): void {
  registry.registerField('laraloop-examples:paragraph', {
    form: ParagraphField,
  });
  registry.registerEntry('laraloop-examples:paragraph', {
    content: ParagraphEntryContent,
  });
}
