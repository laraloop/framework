import { Theme } from '@astryxdesign/core/theme';
import { usePage } from '@inertiajs/react';
import { createContext, useContext, useState, type ReactNode } from 'react';
import type { ThemeResolver } from '../bootstrap/theme';

export const panelColorModes = ['light', 'dark', 'system'] as const;
export type PanelColorMode = (typeof panelColorModes)[number];

export type ThemePanel = {
  key: string;
  theme: string;
  appearance?: { userKey: string; themes: string[] } | null;
};

const PanelThemeContext = createContext<{
  selectedTheme: string | null;
  saveTheme: (value: string | null) => boolean;
  mode: PanelColorMode;
  setMode: (mode: PanelColorMode) => void;
} | null>(null);

export function usePanelTheme() {
  const value = useContext(PanelThemeContext);
  if (!value)
    throw new Error('Panel theme controls require a PanelThemeProvider.');
  return value;
}

export function PanelThemeProvider({
  resolveTheme,
  children,
}: {
  resolveTheme: ThemeResolver;
  children: ReactNode;
}) {
  const { panel } = usePage<{ panel: ThemePanel }>().props;
  const [choices, setChoices] = useState<Record<string, string | null>>({});
  const modeKey = `laraloop:${panel.key}:color-mode`;
  const appearance = panel.appearance;
  const themeKey = appearance
    ? `laraloop:user:${appearance.userKey}:theme`
    : null;

  function read(key: string) {
    if (Object.hasOwn(choices, key)) return choices[key];
    try {
      return localStorage.getItem(key);
    } catch {
      return null;
    }
  }
  function write(key: string, value: string | null) {
    try {
      if (value === null) localStorage.removeItem(key);
      else localStorage.setItem(key, value);
    } catch {
      // The current React session still retains the choice when storage is blocked.
    }
    setChoices((current) => ({ ...current, [key]: value }));
  }

  const saved = themeKey ? read(themeKey) : null;
  const selectedTheme =
    saved && appearance?.themes.includes(saved) ? saved : null;
  const storedMode = read(modeKey);
  const mode =
    storedMode === 'dark' || storedMode === 'light' ? storedMode : 'system';

  function saveTheme(value: string | null) {
    if (!themeKey || (value !== null && !appearance?.themes.includes(value)))
      return false;
    write(themeKey, value);
    return true;
  }

  return (
    <Theme theme={resolveTheme(selectedTheme ?? panel.theme)} mode={mode}>
      <PanelThemeContext
        value={{
          selectedTheme,
          saveTheme,
          mode,
          setMode: (value) => write(modeKey, value),
        }}
      >
        {children}
      </PanelThemeContext>
    </Theme>
  );
}
