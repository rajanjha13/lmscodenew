const PrivacyPolicy = ({ pages }) => {
  const pageTitle = pages?.privacy?.title || 'Privacy Policy';
  const pageContent = pages?.privacy?.content || '';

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
                  <h2 className="text-2xl font-bold text-gray-800 mb-4">1. Information We Collect</h2>
                  <p className="text-gray-700 leading-relaxed mb-4">
                    We collect personal identification information (Name, email, phone number) when you submit inquiries or register.
                  </p>
                </section>
                <section className="mb-8">
                  <h2 className="text-2xl font-bold text-gray-800 mb-4">2. Data Security</h2>
                  <p className="text-gray-700 leading-relaxed mb-4">
                    We implement industry-standard security measures to safeguard your personal data.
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

export default PrivacyPolicy;
