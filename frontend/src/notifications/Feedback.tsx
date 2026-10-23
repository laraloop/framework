import { useEffect, useRef } from 'react';
import { Banner, useToast } from '@astryxdesign/core';
import { usePage } from '@inertiajs/react';
type Message = {
  message: string;
  tone: 'info' | 'success' | 'warning' | 'error';
};
export function Feedback() {
  const page = usePage();
  const flash = page.flash.laraloop as
    { toast?: Message; banner?: Message } | undefined;
  const toast = useToast();
  const shown = useRef<Message | undefined>(undefined);
  useEffect(() => {
    if (flash?.toast && shown.current !== flash.toast) {
      shown.current = flash.toast;
      toast({
        body: flash.toast.message,
        type: flash.toast.tone === 'error' ? 'error' : 'info',
      });
    }
  }, [flash, toast]);
  return flash?.banner ? (
    <Banner
      key={flash.banner.message}
      status={flash.banner.tone}
      title={flash.banner.message}
      isDismissable
    />
  ) : null;
}
