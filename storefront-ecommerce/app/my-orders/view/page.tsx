import { Suspense } from 'react';
import { OrderViewClient } from './OrderViewClient';
import { PageSkeleton } from '@/components/Skeletons';

export default function MyOrderViewPage() {
  return (
    <Suspense fallback={<PageSkeleton />}>
      <OrderViewClient />
    </Suspense>
  );
}
