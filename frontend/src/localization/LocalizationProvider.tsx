import { useEffect, type ReactNode } from 'react';
import { usePage } from '@inertiajs/react';
import { InternationalizationProvider } from '@astryxdesign/core/i18n';
import italian from '@astryxdesign/core/locales/it-IT.generated.js';
import type { PageProps } from '../pages/types';

/** Adapts the current Inertia page to Astryx's shared localization runtime. */
export function LocalizationProvider({ children }: { children: ReactNode }) {
  const { localization } = usePage<Pick<PageProps, 'localization'>>().props;
  const { locale, messages } = localization;
  useEffect(() => {
    document.documentElement.lang = locale;
  }, [locale]);
  return (
    <InternationalizationProvider
      locale={locale}
      messages={{ it: italian }}
      overrides={{ [locale]: messages }}
    >
      {children}
    </InternationalizationProvider>
  );
}
