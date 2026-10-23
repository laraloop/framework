import { SegmentedControl, SegmentedControlItem } from '@astryxdesign/core';
import type { FilterEditorProps } from '@laraloop/core';
export type SegmentedSelectOptions = {
    label: string;
    options: readonly { value: string; label: string }[];
};
export function readValue(value: string | null): string | null {
    if (value === null) return null;
    try {
        const decoded: unknown = JSON.parse(value);
        return typeof decoded === 'string' ? decoded : null;
    } catch {
        return null;
    }
}
export function SegmentedSelectEditor({
    value,
    onChange,
    isDisabled,
    props,
}: FilterEditorProps<SegmentedSelectOptions>) {
    return (
        <SegmentedControl
            label={props.label}
            value={readValue(value) ?? ''}
            onChange={(next) => onChange(JSON.stringify(next))}
            isDisabled={isDisabled}
        >
            {props.options.map((option) => (
                <SegmentedControlItem
                    key={option.value}
                    value={option.value}
                    label={option.label}
                />
            ))}
        </SegmentedControl>
    );
}
