import ContactForm from '../components/ContactForm';
import { MapPin, Phone, Mail, Clock } from 'lucide-react';

const Contact = ({ contact, pages }) => {
  const address = contact?.address || '';
  const phone = contact?.phone || '';
  const whatsapp = contact?.whatsapp || '';
  const email = contact?.email || '';
  const hours = pages?.contact?.hours || contact?.hours || '';
  const mapEmbedUrl = contact?.map_url || '';
  const heading = pages?.contact?.heading || 'Contact Us';
  const subheading = pages?.contact?.subheading || 'Have questions or need guidance? Reach out to our admissions & counseling team.';

  return (
    <div>
      {/* Page Heading */}
      <div className="container mx-auto px-4 py-6 md:py-10">
        <h1 className="text-4xl md:text-5xl font-bold text-gray-800 text-center">{heading}</h1>
        <p className="text-gray-600 text-center mt-2 max-w-xl mx-auto text-sm md:text-base whitespace-pre-line">
          {subheading}
        </p>
      </div>

      {/* Dynamic Contact Info Cards */}
      <div className="w-full py-8 md:py-12 bg-gray-50">
        <div className="container mx-auto px-4">
          <div className="max-w-6xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
            {/* Address */}
            <div className="bg-white p-5 md:p-6 rounded-2xl shadow-sm border border-gray-100 text-center hover:shadow-md transition-shadow">
              <div className="bg-blue-100 w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4 text-blue-600">
                <MapPin size={28} />
              </div>
              <h3 className="text-lg font-bold text-gray-800 mb-2">Our Campus</h3>
              <p className="text-gray-600 text-sm leading-relaxed whitespace-pre-line">
                {address}
              </p>
            </div>

            {/* Phone & WhatsApp */}
            <div className="bg-white p-5 md:p-6 rounded-2xl shadow-sm border border-gray-100 text-center hover:shadow-md transition-shadow">
              <div className="bg-green-100 w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4 text-green-600">
                <Phone size={28} />
              </div>
              <h3 className="text-lg font-bold text-gray-800 mb-2">Call / WhatsApp</h3>
              <p className="text-gray-600 text-sm leading-relaxed">
                <a href={`tel:${phone.replace(/[^0-9+]/g, '')}`} className="hover:text-blue-600 font-semibold block">{phone}</a>
                {whatsapp && whatsapp !== phone && (
                  <a href={`https://wa.me/${whatsapp.replace(/[^0-9]/g, '')}`} target="_blank" rel="noopener noreferrer" className="hover:text-green-600 block mt-1">WA: {whatsapp}</a>
                )}
              </p>
            </div>

            {/* Email */}
            <div className="bg-white p-5 md:p-6 rounded-2xl shadow-sm border border-gray-100 text-center hover:shadow-md transition-shadow">
              <div className="bg-purple-100 w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4 text-purple-600">
                <Mail size={28} />
              </div>
              <h3 className="text-lg font-bold text-gray-800 mb-2">Email Us</h3>
              <p className="text-gray-600 text-sm leading-relaxed truncate">
                <a href={`mailto:${email}`} className="hover:text-blue-600 font-medium block truncate">{email}</a>
              </p>
            </div>

            {/* Working Hours */}
            <div className="bg-white p-5 md:p-6 rounded-2xl shadow-sm border border-gray-100 text-center hover:shadow-md transition-shadow">
              <div className="bg-orange-100 w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4 text-orange-600">
                <Clock size={28} />
              </div>
              <h3 className="text-lg font-bold text-gray-800 mb-2">Office Hours</h3>
              <p className="text-gray-600 text-sm leading-relaxed whitespace-pre-line">
                {hours}
              </p>
            </div>
          </div>
        </div>
      </div>

      {/* Streamlined 4-field Secure Contact Form */}
      <ContactForm />

      {/* Google Map Section */}
      <div className="w-full h-80 md:h-96 bg-gray-200">
        <iframe
          src={mapEmbedUrl}
          width="100%"
          height="100%"
          style={{ border: 0 }}
          allowFullScreen=""
          loading="lazy"
          referrerPolicy="no-referrer-when-downgrade"
          title="Institute Location Map"
        ></iframe>
      </div>
    </div>
  );
};

export default Contact;
