import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { expect, it, vi } from 'vitest';
import { useTranslator } from '@astryxdesign/core/i18n';
import { LocalizationProvider } from './LocalizationProvider';
import { selectionSummary } from '../actions/selection';

const state = vi.hoisted(() => ({
  localization: { locale: 'it', messages: {} as Record<string, string> },
}));
vi.mock('@inertiajs/react', () => ({ usePage: () => ({ props: state }) }));
function catalog(locale: string): Record<string, string> {
  const path = fileURLToPath(
    new URL(`../../../resources/lang/${locale}/ui.php`, import.meta.url),
  );
  return JSON.parse(
    execFileSync('php', ['-r', 'echo json_encode(require $argv[1]);', path], {
      encoding: 'utf8',
    }),
  );
}
function render(
  locale: string,
  messages: Record<string, string>,
  text: (t: ReturnType<typeof useTranslator>) => string,
) {
  state.localization = { locale, messages };
  function Probe() {
    return text(useTranslator());
  }
  return renderToStaticMarkup(
    createElement(LocalizationProvider, null, createElement(Probe)),
  );
}
it('uses the real PHP templates, native Italian and ICU without an application formatter', () => {
  const messages = catalog('it');
  for (const count of [0, 1, 3]) {
    expect(
      render('it', messages, (t) =>
        t('@laraloop.selection.selected', { count }),
      ),
    ).toBe(`${count} ${count === 1 ? 'selezionato' : 'selezionati'}`);
    expect(
      render('it', messages, (t) =>
        t('@laraloop.table.advanced_filters', { count }),
      ),
    ).toBe(`${count} ${count === 1 ? 'filtro avanzato' : 'filtri avanzati'}`);
  }
  expect(
    render('it', messages, (t) =>
      t('@laraloop.table.move_up', { column: 'Titolo' }),
    ),
  ).toBe('Sposta Titolo in alto');
  expect(render('it', messages, (t) => t('@astryx.pagination.next'))).toBe(
    'Vai alla pagina successiva',
  );
  expect(render('en', catalog('en'), (t) => t('@laraloop.save'))).toBe('Save');
  expect(render('it-IT', messages, (t) => t('@astryx.pagination.next'))).toBe(
    'Vai alla pagina successiva',
  );
});
it('shares sparse core/native overrides and extension plurals in the same provider', () => {
  const messages = {
    ...catalog('it'),
    '@laraloop.save': 'Salva modifiche',
    '@astryx.pagination.next': 'Avanti demo',
    '@editor.words': '{count, plural, one {# parola} other {# parole}}',
  };
  expect(
    render(
      'it',
      messages,
      (t) =>
        `${t('@laraloop.save')} / ${t('@laraloop.cancel')} / ${t('@astryx.pagination.next')}`,
    ),
  ).toBe('Salva modifiche / Annulla / Avanti demo');
  for (const count of [0, 1, 2])
    expect(render('it', messages, (t) => t('@editor.words', { count }))).toBe(
      `${count} ${count === 1 ? 'parola' : 'parole'}`,
    );
  expect(render('it', messages, (t) => t('@missing.extension'))).toBe(
    '@missing.extension',
  );
});
it('describes explicit selection and global exclusions using the shared translator', () => {
  const messages = catalog('it');
  expect(
    render('it', messages, (t) =>
      selectionSummary({ mode: 'ids', ids: ['a', 'b'] }, t),
    ),
  ).toBe('2 selezionati');
  expect(
    render('it', messages, (t) =>
      selectionSummary({ mode: 'all', excluded: [] }, t),
    ),
  ).toBe('Tutti selezionati');
  expect(
    render('it', messages, (t) =>
      selectionSummary({ mode: 'all', excluded: ['a'] }, t),
    ),
  ).toBe('Tutti selezionati · 1 escluso');
});
