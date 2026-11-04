import { Link } from '@astryxdesign/core';
import { TextValue } from './TextValue';
export type LinkContent = { text: string | null; url: string | null };
export type LinkProps = { openInNewTab: boolean };
export function LinkValue({
  text,
  url,
  openInNewTab,
}: LinkContent & LinkProps) {
  if (text === null || text === '') return <TextValue text={null} />;
  return url === null ? (
    <TextValue text={text} />
  ) : (
    <Link href={url} isExternalLink={openInNewTab}>
      {text}
    </Link>
  );
}
