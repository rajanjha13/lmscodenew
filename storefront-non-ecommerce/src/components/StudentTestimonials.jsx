import { Star, ExternalLink } from 'lucide-react';
import { useRef, useState, useEffect } from 'react';

const StudentTestimonials = ({ googleReviews }) => {
  const scrollRef = useRef(null);
  const [isPaused, setIsPaused] = useState(false);
  const [isManualScrolling, setIsManualScrolling] = useState(false);

  const hasGoogleReviews = googleReviews && Array.isArray(googleReviews.reviews) && googleReviews.reviews.length > 0;

  // Only render reviews if configured in backend (no default fake reviews if backend is empty)
  if (!hasGoogleReviews) return null;

  const testimonials = googleReviews.reviews.map((r, idx) => ({
    id: idx + 1,
    name: r.author_name || 'Student Review',
    course: r.relative_time || 'Verified Google Review',
    rating: r.rating || 5,
    text: r.text || '',
    image: r.profile_photo_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(r.author_name || 'Student')}&background=3b82f6&color=fff&size=200`,
    authorUrl: r.author_url || '',
  })).filter(t => Boolean(t.text));

  if (testimonials.length === 0) return null;

  const duplicatedTestimonials = testimonials.length > 1 ? [...testimonials, ...testimonials] : testimonials;
  const placeUrl = googleReviews?.place_url || 'https://www.google.com';
  const heading = googleReviews?.heading || 'Student Testimonials';
  const subheading = googleReviews?.subheading || 'Hear what our successful students have to say on Google';

  useEffect(() => {
    let scrollTimeout;
    const handleScroll = () => {
      setIsManualScrolling(true);
      clearTimeout(scrollTimeout);
      scrollTimeout = setTimeout(() => {
        setIsManualScrolling(false);
      }, 1000);
    };

    const scrollElement = scrollRef.current;
    if (scrollElement) {
      scrollElement.addEventListener('scroll', handleScroll);
      return () => {
        scrollElement.removeEventListener('scroll', handleScroll);
        clearTimeout(scrollTimeout);
      };
    }
  }, []);

  return (
    <div className="w-full py-12 md:py-16 bg-gradient-to-br from-blue-50 to-indigo-50 overflow-hidden">
      <div className="container mx-auto px-4 mb-8 md:mb-12">
        <div className="text-center">
          <h2 className="text-2xl md:text-4xl lg:text-5xl font-bold text-gray-800 mb-3 md:mb-4">
            {heading}
          </h2>
          <p className="text-sm md:text-lg text-gray-600 mb-4 max-w-2xl mx-auto">
            {subheading}
          </p>

          {/* Rating Summary + Read More on Google Button */}
          <div className="flex flex-wrap items-center justify-center gap-4">
            {googleReviews?.rating > 0 && (
              <div className="flex items-center gap-2 bg-white px-4 py-2 rounded-full shadow-sm border border-gray-200">
                <span className="font-bold text-gray-800 text-sm md:text-base">{googleReviews.rating}</span>
                <div className="flex text-yellow-400">
                  {[...Array(5)].map((_, i) => (
                    <Star key={i} size={16} className="fill-yellow-400" />
                  ))}
                </div>
                <span className="text-xs text-gray-500">({googleReviews.total || '50+'} reviews)</span>
              </div>
            )}

            <a
              href={placeUrl}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center gap-2 bg-white text-blue-600 border border-blue-200 hover:bg-blue-600 hover:text-white font-semibold text-xs md:text-sm px-5 py-2.5 rounded-full transition-all shadow-sm hover:shadow-md"
            >
              <span>Read More Reviews on Google</span>
              <ExternalLink size={14} />
            </a>
          </div>
        </div>
      </div>

      <div className="relative px-2 md:px-8">
        <div className="hidden md:block absolute left-0 top-0 bottom-0 w-20 bg-gradient-to-r from-blue-50 via-blue-50/60 to-transparent z-10 pointer-events-none"></div>
        <div className="hidden md:block absolute right-0 top-0 bottom-0 w-20 bg-gradient-to-l from-indigo-50 via-indigo-50/60 to-transparent z-10 pointer-events-none"></div>

        <style>
          {`
            @keyframes scroll {
              0% { transform: translateX(0); }
              100% { transform: translateX(-50%); }
            }
            .animate-scroll {
              animation: scroll 40s linear infinite;
            }
            .animate-scroll.paused {
              animation-play-state: paused;
            }
            .testimonials-container {
              overflow-x: auto;
              scrollbar-width: none;
              -ms-overflow-style: none;
            }
            .testimonials-container::-webkit-scrollbar {
              display: none;
            }
          `}
        </style>

        <div 
          ref={scrollRef}
          className="testimonials-container"
          onMouseEnter={() => setIsPaused(true)}
          onMouseLeave={() => setIsPaused(false)}
        >
          <div className={`flex gap-3 md:gap-6 py-4 ${isPaused || isManualScrolling ? 'animate-scroll paused' : 'animate-scroll'}`}>
            {duplicatedTestimonials.map((testimonial, index) => (
              <div
                key={`${testimonial.id}-${index}`}
                className="flex-shrink-0 w-[260px] md:w-[350px] bg-white rounded-xl md:rounded-2xl shadow-lg p-4 md:p-6 hover:shadow-xl transition-shadow cursor-pointer"
              >
                <div className="flex items-center gap-2 md:gap-4 mb-3 md:mb-4">
                  <img
                    src={testimonial.image}
                    alt={testimonial.name}
                    className="w-12 h-12 md:w-14 md:h-14 rounded-full border-2 border-blue-100 object-cover"
                  />
                  <div className="flex-1 min-w-0">
                    <h4 className="text-sm md:text-base font-bold text-gray-800 truncate">
                      {testimonial.name}
                    </h4>
                    <p className="text-xs text-gray-500 truncate">{testimonial.course}</p>
                  </div>
                  <div className="flex gap-0.5">
                    {[...Array(testimonial.rating)].map((_, i) => (
                      <Star
                        key={i}
                        className="text-yellow-400 fill-yellow-400"
                        size={14}
                      />
                    ))}
                  </div>
                </div>

                <p className="text-xs md:text-sm text-gray-700 leading-relaxed line-clamp-4">
                  "{testimonial.text}"
                </p>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
};

export default StudentTestimonials;
