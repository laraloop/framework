export type NavigationItemData = {
  kind: 'page' | 'link';
  key: string;
  label: string;
  icon: string | null;
  url: string;
};

export type NavigationSectionData = {
  kind: 'section';
  key: string;
  label: string;
  items: NavigationItemData[];
};

export type NavigationNode = NavigationItemData | NavigationSectionData;

export type PanelDestination = {
  key: string;
  label: string;
  icon: string | null;
  url: string | null;
};
