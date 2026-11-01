import { defineTheme, type DefineThemeInput } from '@astryxdesign/core/theme';
import { neutralTheme } from '@astryxdesign/theme-neutral/built';
import {
  LayoutDashboard,
  Plus,
  Eye,
  Pencil,
  Trash2,
  RotateCcw,
  Trash,
  ListChecks,
  Zap,
  SlidersHorizontal,
  Columns3Cog,
} from 'lucide-react';
export type LaraloopTheme = { icons?: DefineThemeInput['icons'] };
export function createTheme(theme?: LaraloopTheme) {
  return defineTheme({
    name: 'laraloop',
    extends: neutralTheme,
    icons: {
      'laraloop:dashboard': <LayoutDashboard />,
      'laraloop:list-checks': <ListChecks />,
      'laraloop:bulk': <Zap />,
      'laraloop:advanced-search': <SlidersHorizontal />,
      'laraloop:view-options': <Columns3Cog />,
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
