'use client';

import { useEffect } from 'react';

export function PrismLoader() {
  useEffect(() => {
    // @ts-expect-error Prism global
    if (typeof Prism !== 'undefined') {
      // @ts-expect-error Prism global
      Prism.highlightAll();
    }
  }, []);

  return (
    <script
      src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js"
      async
      onLoad={() => {
        // @ts-expect-error Prism global
        if (typeof Prism !== 'undefined') {
          // @ts-expect-error Prism global
          Prism.highlightAll();
        }
      }}
    />
  );
}
