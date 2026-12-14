const TermsConditions = ({ pages }) => {
  const pageTitle = pages?.terms?.title || 'Terms & Conditions';
  const pageContent = pages?.terms?.content || '';

  return (
    <div>
      {/* Page Heading */}
      <div className="container mx-auto px-4 py-6">
        <h1 className="text-4xl md:text-5xl font-bold text-gray-800 text-center mb-2">{pageTitle}</h1>
      </div>

      {/* Content */}
      <div className="w-full py-12 bg-white">
        <div className="container mx-auto px-4">
          <div className="max-w-4xl mx-auto prose prose-lg">
            {pageContent ? (
              <div 
                className="text-gray-700 leading-relaxed space-y-4 whitespace-pre-line"
                dangerouslySetInnerHTML={{ __html: pageContent }} 
              />
            ) : (
              <>
                <section className="mb-8">
                  <h2 className="text-2xl font-bold text-gray-800 mb-4">1. Acceptance of Terms</h2>
                  <p className="text-gray-700 leading-relaxed mb-4">
                    By enrolling in our courses and using our services, you agree to comply with and be bound by these Terms and Conditions.
                  </p>
                </section>
                <section className="mb-8">
                  <h2 className="text-2xl font-bold text-gray-800 mb-4">2. Intellectual Property</h2>
                  <p className="text-gray-700 leading-relaxed mb-4">
                    All study materials, notes, and video content provided are proprietary and protected by copyright.
                  </p>
                </section>
              </>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};

export default TermsConditions;
