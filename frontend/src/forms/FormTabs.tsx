import { StatusDot, Tab, TabList } from '@astryxdesign/core';
import { firstFormError } from './formStructure';
import type { FormSchemaProps } from './FormSchema';

export function FormTabs(props: FormSchemaProps) {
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
