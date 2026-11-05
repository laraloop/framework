import { useOverlayPresentation } from '../layout/useOverlayPresentation';
import { useTranslator } from '@astryxdesign/core/i18n';
import { useId, useRef, useState } from 'react';
import {
  BottomSheet,
  CheckboxInput,
  HStack,
  Heading,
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
import type { TableView, TableDensity } from './useTableView';

export function TableViewOptions({
  view,
  panelOpen = false,
}: {
  view: TableView;
  panelOpen?: boolean;
}) {
  const t = useTranslator();
  const isSheet = useOverlayPresentation() === 'bottom-sheet';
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
        aria-label={t('@laraloop.table.view_options')}
        value={section}
        onChange={setSection}
      >
        <Tab
          value="columns"
          label={t('@laraloop.table.columns')}
          panelId={`${id}-columns`}
        />
        <Tab
          value="density"
          label={t('@laraloop.table.density')}
          panelId={`${id}-density`}
        />
        <Tab
          value="sticky"
          label={t('@laraloop.table.sticky_columns')}
          panelId={`${id}-sticky`}
        />
      </TabList>
      <VStack
        gap={2}
        role="tabpanel"
        id={`${id}-${section}`}
        aria-label={
          section === 'columns'
            ? t('@laraloop.table.columns')
            : section === 'density'
              ? t('@laraloop.table.density')
              : t('@laraloop.table.sticky_columns')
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
                  label={t('@laraloop.table.move_up', { column: column.label })}
                  icon={<Icon icon="arrowUp" />}
                  variant="ghost"
                  size="sm"
                  isDisabled={index <= 0}
                  onClick={() => view.move(column.key, -1)}
                />
                <IconButton
                  label={t('@laraloop.table.move_down', {
                    column: column.label,
                  })}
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
            label={t('@laraloop.table.density')}
            isLabelHidden
            value={view.density}
            onChange={(value) => view.setDensity(value as TableDensity)}
          >
            {(['compact', 'balanced', 'spacious'] as const).map((value) => (
              <RadioListItem
                key={value}
                value={value}
                label={t(`@laraloop.table.${value}`)}
              />
            ))}
          </RadioList>
        )}
        {section === 'sticky' && (
          <>
            <CheckboxInput
              label={t('@laraloop.table.start_column')}
              value={view.edges.startKeys.length > 0}
              isDisabled={view.compact}
              disabledMessage={t('@laraloop.table.sticky_unavailable')}
              onChange={view.setStart}
            />
            <CheckboxInput
              label={t('@laraloop.table.end_column')}
              value={!panelOpen && view.edges.endKeys.length > 0}
              isDisabled={panelOpen || !view.actions}
              disabledMessage={t('@laraloop.table.sticky_unavailable')}
              onChange={view.setEnd}
            />
          </>
        )}
      </VStack>
    </VStack>
  );
  const button = (
    <IconButton
      ref={trigger}
      label={t('@laraloop.table.view_options')}
      variant="ghost"
      icon={<Icon icon="laraloop:view-options" />}
      tooltip={t('@laraloop.table.view_options')}
      size="sm"
      onClick={isSheet ? () => setOpen(true) : undefined}
    />
  );
  return isSheet ? (
    <>
      {button}
      <BottomSheet
        label={t('@laraloop.table.view_options')}
        isOpen={open}
        onOpenChange={setOpen}
        finalFocusRef={trigger}
        height="hug"
        padding={4}
      >
        <VStack gap={4} paddingBlockStart={6}>
          <HStack gap={2} vAlign="center">
            <StackItem size="fill">
              <Heading level={3}>{t('@laraloop.table.view_options')}</Heading>
            </StackItem>
            <IconButton
              label={t('@laraloop.close')}
              tooltip={t('@laraloop.close')}
              icon={<Icon icon="close" />}
              variant="ghost"
              size="sm"
              onClick={() => setOpen(false)}
            />
          </HStack>
          {content}
        </VStack>
      </BottomSheet>
    </>
  ) : (
    <Popover
      label={t('@laraloop.table.view_options')}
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
