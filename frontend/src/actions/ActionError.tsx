import { Banner } from '@astryxdesign/core';

export function ActionError({ message }: { message: string | null }) {
  return message !== null ? <Banner status="error" title={message} /> : null;
}
