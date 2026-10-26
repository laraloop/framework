import {
  DropdownMenu,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
} from '@astryxdesign/core';
import type { PanelColorMode } from './usePanelColorMode';
import type { PageProps } from '../../pages/types';

export function ColorModeMenu({
  mode,
  onChange,
  ui,
}: {
  mode: PanelColorMode;
  onChange: (mode: PanelColorMode) => void;
  ui: PageProps['ui'];
}) {
  const labels = {
    light: ui.lightMode,
    dark: ui.darkMode,
    system: ui.systemMode,
  };
  return (
    <DropdownMenu
      button={{
        label: labels[mode],
        'aria-label': ui.colorMode,
        variant: 'ghost',
        size: 'sm',
      }}
    >
      <DropdownMenuRadioGroup
        label={ui.colorMode}
        value={mode}
        onChange={(value) => {
          if (value === 'light' || value === 'dark' || value === 'system')
            onChange(value);
        }}
      >
        {(['light', 'dark', 'system'] as const).map((value) => (
          <DropdownMenuRadioItem
            key={value}
            value={value}
            label={labels[value]}
          />
        ))}
      </DropdownMenuRadioGroup>
    </DropdownMenu>
  );
}
