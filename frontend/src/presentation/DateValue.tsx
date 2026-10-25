import { TextValue } from './TextValue';
export type DateContent = { text: string | null; datetime: string | null };
export function DateValue({ text, datetime }: DateContent) {
  return datetime ? (
    <time dateTime={datetime}>{text ?? '—'}</time>
  ) : (
    <TextValue text={text} />
  );
}
