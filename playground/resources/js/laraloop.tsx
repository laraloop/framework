import { PostStatusCell } from './extensions/PostStatusCell';
import { PublishingSummaryWidget } from './extensions/PublishingSummaryWidget';
import { Newspaper, Send, Undo2 } from 'lucide-react';
import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';
import { PostStatusEntry } from './extensions/PostStatusEntry';
import { ParagraphTitle } from './extensions/ParagraphTitle';
import {
  SegmentedSelectEditor,
  readValue,
  type SegmentedSelectOptions,
} from './extensions/SegmentedSelectEditor';
void createLaraloopApp({
  theme: {
    icons: {
      'app:publish': <Send />,
      'app:unpublish': <Undo2 />,
      'app:posts': <Newspaper />,
    },
  },
  configure({
    registerField,
    registerFilter,
    registerEntry,
    registerWidget,
    registerColumn,
  }) {
    registerColumn('app:post-status-column', { cell: PostStatusCell });
    registerWidget('app:publishing-summary', {
      content: PublishingSummaryWidget,
    });
    registerFilter<SegmentedSelectOptions>('app:segmented-select', {
      Editor: SegmentedSelectEditor,
      getString: (value, props) =>
        props.options.find((option) => option.value === readValue(value))
          ?.label ?? value,
    });
    registerEntry('app:post-status', { content: PostStatusEntry });
    registerField('playground:paragraph-title', { form: ParagraphTitle });
  },
});
