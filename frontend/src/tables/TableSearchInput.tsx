import { useState } from 'react';
import { TextInput } from '@astryxdesign/core';

export function TableSearchInput({
  value,
  label,
  width,
  disabled,
  onApply,
}: {
  value: string;
  label: string;
  width: number | string;
  disabled: boolean;
  onApply: (value: string) => void;
}) {
  const [draft, setDraft] = useState({ source: value, value });
  const current = draft.source === value ? draft.value : value;
  if (draft.source !== value) setDraft({ source: value, value });
  return (
    <TextInput
      label={label}
      isLabelHidden
      placeholder={label}
      startIcon="search"
      size="sm"
      width={width}
      value={current}
      isDisabled={disabled}
      hasClear
      onChange={(next) => {
        setDraft({ source: value, value: next });
        if (!next) onApply('');
      }}
      onKeyDown={(event) => {
        if (event.key === 'Enter') {
          event.preventDefault();
          onApply(current);
        }
      }}
    />
  );
}
