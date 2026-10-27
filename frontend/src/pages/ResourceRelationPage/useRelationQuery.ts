import { useState } from 'react';
import { router } from '@inertiajs/react';
import { relationQueryParameters } from './relationQueryParameters';
import type { RelationQueryData, RelationQueryChange } from './types';
export function useRelationQuery(url: string, query: RelationQueryData) {
  const [navigating, setNavigating] = useState(false);
  const visit = (change: RelationQueryChange) => {
    if (navigating) return;
    const parameters = relationQueryParameters(query, change);
    router.get(url, parameters, {
      preserveState: true,
      preserveScroll: true,
      onStart: () => setNavigating(true),
      onFinish: () => setNavigating(false),
    });
  };
  return { navigating, visit };
}
