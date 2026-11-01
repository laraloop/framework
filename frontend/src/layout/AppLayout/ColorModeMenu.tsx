import { useTranslator } from '@astryxdesign/core/i18n';
import { DropdownMenu, Icon } from '@astryxdesign/core';
import type { PanelColorMode } from '../usePanelColorMode';

export function ColorModeMenu({
  mode,
  onChange,
}: {
  mode: PanelColorMode;
  onChange: (mode: PanelColorMode) => void;
}) {
  const t = useTranslator();
  return (
    <DropdownMenu
      presentation="adaptive"
      hasChevron={false}
      button={{
        label: t('@laraloop.shell.color_mode'),
        tooltip: t('@laraloop.shell.color_mode'),
        icon: <Icon icon="laraloop:color-mode" />,
        isIconOnly: true,
        variant: 'ghost',
        size: 'sm',
      }}
      items={(['light', 'dark', 'system'] as const).map((value) => ({
        label: t(`@laraloop.shell.${value}_mode`),
        icon: `laraloop:mode-${value}`,
        endContent:
          mode === value ? (
            <Icon icon="laraloop:check" label={t('@laraloop.shell.selected')} />
          ) : undefined,
        onClick: () => onChange(value),
      }))}
    />
  );
}
