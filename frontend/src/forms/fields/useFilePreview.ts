import { useEffect, useState } from 'react';

export function useFilePreview(file: File | null) {
  const [preview, setPreview] = useState<{ file: File; url: string } | null>(
    null,
  );
  useEffect(() => {
    if (!file) return;
    const url = URL.createObjectURL(file);
    // Publish the browser-owned preview on the next frame; abandoned choices never render.
    const frame = requestAnimationFrame(() => setPreview({ file, url }));
    return () => {
      cancelAnimationFrame(frame);
      URL.revokeObjectURL(url);
    };
  }, [file]);
  return preview?.file === file ? preview.url : undefined;
}
