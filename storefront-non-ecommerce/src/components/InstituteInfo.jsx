const InstituteInfo = ({ brand, pages, aboutCopy }) => {
  const brandName = brand?.name;
  const pageTitle = aboutCopy?.heading || pages?.about?.title || (brandName ? `About ${brandName}` : '');
  const pageContent = aboutCopy?.body || pages?.about?.content || brand?.tagline;
  const aboutImg = aboutCopy?.image_url || '/1.png';

  if (!pageTitle && !pageContent) return null;

  return (
    <section className="w-full py-8 md:py-10">
      <div className="container mx-auto px-4">
        <div className="max-w-6xl mx-auto rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
          <div className="grid md:grid-cols-2 gap-6 md:gap-8 items-center">
            <div className="order-2 md:order-1">
              {pageTitle && (
                <h2 className="text-2xl md:text-3xl font-extrabold text-slate-900 mb-3">
                  {pageTitle}
                </h2>
              )}
              {pageContent ? (
                <div
                  className="text-sm md:text-base text-slate-600 leading-relaxed whitespace-pre-line space-y-3"
                  dangerouslySetInnerHTML={{ __html: pageContent }}
                />
              ) : (
                <p className="text-sm md:text-base text-slate-600 leading-relaxed">
                  Welcome to {brandName || 'our institute'}. We provide quality coaching and comprehensive guidance to empower students to achieve academic excellence.
                </p>
              )}
            </div>

            <div className="hidden sm:flex relative items-center justify-center order-1 md:order-2">
              <img
                src={aboutImg}
                alt={brandName || 'Institute'}
                className="w-full max-w-xs md:max-w-sm h-auto rounded-2xl object-contain"
              />
            </div>
          </div>
        </div>
      </div>
    </section>
  );
};

export default InstituteInfo;
