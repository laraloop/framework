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
  };
  links: { index: string; create?: string; view?: string; edit?: string };
};
