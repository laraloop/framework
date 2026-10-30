import type { ActionData } from './types';

/** PHP resolves defaults; viewport chooses only which explicit position to use. */
export function splitActions(actions: ActionData[], isMobile: boolean) {
  const viewport = isMobile ? 'mobile' : 'desktop';
  return {
    inline: actions.filter((action) => action.placement[viewport] === 'inline'),
    menu: actions.filter((action) => action.placement[viewport] === 'menu'),
  };
}
