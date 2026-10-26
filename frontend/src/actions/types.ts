import type { IconName } from '@astryxdesign/core';
import type { FormData, FieldValue } from '../forms/types';
export type ActionData = {
  key: string;
  label: string;
  icon: IconName | `${string}:${string}` | null;
  iconOnly: boolean;
  primary: boolean;
  destructive: boolean;
  disabled: boolean;
  denial: string | null;
  target: 'record' | 'bulk' | 'standalone';
  recordKey?: string;
  behavior:
    | { kind: 'link'; url: string; visit: 'inertia' | 'document' }
    | {
        kind: 'command';
        formUrl: string | null;
        submitUrl: string;
        dialog: null | {
          title: string;
          description: string;
          confirmLabel: string;
          cancelLabel: string;
        };
      };
};
export type ActionOrigin =
  | {
      page: 'index';
      query: {
        filters: string;
        sort: string | null;
        page: number;
        per_page?: number;
        selection?: string;
      };
    }
  | { page: 'detail' | 'edit' };
export type BulkSelection =
  | { mode: 'ids'; ids: string[] }
  | { mode: 'all'; included: string[]; excluded: string[] };
export type ActionTarget =
  | { kind: 'record'; recordKey: string }
  | { kind: 'bulk'; selection: BulkSelection }
  | { kind: 'standalone' };
export type ActionInvocation = { target: ActionTarget; origin: ActionOrigin };
export type ActionSubmission = ActionInvocation & {
  data: Record<string, FieldValue>;
};
export type ActionFormData = {
  key: string;
  form: FormData;
  excludedCount: number;
};
export type ActiveAction = {
  action: ActionData & {
    behavior: Extract<ActionData['behavior'], { kind: 'command' }>;
  };
  invocation: ActionInvocation;
};
