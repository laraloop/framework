import { defineTheme, type DefineThemeInput } from '@astryxdesign/core/theme';
import { neutralTheme } from '@astryxdesign/theme-neutral/built';
import { Plus, Eye, Pencil, Trash2, RotateCcw, Trash } from 'lucide-react';
export type LaraloopTheme = { icons?: DefineThemeInput['icons'] };
export function createTheme(theme?: LaraloopTheme) {
  return defineTheme({
    name: 'laraloop',
    extends: neutralTheme,
    icons: {
      'laraloop:create': <Plus />,
      'laraloop:view': <Eye />,
      'laraloop:edit': <Pencil />,
      'laraloop:delete': <Trash2 />,
      'laraloop:restore': <RotateCcw />,
      'laraloop:force-delete': <Trash />,
      ...theme?.icons,
    },
  });
}
