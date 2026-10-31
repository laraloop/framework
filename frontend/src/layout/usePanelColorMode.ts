import { useState } from 'react';

export type PanelColorMode = 'light' | 'dark' | 'system';
export function usePanelColorMode(panelKey: string) {
  const storageKey = `laraloop:${panelKey}:color-mode`;
  const [mode, setMode] = useState<PanelColorMode>(() => {
    try {
      const saved = localStorage.getItem(storageKey);
      if (saved === 'light' || saved === 'dark' || saved === 'system')
        return saved;
    } catch {
      /* Storage is optional; keep the shell usable in memory. */
    }
    return 'system';
  });
  return {
    mode,
    setMode: (value: PanelColorMode) => {
      setMode(value);
      try {
        localStorage.setItem(storageKey, value);
      } catch {
        /* The current choice still applies. */
      }
    },
  };
}
