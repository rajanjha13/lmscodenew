import Link from 'next/link';

export default function NotFound() {
  return (
    <section className="container nex-section text-center">
      <span className="nex-badge">404</span>
      <h1 className="mt-3 nex-section-title">We couldn’t find that page</h1>
      <p className="nex-section-subtitle max-w-md mx-auto">
        The link may be broken or the page may have moved. Try one of the popular sections below.
      </p>
      <div className="mt-6 flex flex-wrap justify-center gap-3">
        <Link href="/" className="nex-btn-primary">Back to home</Link>
        <Link href="/courses" className="nex-btn-ghost">Browse courses</Link>
        <Link href="/contact" className="nex-btn-ghost">Contact support</Link>
      </div>
    </section>
  );
}
