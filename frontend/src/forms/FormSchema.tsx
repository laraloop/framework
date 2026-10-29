import {
  Card,
  Section,
  FormLayout,
  Grid,
  Heading,
  StatusDot,
  Tab,
  TabList,
  Text,
  VStack,
} from '@astryxdesign/core';
import { FormFields } from './FormFields';
import { firstFormError, formGroups } from './formStructure';
import type { useFormLayout } from './useFormLayout';
import type { FieldValue, FormNode } from './types';

type Props = {
  schema: FormNode[];
  values: Record<string, FieldValue>;
  errors: Record<string, string>;
  onChange: (name: string, value: FieldValue) => void;
  processing: boolean;
  layout: Omit<ReturnType<typeof useFormLayout>, 'formRef'>;
  errorLabel: string;
  tabsLabel: string;
};
type Position = {
  path: string;
  level: 2 | 3 | 4 | 5 | 6;
};
export function FormSchema(props: Props) {
  return <FormNodes {...props} path="form" level={2} />;
}
function FormNodes({ schema, path, ...props }: Props & Position) {
  return (
    <VStack gap={4}>
      {formGroups(schema, path).map(({ node, path: location }) => (
        <FormNodeView key={location} {...props} node={node} path={location} />
      ))}
    </VStack>
  );
}
function FormNodeView({
  node,
  path,
  level,
  ...props
}: Omit<Props, 'schema'> & Position & { node: FormNode }) {
  if (node.kind === 'field') return <FormFields fields={[node]} {...props} />;
  if (node.kind === 'form-layout') {
    const content = (
      <FormLayout direction={node.direction}>
        {node.schema.map((child, index) => (
          <FormNodeView
            key={index}
            {...props}
            node={child}
            path={`${path}.${index}`}
            level={level}
          />
        ))}
      </FormLayout>
    );
    return content;
  }
  if (node.kind === 'grid') {
    const content = (
      <Grid columns={node.columns} align={node.align} gap={4}>
        {node.schema.map((child, index) => (
          <FormNodeView
            key={index}
            {...props}
            node={child}
            path={`${path}.${index}`}
            level={level}
          />
        ))}
      </Grid>
    );
    return content;
  }
  if (node.kind === 'section' || node.kind === 'card') {
    const Surface = node.kind === 'card' ? Card : Section;
    return (
      <Surface>
        <VStack gap={4}>
          {(node.label !== null || node.description !== null) && (
            <VStack gap={1}>
              {node.label !== null && (
                <Heading level={level}>{node.label}</Heading>
              )}
              {node.description !== null && (
                <Text color="secondary">{node.description}</Text>
              )}
            </VStack>
          )}
          <FormNodes
            {...props}
            schema={node.schema}
            path={path}
            level={Math.min(6, level + 1) as typeof level}
          />
        </VStack>
      </Surface>
    );
  }
  const selected = props.layout.selectedTab(path, node.schema);
  return (
    <VStack gap={4}>
      {node.schema.map((tab, index) => {
        const id = `${props.layout.id}-${path}-${index}`;
        return (
          <div
            key={tab.key}
            id={`${id}-panel`}
            role="tabpanel"
            aria-labelledby={`${id}-tab`}
            hidden={selected !== tab.key}
          >
            <FormNodes
              {...props}
              schema={tab.schema}
              path={`${path}.${index}`}
              level={level}
            />
          </div>
        );
      })}
    </VStack>
  );
}

export function FormTabs(props: Props) {
  const index = props.schema.findIndex((node) => node.kind === 'tabs');
  const node = props.schema[index];
  if (!node || node.kind !== 'tabs') return null;
  const path = `form.${index}`;
  const selected = props.layout.selectedTab(path, node.schema);
  return (
    <TabList
      role="tablist"
      aria-label={props.tabsLabel}
      value={selected ?? ''}
      onChange={(key) => props.layout.selectTab(path, key)}
    >
      {node.schema.map((tab, index) => {
        const hasError = !!firstFormError(tab.schema, props.errors);
        const id = `${props.layout.id}-${path}-${index}`;
        return (
          <Tab
            key={tab.key}
            id={`${id}-tab`}
            value={tab.key}
            panelId={`${id}-panel`}
            label={tab.label}
            aria-label={
              hasError ? `${tab.label}: ${props.errorLabel}` : tab.label
            }
            endContent={
              hasError ? (
                <StatusDot
                  variant="error"
                  label={props.errorLabel}
                  tooltip={props.errorLabel}
                />
              ) : undefined
            }
          />
        );
      })}
    </TabList>
  );
}
