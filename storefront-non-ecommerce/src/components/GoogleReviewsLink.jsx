import { Star, ExternalLink } from 'lucide-react';

const GoogleReviewsLink = ({ url }) => {
  if (!url) return null;

  return (
    <section className="bg-gradient-to-br from-amber-50 to-white py-12 md:py-16">
      <div className="container mx-auto px-4">
        <div className="mx-auto max-w-3xl rounded-3xl border border-amber-200 bg-white p-7 text-center shadow-sm md:p-10">
          <div className="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-500">
            <Star size={25} fill="currentColor" />
          </div>
          <h2 className="text-2xl font-bold text-slate-800 md:text-3xl">Read our Google reviews</h2>
          <p className="mx-auto mt-3 max-w-xl text-slate-600">See feedback from students and parents directly on our Google Maps business page.</p>
          <a href={url} target="_blank" rel="noopener noreferrer" className="mt-6 inline-flex items-center gap-2 rounded-full bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-700">
            View all reviews on Google <ExternalLink size={17} />
          </a>
        </div>
      </div>
    </section>
  );
};

export default GoogleReviewsLink;
