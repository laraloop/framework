import type { ThemePanel } from '../layout/PanelThemeProvider';
export type AuthPageProps = {
  panel: ThemePanel & { label: string };
  localization: { locale: string; messages: Record<string, string> };
  submitUrl: string;
  links: { login: string; forgotPassword: string | null };
  email: string;
  status: string | null;
  errors: Record<string, string>;
};
export type ResetPasswordPageProps = AuthPageProps & { token: string };
