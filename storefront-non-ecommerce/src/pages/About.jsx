import InstituteInfo from '../components/InstituteInfo';
import KeyFeatures from '../components/KeyFeatures';

const About = ({ pages }) => {
  const pageTitle = pages?.about?.title || 'About Us';
  const pageContent = pages?.about?.content || '';
  const mission = pages?.mission || {};
  const vision = pages?.vision || {};

  return (
    <div>
      {/* Page Heading */}
      <div className="container mx-auto px-4 py-6">
        <h1 className="text-4xl md:text-5xl font-bold text-gray-800 text-center">{pageTitle}</h1>
      </div>

      {/* Dynamic Content if set from admin */}
      {pageContent && (
        <div className="container mx-auto px-4 pb-8 max-w-4xl">
          <div className="bg-white p-6 md:p-8 rounded-2xl shadow-md border border-gray-100 text-gray-700 leading-relaxed text-base md:text-lg whitespace-pre-line" dangerouslySetInnerHTML={{ __html: pageContent }} />
        </div>
      )}

      {/* Institute Info */}
      <InstituteInfo />

      {/* Key Features */}
      <KeyFeatures />

      {/* Mission & Vision */}
      <div className="w-full py-16 bg-white">
        <div className="container mx-auto px-4">
          <div className="max-w-6xl mx-auto grid md:grid-cols-2 gap-12">
            <div className="bg-gradient-to-br from-blue-50 to-cyan-50 p-8 rounded-2xl shadow-lg">
              <h2 className="text-3xl font-bold text-blue-900 mb-4">{mission.title || 'Our Mission'}</h2>
              <p className="text-gray-700 leading-relaxed">
                {mission.content || 'To provide world-class coaching and comprehensive support that empowers students to excel in competitive examinations and achieve their career goals.'}
              </p>
            </div>
            <div className="bg-gradient-to-br from-indigo-50 to-blue-50 p-8 rounded-2xl shadow-lg">
              <h2 className="text-3xl font-bold text-blue-900 mb-4">{vision.title || 'Our Vision'}</h2>
              <p className="text-gray-700 leading-relaxed">
                {vision.content || 'To be the most trusted and respected educational institution, known for producing top-ranking students and nurturing future leaders.'}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default About;
