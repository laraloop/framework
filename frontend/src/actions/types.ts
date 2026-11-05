import type { IconName } from '@astryxdesign/core';
import type { FormData, FieldValue } from '../forms/types';
export type ActionData = {
  key: string;
  label: string;
  icon: IconName | `${string}:${string}` | null;
  iconOnly: boolean;
  primary: boolean;
  placement: { desktop: 'inline' | 'menu'; mobile: 'inline' | 'menu' };
  destructive: boolean;
  disabled: boolean;
  denial: string | null;
  target: 'record' | 'bulk' | 'standalone';
  recordKey?: string;
  behavior:
    | {
        kind: 'record-picker';
        candidatesUrl: string;
        submitUrl: string;
        dialog: ActionDialogData;
      }
    | { kind: 'link'; url: string; visit: 'inertia' | 'document' }
    | {
        kind: 'resource-form';
        formUrl: string;
        presentation: 'dialog' | 'panel';
      }
    | {
        kind: 'resource-detail';
        detailUrl: string;
        presentation: 'dialog' | 'panel';
      }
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
      };
    }
  | { page: 'detail' | 'edit' };
export type BulkSelection =
  { mode: 'ids'; ids: string[] } | { mode: 'all'; excluded: string[] };
export type ActionTarget =
  | { kind: 'record'; recordKey: string }
  | { kind: 'bulk'; selection: BulkSelection }
  | { kind: 'standalone' };
export type ActionInvocation = { target: ActionTarget; origin: ActionOrigin };
export type ActionSubmission = ActionInvocation & {
  data: Record<string, FieldValue>;
};
export type ActionDialogData = NonNullable<
  Extract<ActionData['behavior'], { kind: 'command' }>['dialog']
>;
export type ActionFormData = {
  key: string;
  excludedCount: number;
} & (
  | { form: FormData; dialog: ActionDialogData }
  | { form: null; dialog: ActionDialogData | null }
);
export type ActiveAction = {
  action: ActionData & {
    behavior: Extract<ActionData['behavior'], { kind: 'command' }>;
  };
  invocation: ActionInvocation;
};

export type ActiveRecordPicker = {
  action: ActionData & {
    behavior: Extract<ActionData['behavior'], { kind: 'record-picker' }>;
  };
  invocation: ActionInvocation;
};

export type ActiveInteraction =
  | { kind: 'record-picker'; context: ActiveRecordPicker }
  | { kind: 'command'; context: ActiveAction }
  | {
      kind: 'resource-form';
      action: ActionData & {
        behavior: Extract<ActionData['behavior'], { kind: 'resource-form' }>;
      };
    }
  | {
      kind: 'resource-detail';
      action: ActionData & {
        behavior: Extract<ActionData['behavior'], { kind: 'resource-detail' }>;
      };
    };
