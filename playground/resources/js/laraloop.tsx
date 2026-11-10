import { SegmentedSelectQuickFilter } from './extensions/SegmentedSelectQuickFilter';
import { PostStatusCell } from './extensions/PostStatusCell';
import { PublishingSummaryWidget } from './extensions/PublishingSummaryWidget';
import { Newspaper, Send, Undo2 } from 'lucide-react';
import { createLaraloopApp } from '@laraloop/core';
import '@laraloop/core/style.css';
import { appOceanTheme } from './themes/ocean/app-ocean.js';
import './themes/ocean/app-ocean.css';
import { PostStatusEntry } from './extensions/PostStatusEntry';
import { ParagraphTitle } from './extensions/ParagraphTitle';
import {
  SegmentedSelectFilter,
  readValue,
  type SegmentedSelectOptions,
} from './extensions/SegmentedSelectFilter';
void createLaraloopApp({
  theme: {
    presets: { 'app:ocean': appOceanTheme },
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
    registerFilter<string, SegmentedSelectOptions>('app:segmented-select', {
      powerSearch: {
        component: SegmentedSelectFilter,
        getString: (value, props) =>
          props.options.find((option) => option.value === readValue(value))
            ?.label ?? value,
      },
      quick: SegmentedSelectQuickFilter,
    });
    registerEntry('app:post-status', { content: PostStatusEntry });
    registerField('playground:paragraph-title', { form: ParagraphTitle });
  },
});
