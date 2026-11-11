import { RadioList, RadioListItem } from '@astryxdesign/core';
import { useTranslator } from '@astryxdesign/core/i18n';
import {
  usePanelTheme,
  panelColorModes,
  type PanelColorMode,
} from '../../layout/PanelThemeProvider';

export function AccountColorMode() {
  const t = useTranslator();
  const colorMode = usePanelTheme();
  return (
    <RadioList
      label={t('@laraloop.account.color_mode')}
      description={t('@laraloop.account.color_mode_description')}
      orientation="horizontal"
      value={colorMode.mode}
      onChange={(value) => colorMode.setMode(value as PanelColorMode)}
    >
      {panelColorModes.map((value) => (
        <RadioListItem
          key={value}
          value={value}
          label={t(`@laraloop.shell.${value}_mode`)}
        />
      ))}
    </RadioList>
  );
}
