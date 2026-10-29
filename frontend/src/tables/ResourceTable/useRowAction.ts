import { useMemo } from 'react';
import type { TablePlugin } from '@astryxdesign/core/Table';
import { dispatchAction } from '../../actions/ActionButton';
import type { ActionData } from '../../actions/types';
import type { RowData } from '../types';

export function useRowAction(
  name: string | null,
  disabled: boolean,
  onAction?: (action: ActionData) => void,
) {
  return useMemo<TablePlugin<RowData>>(
    () => ({
      transformBodyRow: (props, row) => {
        const action = row.actions.find(
          (item) => item.key === name && !item.disabled,
        );
        if (!action || disabled) return props;
        return {
          ...props,
          htmlProps: {
            ...props.htmlProps,
            tabIndex: props.htmlProps.tabIndex ?? 0,
            'aria-keyshortcuts': 'Enter Space',
            onClick: (event) => {
              props.htmlProps.onClick?.(event);
              if (
                event.defaultPrevented ||
                event.button !== 0 ||
                !event.currentTarget.contains(event.target as Node)
              )
                return;
              if (
                (event.target as HTMLElement).closest(
                  'button, a, input, select, textarea, label, [role="button"], [role="checkbox"], [role="menuitem"], [role="dialog"], [contenteditable="true"]',
                )
              )
                return;
              dispatchAction(action, onAction);
            },
            onKeyDown: (event) => {
              props.htmlProps.onKeyDown?.(event);
              if (
                !event.defaultPrevented &&
                event.target === event.currentTarget &&
                (event.key === 'Enter' || event.key === ' ')
              ) {
                event.preventDefault();
                if (!event.repeat) dispatchAction(action, onAction);
              }
            },
          },
        };
      },
    }),
    [name, disabled, onAction],
  );
}
