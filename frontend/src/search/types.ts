export type GlobalSearchCapability = {
  recordsUrl: string | null;
  minQueryLength: number;
};
export type GlobalSearchItem = {
  id: string;
  label: string;
  auxiliaryData: {
    group: string;
    description: string | null;
    icon: string | null;
  };
};
export type GlobalSearchResponse = { items: GlobalSearchItem[] };
