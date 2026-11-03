import { plainDateFromISO, type ISODateString } from '@astryxdesign/core/utils';

function decodeValue(value: string | null): string | undefined {
  if (value === null) return undefined;
  try {
    const parsed: unknown = JSON.parse(value);
    return typeof parsed === 'string' ? parsed : undefined;
  } catch {
    return undefined;
  }
}

export function temporalFilterValue(
  value: string | null,
  type: 'date' | 'date-time',
): string | undefined {
  const parsed = decodeValue(value);
  if (parsed === undefined) return undefined;
  try {
    // Protect the picker only; PHP still owns validation and the token stays intact.
    plainDateFromISO(
      (type === 'date' ? parsed : parsed.split('T')[0]) as ISODateString,
    );
    return parsed;
  } catch {
    return undefined;
  }
}

export function dateFilterString(value: string): string {
  return decodeValue(value) ?? '';
}

export function dateTimeFilterString(value: string): string {
  return (decodeValue(value) ?? '').replace('T', ' ');
}
