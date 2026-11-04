import { Badge, Icon } from '@astryxdesign/core';
import type { BadgeVariant, IconName } from '@astryxdesign/core';
import { TextValue } from './TextValue';
export type BadgeContent = {
  text: string | null;
  variant: string;
  icon: IconName | `${string}:${string}` | null;
};
export function BadgeValue({ text, variant, icon }: BadgeContent) {
  return text === null ? (
    <TextValue text={null} />
  ) : (
    <Badge
      label={text}
      variant={variant as BadgeVariant}
      icon={icon ? <Icon icon={icon} /> : undefined}
    />
  );
}
