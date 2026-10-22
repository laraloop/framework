import { createContext, useContext } from 'react';
import type { Registries } from './registry';
export const RuntimeContext = createContext<Registries | null>(null);
export function useRuntime() {
  const runtime = useContext(RuntimeContext);
  if (!runtime) throw new Error('Laraloop runtime is missing.');
  return runtime;
}
