import { useEffect, useId, useRef, useState } from 'react';
import { firstFormError } from './formStructure';
import type { FormNode, FormTabNode } from './types';

export function useFormLayout(schema: FormNode[]) {
  const id = useId();
  const formRef = useRef<HTMLFormElement>(null);
  const [activeTabs, setActiveTabs] = useState<Record<string, string>>({});
  const [focusRequest, setFocusRequest] = useState<object | null>(null);
  const selectTab = (group: string, key: string) =>
    setActiveTabs((current) => ({ ...current, [group]: key }));
  const selectedTab = (group: string, tabs: FormTabNode[]) =>
    tabs.some((tab) => tab.key === activeTabs[group])
      ? activeTabs[group]
      : tabs[0]?.key;
  const revealErrors = (errors: Record<string, string>) => {
    const first = firstFormError(schema, errors);
    if (!first) return;
    if (first.tab) selectTab(first.tab.group, first.tab.key);
    setFocusRequest({});
  };
  useEffect(() => {
    if (!focusRequest) return;
    const frame = requestAnimationFrame(() => {
      // Mounted inactive panels must never receive the error focus.
      const control = Array.from(
        formRef.current?.querySelectorAll<HTMLElement>(
          '[aria-invalid="true"]',
        ) ?? [],
      ).find(
        (candidate) =>
          !candidate.closest('[hidden]') &&
          candidate.getClientRects().length > 0,
      );
      control?.focus();
    });
    return () => cancelAnimationFrame(frame);
  }, [focusRequest]);
  return { id, formRef, selectedTab, selectTab, revealErrors };
}
