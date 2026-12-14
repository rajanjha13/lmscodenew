import { ArrowRight, Sparkles } from 'lucide-react';
import { Link } from 'react-router-dom';

const QuoteSection = ({ quote, brandName }) => {
  const title = quote?.title || 'Empowering Excellence, Shaping Futures';
  const description =
    quote?.description ||
    `At ${brandName || 'our institute'}, we focus on conceptual clarity, personal mentorship, and consistent guidance to help every student achieve their academic goals.`;

  return (
    <section className="w-full py-6 md:py-8">
      <div className="mx-auto max-w-6xl px-4">
        <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-900 to-blue-950 px-6 py-8 sm:px-10 sm:py-10 text-center text-white shadow-lg">
          {/* Subtle ambient glow */}
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-20 -right-20 h-60 w-60 rounded-full bg-amber-400/15 blur-3xl"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-24 -left-20 h-60 w-60 rounded-full bg-blue-500/20 blur-3xl"
          />

          <div className="relative z-10 mx-auto max-w-3xl">
            <span className="inline-flex items-center gap-1.5 rounded-full border border-amber-400/30 bg-amber-400/10 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-amber-300">
              <Sparkles size={12} />
              {brandName || 'Academic Excellence'}
            </span>

            <h2 className="mt-3 text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight text-white leading-tight">
              {title}
            </h2>

            <p className="mt-3 text-sm sm:text-base text-slate-300 leading-relaxed">
              {description}
            </p>

            <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
              <Link
                to="/contact"
                className="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-5 py-2.5 text-xs sm:text-sm font-bold text-slate-950 shadow-md transition-all hover:-translate-y-0.5 hover:bg-amber-300"
              >
                <span>Enquire for Admissions</span>
                <ArrowRight size={15} />
              </Link>
              <Link
                to="/about"
                className="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white backdrop-blur-xs transition-all hover:bg-white/20"
              >
                About Us
              </Link>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
};

export default QuoteSection;
