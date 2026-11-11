import type { NavigationNode, PanelDestination } from '../navigation/types';
import type { GlobalSearchCapability } from '../search/types';
import type { NotificationCapability } from '../notifications/database/types';
import type { DetailData } from '../details/types';
import type { ActionData } from '../actions/types';
import type { ThemePanel } from '../layout/PanelThemeProvider';
export type PanelPageProps = {
  panel: ThemePanel & {
    activeNavigationKey: string | null;
    label: string;
    icon: string | null;
    switcher: PanelDestination[];
    account: { url: string } | null;
    search: GlobalSearchCapability;
    notifications: NotificationCapability | null;
    logout: { url: string; csrfToken: string } | null;
    navigation: NavigationNode[];
  };
  localization: { locale: string; messages: Record<string, string> };
};

export type PageProps = PanelPageProps & {
  resource: { key: string; label: string };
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

export type HasOneRelationData = {
  key: string;
  label: string;
  resourceKey: string;
  url: string;
  record: { key: string; title: string } | null;
  detail: DetailData | null;
  actions: ActionData[];
};
