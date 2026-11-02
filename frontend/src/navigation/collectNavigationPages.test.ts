import { expect, it } from 'vitest';
import { collectNavigationPages } from './collectNavigationPages';
import type { NavigationItemData } from './types';

it('projects only pages in visual order without duplicating grouped items', () => {
  const page = (key: string): NavigationItemData => ({
    kind: 'page',
    key,
    label: key,
    icon: null,
    url: `/${key}`,
  });
  const link: NavigationItemData = { ...page('host'), kind: 'link' };
  const dashboard = page('dashboard');
  const posts = page('posts');
  const archive = page('archive');
  const comments = page('comments');
  expect(
    collectNavigationPages([
      dashboard,
      link,
      {
        kind: 'section',
        key: 'content',
        label: 'Content',
        items: [posts, link, archive],
      },
      { kind: 'section', key: 'empty', label: 'Empty', items: [] },
      comments,
    ]),
  ).toEqual([dashboard, posts, archive, comments]);
  expect(collectNavigationPages([])).toEqual([]);
});
