import {
  DropdownMenu,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
} from '@astryxdesign/core';
import type { WidgetData } from './types';
export function WidgetPeriodMenu({
  label,
  periods,
  disabled,
  onChange,
}: {
  label: string;
  periods: NonNullable<WidgetData['periods']>;
  disabled: boolean;
  onChange: (period: number) => void;
}) {
  const selected = periods.options.find(
    (option) => option.value === periods.selected,
  );
  return (
    <DropdownMenu
      button={{
        label: selected?.label ?? label,
        'aria-label': `${label}: ${selected?.label}`,
        variant: 'secondary',
        size: 'sm',
        isDisabled: disabled,
      }}
      hasChevron
      alignment="end"
      presentation="popover"
    >
      <DropdownMenuRadioGroup
        label={label}
        value={String(periods.selected)}
        onChange={(next) => {
          const option = periods.options.find(
            (option) => String(option.value) === next,
          );
          if (option) onChange(option.value);
        }}
      >
        {periods.options.map((option) => (
          <DropdownMenuRadioItem
            key={option.value}
            value={String(option.value)}
            label={option.label}
          />
        ))}
      </DropdownMenuRadioGroup>
    </DropdownMenu>
  );
}
