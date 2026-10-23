import { Send } from 'lucide-react';
import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';
import { ParagraphTitle } from './extensions/ParagraphTitle';
import {
    SegmentedSelectEditor,
    readValue,
    type SegmentedSelectOptions,
} from './extensions/SegmentedSelectEditor';
void createLaraloopApp({
    theme: { icons: { 'app:publish': <Send /> } },
    configure({ registerField, registerFilter }) {
        registerFilter<SegmentedSelectOptions>('app:segmented-select', {
            Editor: SegmentedSelectEditor,
            getString: (value, props) =>
                props.options.find(
                    (option) => option.value === readValue(value),
                )?.label ?? value,
        });
        registerField('playground:paragraph-title', { form: ParagraphTitle });
    },
});
