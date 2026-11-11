import { useTranslator } from '@astryxdesign/core/i18n';
import { DropdownMenu, Icon } from '@astryxdesign/core';
import { panelColorModes, usePanelTheme } from '../PanelThemeProvider';

export function ColorModeMenu() {
  const { mode, setMode } = usePanelTheme();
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
      }}
      items={panelColorModes.map((value) => ({
        label: t(`@laraloop.shell.${value}_mode`),
        icon: `laraloop:mode-${value}`,
        endContent:
          mode === value ? (
            <Icon icon="laraloop:check" label={t('@laraloop.shell.selected')} />
          ) : undefined,
        onClick: () => setMode(value),
      }))}
    />
  );
}
