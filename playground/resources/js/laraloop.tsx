import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';
import { ParagraphTitle } from './extensions/ParagraphTitle';
void createLaraloopApp({
    configure({ registerField }) {
        registerField('playground:paragraph-title', { form: ParagraphTitle });
    },
});
