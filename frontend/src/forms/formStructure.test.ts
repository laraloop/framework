import { describe, expect, it } from 'vitest';
import { firstFormError, formGroups } from './formStructure';
import type { FormFieldNode, FormNode } from './types';
const field = (name: string): FormFieldNode => ({
  kind: 'field',
  name,
  type: 'text',
  label: name,
  props: {},
});
describe('Form composition', () => {
  const schema: FormNode[] = [
    field('before'),
    {
      kind: 'grid',
      columns: 2,
      align: 'stretch',
      schema: [
        field('cell'),
        {
          kind: 'tabs',
          key: 'post',
          schema: [
            {
              kind: 'tab',
              key: 'content',
              label: 'Content',
              schema: [
                {
                  kind: 'section',
                  key: 's',
                  label: 'Section',
                  description: null,
                  schema: [
                    {
                      kind: 'form-layout',
                      direction: 'vertical',
                      schema: [
                        {
                          kind: 'form-layout',
                          direction: 'horizontal',
                          schema: [field('title')],
                        },
                      ],
                    },
                  ],
                },
              ],
            },
            {
              kind: 'tab',
              key: 'publication',
              label: 'Publication',
              schema: [field('date')],
            },
          ],
        },
      ],
    },
  ];
  it('finds the first field in schema order and its tab through containers', () => {
    expect(
      firstFormError(schema, {
        date: 'invalid',
        title: 'required',
        _action: 'general',
      }),
    ).toEqual({ name: 'title', tab: { group: 'form.1.1', key: 'content' } });
    expect(firstFormError(schema, { date: 'invalid' })).toEqual({
      name: 'date',
      tab: { group: 'form.1.1', key: 'publication' },
    });
    expect(
      firstFormError(schema, { before: 'invalid', title: 'required' }),
    ).toEqual({ name: 'before', tab: undefined });
    expect(
      firstFormError(schema, { _action: 'general', unknown: 'invalid' }),
    ).toBeUndefined();
  });
  it('groups consecutive leaves without merging containers or grid cells', () => {
    const groups = formGroups([field('a'), field('b'), schema[1], field('c')]);
    expect(groups.map(({ node }) => node.kind)).toEqual([
      'form-layout',
      'grid',
      'form-layout',
    ]);
    expect(groups[0].node.schema).toEqual([field('a'), field('b')]);
    expect(groups.map(({ path }) => path)).toEqual([
      'form.0',
      'form.2',
      'form.3',
    ]);
    expect(formGroups([schema[1]], 'cell', 4)[0].path).toBe('cell.4');
  });
});
