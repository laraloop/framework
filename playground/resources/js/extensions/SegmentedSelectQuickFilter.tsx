import { HStack, Icon, IconButton } from '@astryxdesign/core';
import type { FilterRendererProps } from '@laraloop/core';
import {
  SegmentedSelectFilter,
  type SegmentedSelectOptions,
} from './SegmentedSelectFilter';

export function SegmentedSelectQuickFilter(
  props: FilterRendererProps<string, SegmentedSelectOptions>,
) {
  return (
    <HStack gap={1} vAlign="center">
      <SegmentedSelectFilter {...props} />
      {props.value !== null && (
        <IconButton
          icon={<Icon icon="close" />}
          label={props.props.clearLabel}
          tooltip={props.props.clearLabel}
          size="sm"
          variant="ghost"
          isDisabled={props.isDisabled}
          onClick={() => props.onChange(null)}
        />
      )}
    </HStack>
  );
}
