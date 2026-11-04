import { Timestamp } from '@astryxdesign/core';
import type { TimestampFormat } from '@astryxdesign/core';
import { TextValue } from './TextValue';
export type TimestampContent = { datetime: string | null };
export type TimestampProps = {
  format: TimestampFormat;
  hasTooltip: boolean;
  isLive: boolean;
  autoThreshold: number;
};
export function TimestampValue({
  datetime,
  ...props
}: TimestampContent & TimestampProps) {
  return datetime === null ? (
    <TextValue text={null} />
  ) : (
    <Timestamp value={datetime} {...props} />
  );
}
