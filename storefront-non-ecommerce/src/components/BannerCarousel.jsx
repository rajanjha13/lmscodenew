import { useState, useEffect } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useNavigate } from 'react-router-dom';

const BannerCarousel = ({ banners }) => {
  const [currentIndex, setCurrentIndex] = useState(0);
  const navigate = useNavigate();

  const activeBanners = Array.isArray(banners) && banners.length > 0
    ? banners.map((b, idx) => ({
        id: b.id || idx + 1,
        imageUrl: b.image_url || b.imageUrl || b.image || '',
        alt: b.title || b.alt || 'Home Banner',
        redirectUrl: b.link_url || b.link || b.redirectUrl || '',
      })).filter(b => Boolean(b.imageUrl))
    : [];

  useEffect(() => {
    if (activeBanners.length <= 1) return;
    const timer = setInterval(() => {
      setCurrentIndex((prev) => (prev + 1) % activeBanners.length);
    }, 4500);
    return () => clearInterval(timer);
  }, [activeBanners.length]);

  useEffect(() => {
    if (currentIndex >= activeBanners.length) setCurrentIndex(0);
  }, [currentIndex, activeBanners.length]);

  if (!activeBanners || activeBanners.length === 0) return null;

  const goToPrevious = () => {
    setCurrentIndex((prev) => (prev === 0 ? activeBanners.length - 1 : prev - 1));
  };

  const goToNext = () => {
    setCurrentIndex((prev) => (prev + 1) % activeBanners.length);
  };

  const handleClick = (url) => {
    if (!url) return;
    if (/^https?:\/\//i.test(url)) {
      window.open(url, '_blank', 'noopener,noreferrer');
    } else {
      navigate(url);
    }
  };

  return (
    <div className="mx-auto max-w-[1360px] px-3 sm:px-6 pt-3 sm:pt-5 pb-2">
      <div className="group relative overflow-hidden rounded-xl sm:rounded-2xl border border-slate-200/80 bg-white shadow-md">
        <div
          className="flex items-center transition-transform duration-500 ease-out"
          style={{ transform: `translate3d(-${currentIndex * 100}%, 0, 0)` }}
        >
          {activeBanners.map((banner, index) => (
            <div key={banner.id || index} className="w-full shrink-0">
              <img
                src={banner.imageUrl}
                alt={banner.alt}
                onClick={() => handleClick(banner.redirectUrl)}
                className="block w-full h-auto"
                style={{ cursor: banner.redirectUrl ? 'pointer' : 'default' }}
                loading={index === 0 ? 'eager' : 'lazy'}
              />
            </div>
          ))}
        </div>

        {activeBanners.length > 1 && (
          <>
            <button
              type="button"
              onClick={goToPrevious}
              className="absolute left-2.5 sm:left-4 top-1/2 -translate-y-1/2 z-20 grid h-8 w-8 sm:h-10 sm:w-10 place-items-center rounded-full bg-slate-900/55 hover:bg-slate-900/80 text-white shadow-md backdrop-blur-xs transition-all"
              aria-label="Previous slide"
            >
              <ChevronLeft className="w-4 h-4 sm:w-5 sm:h-5" />
            </button>
            <button
              type="button"
              onClick={goToNext}
              className="absolute right-2.5 sm:right-4 top-1/2 -translate-y-1/2 z-20 grid h-8 w-8 sm:h-10 sm:w-10 place-items-center rounded-full bg-slate-900/55 hover:bg-slate-900/80 text-white shadow-md backdrop-blur-xs transition-all"
              aria-label="Next slide"
            >
              <ChevronRight className="w-4 h-4 sm:w-5 sm:h-5" />
            </button>
          </>
        )}
      </div>
    </div>
  );
};

export default BannerCarousel;
