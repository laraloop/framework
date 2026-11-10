import {
  defineTheme,
  isDefinedTheme,
  type DefinedTheme,
  type DefineThemeInput,
} from '@astryxdesign/core/theme';
import {
  neutralTheme,
  petrolTheme,
  sageTheme,
  sandTheme,
  indigoTheme,
  plumTheme,
  terracottaTheme,
} from '../themes';
import {
  Search,
  Table2,
  ArrowLeft,
  Bell,
  Check,
  CheckCheck,
  X,
  Ellipsis,
  SunMoon,
  Sun,
  Moon,
  Monitor,
  CircleUserRound,
  LogOut,
  LayoutDashboard,
  LayoutPanelLeft,
  ExternalLink,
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
export type LaraloopTheme = {
  icons?: DefineThemeInput['icons'];
  presets?: Record<string, DefinedTheme>;
};
export type ThemeResolver = (key: string) => DefinedTheme;

const includedThemes: Record<string, DefinedTheme> = {
  'laraloop:neutral': neutralTheme,
  'laraloop:petrol': petrolTheme,
  'laraloop:sage': sageTheme,
  'laraloop:sand': sandTheme,
  'laraloop:indigo': indigoTheme,
  'laraloop:plum': plumTheme,
  'laraloop:terracotta': terracottaTheme,
};
const defaultIcons = {
  'laraloop:search': <Search />,
  'laraloop:table-2': <Table2 />,
  'laraloop:notifications': <Bell />,
  'laraloop:check': <Check />,
  'laraloop:read-all': <CheckCheck />,
  'laraloop:close': <X />,
  'laraloop:back': <ArrowLeft />,
  'laraloop:more': <Ellipsis />,
  'laraloop:color-mode': <SunMoon />,
  'laraloop:mode-light': <Sun />,
  'laraloop:mode-dark': <Moon />,
  'laraloop:mode-system': <Monitor />,
  'laraloop:account': <CircleUserRound />,
  'laraloop:logout': <LogOut />,
  'laraloop:dashboard': <LayoutDashboard />,
  'laraloop:layout-panel-left': <LayoutPanelLeft />,
  'laraloop:external-link': <ExternalLink />,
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
};

export function createThemes(options: LaraloopTheme = {}): ThemeResolver {
  const catalog = new Map(Object.entries(includedThemes));
  const names = new Map(
    Object.values(includedThemes).map((theme) => [theme.name, theme]),
  );
  for (const [key, theme] of Object.entries(options.presets ?? {})) {
    if (key.startsWith('laraloop:')) {
      throw new Error(`Reserved Laraloop theme key: ${key}`);
    }
    if (!isDefinedTheme(theme) || theme.__built !== true) {
      throw new Error(`Theme ${key} must be a compiled Astryx theme.`);
    }
    const existing = names.get(theme.name);
    if (existing && existing !== theme) {
      throw new Error(`Conflicting Astryx theme CSS name: ${theme.name}`);
    }
    names.set(theme.name, theme);
    catalog.set(key, theme);
  }

  // Each bootstrap owns its composed definitions; shared imports stay immutable.
  const resolved = new Map<string, DefinedTheme>();
  for (const [key, theme] of catalog) {
    const missing = Object.fromEntries(
      Object.entries(defaultIcons).filter(
        ([name]) => !Object.hasOwn(theme.icons ?? {}, name),
      ),
    );
    const composed = defineTheme({
      name: theme.name,
      extends: theme,
      icons: { ...missing, ...options.icons },
    });
    // Icon-only composition changes no tokens, components or CSS selectors.
    // defineTheme preserves native icon factories/variants through inheritance,
    // but does not carry __built. Keep the compiled base's marker to avoid
    // runtime CSS reinjection; this helper must never add visual overrides.
    resolved.set(key, { ...composed, __built: true });
  }
  return (key) => {
    const theme = resolved.get(key);
    if (!theme) throw new Error(`Unknown Laraloop theme: ${key}`);
    return theme;
  };
}
