import { useId, useRef, useState } from 'react';
import {
  BottomSheet,
  Button,
  CheckboxInput,
  HStack,
  Icon,
  IconButton,
  Popover,
  RadioList,
  RadioListItem,
  StackItem,
  Tab,
  TabList,
  VStack,
} from '@astryxdesign/core';
import type { PageProps } from '../pages/types';
import type { TableView, TableDensity } from './useTableView';

export function TableViewOptions({
  view,
  ui,
  panelOpen = false,
}: {
  view: TableView;
  ui: PageProps['ui'];
  panelOpen?: boolean;
}) {
  const [open, setOpen] = useState(false);
  const [section, setSection] = useState('columns');
  const id = useId();
  const trigger = useRef<HTMLButtonElement>(null);
  const keys = view.settings.activeColumnKeys;
  const options = [
    ...keys.flatMap((key) =>
      view.options.filter((option) => option.key === key),
    ),
    ...view.options.filter((option) => !keys.includes(option.key)),
  ];
  const content = (
    <VStack gap={4}>
      <TabList
        role="tablist"
        aria-label={ui.viewOptions}
        value={section}
        onChange={setSection}
      >
        <Tab value="columns" label={ui.columns} panelId={`${id}-columns`} />
        <Tab value="density" label={ui.density} panelId={`${id}-density`} />
        <Tab value="sticky" label={ui.stickyColumns} panelId={`${id}-sticky`} />
      </TabList>
      <VStack
        gap={2}
        role="tabpanel"
        id={`${id}-${section}`}
        aria-label={
          section === 'columns'
            ? ui.columns
            : section === 'density'
              ? ui.density
              : ui.stickyColumns
        }
      >
        {section === 'columns' &&
          options.map((column) => {
            const index = keys.indexOf(column.key);
            return (
              <HStack key={column.key} gap={2} vAlign="center">
                <StackItem size="fill">
                  <CheckboxInput
                    label={column.label}
                    value={index !== -1}
                    isDisabled={!view.settings.isColumnToggleable(column.key)}
                    onChange={() => view.settings.toggleColumn(column.key)}
                  />
                </StackItem>
                <IconButton
                  label={ui.moveUp.replace(':column', column.label)}
                  icon={<Icon icon="arrowUp" />}
                  variant="ghost"
                  size="sm"
                  isDisabled={index <= 0}
                  onClick={() => view.move(column.key, -1)}
                />
                <IconButton
                  label={ui.moveDown.replace(':column', column.label)}
                  icon={<Icon icon="arrowDown" />}
                  variant="ghost"
                  size="sm"
                  isDisabled={index < 0 || index === keys.length - 1}
                  onClick={() => view.move(column.key, 1)}
                />
              </HStack>
            );
          })}
        {section === 'density' && (
          <RadioList
            label={ui.density}
            isLabelHidden
            value={view.density}
            onChange={(value) => view.setDensity(value as TableDensity)}
          >
            {(['compact', 'balanced', 'spacious'] as const).map((value) => (
              <RadioListItem key={value} value={value} label={ui[value]} />
            ))}
          </RadioList>
        )}
        {section === 'sticky' && (
          <>
            <CheckboxInput
              label={ui.startColumn}
              value={view.edges.startKeys.length > 0}
              isDisabled={view.compact}
              disabledMessage={ui.stickyUnavailable}
              onChange={view.setStart}
            />
            <CheckboxInput
              label={ui.endColumn}
              value={!panelOpen && view.edges.endKeys.length > 0}
              isDisabled={panelOpen || !view.actions}
              disabledMessage={ui.stickyUnavailable}
              onChange={view.setEnd}
            />
          </>
        )}
      </VStack>
    </VStack>
  );
  const button = (
    <Button
      ref={trigger}
      label={ui.viewOptions}
      variant="ghost"
      icon={<Icon icon="laraloop:view-options" />}
      isIconOnly
      tooltip={ui.viewOptions}
      size="sm"
      onClick={view.compact ? () => setOpen(true) : undefined}
    />
  );
  return view.compact ? (
    <>
      {button}
      <BottomSheet
        label={ui.viewOptions}
        isOpen={open}
        onOpenChange={setOpen}
        finalFocusRef={trigger}
        height="tall"
        padding={4}
      >
        <VStack gap={4} paddingBlockStart={6}>
          {content}
          <Button
            label={ui.close}
            variant="secondary"
            onClick={() => setOpen(false)}
          />
        </VStack>
      </BottomSheet>
    </>
  ) : (
    <Popover
      label={ui.viewOptions}
      content={content}
      isOpen={open}
      onOpenChange={setOpen}
      width={400}
      padding={4}
      alignment="end"
      hasCloseButton={false}
    >
      {button}
    </Popover>
  );
}
