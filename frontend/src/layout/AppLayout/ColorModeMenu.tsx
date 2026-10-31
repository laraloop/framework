import { useTranslator } from '@astryxdesign/core/i18n';
import {
  DropdownMenu,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
} from '@astryxdesign/core';
import type { PanelColorMode } from '../usePanelColorMode';

export function ColorModeMenu({
  mode,
  onChange,
}: {
  mode: PanelColorMode;
  onChange: (mode: PanelColorMode) => void;
}) {
  const t = useTranslator();
  const labels = {
    light: t('@laraloop.shell.light_mode'),
    dark: t('@laraloop.shell.dark_mode'),
    system: t('@laraloop.shell.system_mode'),
  };
  return (
    <DropdownMenu
      button={{
        label: labels[mode],
        'aria-label': t('@laraloop.shell.color_mode'),
        variant: 'ghost',
        size: 'sm',
      }}
    >
      <DropdownMenuRadioGroup
        label={t('@laraloop.shell.color_mode')}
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
