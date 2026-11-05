import { useEffect, useState } from 'react';

// Schedule only the count; the Feed owns its request and initial read.
export function useNotificationPolling({
  halted,
  busy,
  refreshCount,
  pauseCount,
  resumeCount,
}: {
  halted: boolean;
  busy: boolean;
  refreshCount: () => Promise<void>;
  pauseCount: () => void;
  resumeCount: () => Promise<void>;
}) {
  const [visible, setVisible] = useState(
    () => document.visibilityState !== 'hidden',
  );
  useEffect(() => {
    const changed = () => {
      const shown = document.visibilityState !== 'hidden';
      setVisible(shown);
      if (shown) {
        if (!halted) void resumeCount();
      } else {
        pauseCount();
      }
    };
    document.addEventListener('visibilitychange', changed);
    return () => document.removeEventListener('visibilitychange', changed);
  }, [resumeCount, pauseCount, halted]);

  useEffect(() => {
    if (!visible || halted || busy) return;
    const timer = window.setTimeout(() => void refreshCount(), 30_000);
    return () => window.clearTimeout(timer);
  }, [visible, halted, busy, refreshCount]);
}
