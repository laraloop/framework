import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { expect, it } from 'vitest';
import { RelationListValue } from './RelationListValue';

it('renders authorized tokens as anchors and unavailable tokens without interaction or removal', () => {
  const linked = renderToStaticMarkup(
    createElement(RelationListValue, {
      items: [{ label: 'Design', url: '/tags/7' }],
    }),
  );
  expect(linked).toContain('href="/tags/7"');
  expect(linked).toContain('astryx-token');
  const plain = renderToStaticMarkup(
    createElement(RelationListValue, {
      items: [{ label: 'Record inaccessible', url: null }],
    }),
  );
  expect(plain).toContain('astryx-token');
  expect(plain).not.toMatch(/<a[ >]|<button|tabindex=/i);
  expect(linked).not.toContain('<button');
});
