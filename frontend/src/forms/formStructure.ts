import type { FormNode, FormFieldNode } from './types';

export function formGroups(schema: FormNode[], path = 'form', startIndex = 0) {
  const groups: { path: string; node: Exclude<FormNode, FormFieldNode> }[] = [];
  let fields: FormFieldNode[] = [];
  schema.forEach((node, index) => {
    if (node.kind === 'field') {
      if (!fields.length) {
        fields = [];
        groups.push({
          path: `${path}.${index + startIndex}`,
          node: { kind: 'form-layout', direction: 'vertical', schema: fields },
        });
      }
      fields.push(node);
    } else {
      fields = [];
      groups.push({ path: `${path}.${index + startIndex}`, node });
    }
  });
  return groups;
}

export function firstFormError(
  schema: FormNode[],
  errors: Record<string, string>,
  path = 'form',
  tab?: { group: string; key: string },
): { name: string; tab?: { group: string; key: string } } | undefined {
  for (const [index, node] of schema.entries()) {
    const location = `${path}.${index}`;
    if (node.kind === 'field') {
      if (errors[node.name]) return { name: node.name, tab };
    } else if (node.kind === 'tabs') {
      for (const [position, child] of node.schema.entries()) {
        const error = firstFormError(
          child.schema,
          errors,
          `${location}.${position}`,
          { group: location, key: child.key },
        );
        if (error) return error;
      }
    } else {
      const error = firstFormError(node.schema, errors, location, tab);
      if (error) return error;
    }
  }
}
