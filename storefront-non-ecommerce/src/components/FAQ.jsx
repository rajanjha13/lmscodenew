import { useState } from 'react';
import { ChevronDown } from 'lucide-react';

const FAQ = ({ faq }) => {
  const [openIndex, setOpenIndex] = useState(null);

  const fallbackFaqs = [
    {
      question: "What programs do you offer?",
      answer: "We offer structured classroom and online programs with expert faculty mentorship, comprehensive study material, and regular assessments."
    },
    {
      question: "What is the batch size and student-teacher ratio?",
      answer: "We maintain small batch sizes to ensure personalized attention and optimal guidance for each student."
    },
    {
      question: "Do you offer online classes and recorded lectures?",
      answer: "Yes, we provide both live online classes and recorded lecture access for convenient learning and revision."
    }
  ];

  const activeFaqs = faq && Array.isArray(faq.items) && faq.items.length > 0
    ? faq.items
    : fallbackFaqs;

  const heading = faq?.heading || 'Frequently Asked Questions';
  const subheading = faq?.subheading || 'Find answers to common questions about our programs';

  const toggleAccordion = (index) => {
    setOpenIndex(openIndex === index ? null : index);
  };

  if (!activeFaqs || activeFaqs.length === 0) return null;

  return (
    <section className="w-full py-8 md:py-10">
      <div className="container mx-auto px-4 max-w-4xl">
        {/* Heading */}
        <div className="text-center mb-6 md:mb-8">
          <h2 className="text-2xl md:text-3xl font-extrabold text-slate-900 mb-2">
            {heading}
          </h2>
          {subheading && (
            <p className="text-sm md:text-base text-slate-600">
              {subheading}
            </p>
          )}
        </div>

        {/* Accordion */}
        <div className="space-y-2.5">
          {activeFaqs.map((item, index) => (
            <div
              key={index}
              className="border border-slate-200/80 rounded-2xl overflow-hidden bg-white shadow-xs transition-all hover:shadow-sm"
            >
              <button
                onClick={() => toggleAccordion(index)}
                className="w-full px-3 md:px-5 py-2.5 md:py-3 flex items-center justify-between text-left bg-white hover:bg-gray-50 transition-colors"
              >
                <span className="text-sm md:text-base font-semibold text-gray-800 pr-4">
                  {item.question}
                </span>
                <ChevronDown
                  className={`flex-shrink-0 text-blue-600 transition-transform duration-300 ${
                    openIndex === index ? 'rotate-180' : ''
                  }`}
                  size={18}
                />
              </button>
              
              <div
                style={{
                  maxHeight: openIndex === index ? '400px' : '0',
                  transition: 'max-height 0.3s ease-in-out',
                  overflow: 'hidden'
                }}
              >
                <div className="px-3 md:px-5 py-2.5 md:py-3 bg-gray-50 border-t border-gray-200">
                  <p className="text-xs md:text-sm text-gray-700 leading-relaxed whitespace-pre-line">
                    {item.answer}
                  </p>
                </div>
              </div>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
};

export default FAQ;
