import type { ActionData } from '../actions/types';
export type PageProps = {
  panel: {
    key: string;
    label: string;
    navigation: { key: string; label: string; url: string }[];
  };
  resource: { key: string; label: string };
  ui: {
    yes: string;
    no: string;
    empty: string;
    resetCriteria: string;
    invalidCriteria: string;
    index: string;
    create: string;
    edit: string;
    view: string;
    save: string;
    saved: string;
    errors: string;
    moreActions: string;
    close: string;
    retry: string;
    recoverSession: string;
    loadFailed: string;
    sessionExpired: string;
    processing: string;
    selected: string;
    allSelected: string;
    excluded: string;
    excludedByPolicy: string;
    selectAllResults: string;
    clearSelection: string;
    tableActions: string;
  };
  links: { index: string };
  actions: { header: ActionData[]; bulk: ActionData[] };
};
