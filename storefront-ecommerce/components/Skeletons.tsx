function Pulse({ className }: { className: string }) {
  return <div className={`rounded-xl bg-slate-200/80 animate-pulse motion-reduce:animate-none ${className}`} />;
}

export function PageSkeleton() {
  return (
    <main className="container py-10 md:py-16" aria-busy="true" aria-label="Loading page" role="status">
      <span className="sr-only">Loading…</span>
      <div className="mx-auto max-w-6xl space-y-8">
        <div className="space-y-3">
          <Pulse className="h-4 w-32" />
          <Pulse className="h-10 w-3/4 max-w-xl" />
          <Pulse className="h-5 w-1/2 max-w-md" />
        </div>
        <CardGridSkeleton count={6} />
      </div>
    </main>
  );
}

export function DetailPageSkeleton() {
  return (
    <main className="container py-6 sm:py-8" aria-busy="true" aria-label="Loading details" role="status">
      <span className="sr-only">Loading…</span>
      <Pulse className="h-4 w-56 mb-6" />
      <div className="grid gap-8 lg:grid-cols-12">
        <div className="space-y-6 lg:col-span-7">
          <div className="space-y-2.5">
            <Pulse className="h-5 w-24" />
            <Pulse className="h-9 w-4/5" />
          </div>
          <Pulse className="mx-auto aspect-[4/5] w-full max-w-[540px] rounded-2xl" />
          <div className="nex-card space-y-3 p-6">
            <Pulse className="h-5 w-40" />
            <Pulse className="h-4 w-full" />
            <Pulse className="h-4 w-11/12" />
            <Pulse className="h-4 w-3/4" />
          </div>
        </div>
        <div className="lg:col-span-5">
          <div className="nex-card h-fit space-y-4 p-6">
            <Pulse className="h-6 w-36" />
            <Pulse className="h-10 w-32" />
            <div className="grid grid-cols-2 gap-3 pt-2">
              <Pulse className="h-11 w-full" />
              <Pulse className="h-11 w-full" />
            </div>
          </div>
        </div>
      </div>
    </main>
  );
}

export function AccountSkeleton() {
  return (
    <section className="container py-8 sm:py-12 max-w-5xl space-y-8" aria-busy="true" aria-label="Loading account" role="status">
      <span className="sr-only">Loading…</span>
      <div className="overflow-hidden rounded-3xl border border-slate-200/90 bg-white">
        <Pulse className="h-24 w-full rounded-none" />
        <div className="px-5 pb-6 sm:px-8 sm:pb-8">
          <div className="flex items-end gap-4 -mt-10">
            <Pulse className="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl ring-4 ring-white" />
            <div className="space-y-2 pt-12">
              <Pulse className="h-4 w-28" />
              <Pulse className="h-7 w-44" />
            </div>
          </div>
          <div className="mt-6 grid gap-3 sm:grid-cols-3">
            <Pulse className="h-16 rounded-2xl" />
            <Pulse className="h-16 rounded-2xl" />
            <Pulse className="h-16 rounded-2xl" />
          </div>
        </div>
      </div>
      <div className="rounded-3xl border border-slate-200/90 bg-white p-6 space-y-3">
        <Pulse className="h-6 w-40" />
        <Pulse className="h-14 rounded-2xl" />
        <Pulse className="h-14 rounded-2xl" />
      </div>
    </section>
  );
}

export function CheckoutSkeleton() {
  return (
    <section className="container py-8 sm:py-12 max-w-5xl space-y-6" aria-busy="true" aria-label="Loading checkout" role="status">
      <span className="sr-only">Loading…</span>
      <Pulse className="h-8 w-44" />
      <Pulse className="h-20 rounded-2xl" />
      <div className="grid gap-6 lg:grid-cols-12">
        <div className="lg:col-span-8 space-y-4">
          <Pulse className="h-44 rounded-2xl" />
        </div>
        <div className="lg:col-span-4">
          <Pulse className="h-56 rounded-2xl" />
        </div>
      </div>
    </section>
  );
}

export function ArticleSkeleton() {
  return (
    <main className="nex-container py-10 md:py-16" aria-busy="true" aria-label="Loading article" role="status">
      <span className="sr-only">Loading…</span>
      <div className="mx-auto max-w-5xl space-y-5">
        <Pulse className="h-4 w-28" />
        <Pulse className="h-12 w-4/5" />
        <Pulse className="h-5 w-64" />
        <Pulse className="aspect-[16/7] w-full rounded-2xl" />
        <Pulse className="h-4 w-full" />
        <Pulse className="h-4 w-11/12" />
        <Pulse className="h-4 w-4/5" />
      </div>
    </main>
  );
}

export function CardGridSkeleton({ count = 8 }: { count?: number }) {
  return (
    <div className="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-3 xl:grid-cols-4" aria-hidden="true">
      {Array.from({ length: count }, (_, index) => (
        <div key={index} className="nex-card overflow-hidden">
          <Pulse className="aspect-[4/5] w-full rounded-none" />
          <div className="space-y-3 p-4">
            <Pulse className="h-4 w-3/4" />
            <Pulse className="h-3 w-full" />
            <Pulse className="h-9 w-full" />
          </div>
        </div>
      ))}
    </div>
  );
}
