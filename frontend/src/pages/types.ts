import type { ActionData } from '../actions/types';
export type PageProps = {
  panel: {
    key: string;
    label: string;
    logout: { url: string; csrfToken: string } | null;
    navigation: {
      key: string;
      label: string;
      icon: string | null;
      url: string;
    }[];
  };
  resource: { key: string; label: string };
  localization: { locale: string; messages: Record<string, string> };
  links: { index: string; back?: { label: string; url: string } };
  actions: { header: ActionData[]; bulk: ActionData[] };
};

export type RecordPageProps = PageProps & {
  recordKey: string;
  recordNavigation: {
    items: { key: string; label: string; url: string }[];
    activeKey: string;
  };
};
