import { describe, expect, it } from 'vitest';
import {
  temporalFilterValue,
  dateFilterString,
  dateTimeFilterString,
} from './temporalFilterValue';

describe('temporal custom values', () => {
  it('safely ignores malformed or unexpected JSON for both pickers', () => {
    for (const type of ['date', 'date-time'] as const) {
      for (const value of [
        null,
        '{',
        '',
        'null',
        'true',
        '123',
        '[]',
        '{}',
        '"not a date"',
      ]) {
        expect(temporalFilterValue(value, type)).toBeUndefined();
      }
    }
    expect(dateFilterString('{')).toBe('');
    expect(dateTimeFilterString('[]')).toBe('');
  });
  it('protects the picker from invalid calendars without rewriting the token', () => {
    for (const day of ['2026-02-30', '2026-13-01', '0000-01-01']) {
      expect(temporalFilterValue(JSON.stringify(day), 'date')).toBeUndefined();
      expect(
        temporalFilterValue(JSON.stringify(`${day}T10:07:45`), 'date-time'),
      ).toBeUndefined();
      expect(dateFilterString(JSON.stringify(day))).toBe(day);
      expect(dateTimeFilterString(JSON.stringify(`${day}T10:07:45`))).toBe(
        `${day} 10:07:45`,
      );
    }
    expect(temporalFilterValue('"2024-02-29"', 'date')).toBe('2024-02-29');
    for (const value of ['2024-02-29T10:07:45', '2026-11-03T10:07']) {
      expect(temporalFilterValue(JSON.stringify(value), 'date-time')).toBe(
        value,
      );
    }
  });
  it('rejects a date-time suffix for Date while retaining it for DateTime and the token', () => {
    const value = '2026-11-03T10:07:45';
    expect(temporalFilterValue(JSON.stringify(value), 'date')).toBeUndefined();
    expect(temporalFilterValue(JSON.stringify(value), 'date-time')).toBe(value);
    expect(dateFilterString(JSON.stringify(value))).toBe(value);
    expect(dateTimeFilterString(JSON.stringify(value))).toBe(
      '2026-11-03 10:07:45',
    );
  });
  it('keeps canonical calendar tokens independent of the browser timezone', () => {
    expect(dateFilterString('"2026-11-03"')).toBe('2026-11-03');
    expect(dateTimeFilterString('"2026-11-03T00:07:45"')).toBe(
      '2026-11-03 00:07:45',
    );
  });
});
