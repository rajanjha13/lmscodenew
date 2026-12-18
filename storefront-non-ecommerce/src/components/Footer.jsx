import { Link } from 'react-router-dom';
import { GraduationCap, MapPin, Phone, Mail } from 'lucide-react';

const Footer = ({ brand, contact, footer, social }) => {
  const brandName = brand?.name || '';
  const logoUrl = brand?.logo_url || '';
  const aboutText = footer?.about || '';
  const address = contact?.address || '';
  const phone = contact?.phone;
  const email = contact?.email;
  const googleReviewsUrl = contact?.google_reviews_url || '';
  const cleanPhone = phone ? phone.replace(/[^0-9+]/g, '') : '';
  const copyright = footer?.copyright || (brandName ? `© ${new Date().getFullYear()} ${brandName}. All rights reserved.` : '');

  const credit = footer?.credit || '';

  const facebookUrl = social?.facebook || '';
  const instagramUrl = social?.instagram || '';
  const youtubeUrl = social?.youtube || '';
  const linkedinUrl = social?.linkedin || '';
  const twitterUrl = social?.twitter || '';
  const telegramUrl = social?.telegram || '';
  const whatsappChannelUrl = social?.whatsapp_channel || '';

  return (
    <footer className="bg-gray-900 text-white">
      {/* Main Footer */}
      <div className="container mx-auto px-4 py-12">
        <div className="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
          {/* About Section */}
          <div>
            {(logoUrl || brandName) && (
              <div className="flex items-center gap-2 mb-4">
                {logoUrl ? (
                  <img src={logoUrl} alt={brandName} className="h-8 w-auto object-contain brightness-200" />
                ) : (
                  <GraduationCap size={32} className="text-blue-400" />
                )}
                {brandName && <span className="text-xl font-bold">{brandName}</span>}
              </div>
            )}
            {aboutText && (
              <p className="text-gray-400 text-sm leading-relaxed mb-4">
                {aboutText}
              </p>
            )}

            {/* Social Media Links */}
            <div className="flex flex-wrap gap-2.5">
              {facebookUrl && (
                <a 
                  href={facebookUrl} 
                  target="_blank" 
                  rel="noopener noreferrer"
                  aria-label="Facebook"
                  className="w-8 h-8 flex items-center justify-center rounded-full bg-gray-800 hover:bg-blue-600 transition-all text-gray-300 hover:text-white"
                >
                  <svg className="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                </a>
              )}
              {instagramUrl && (
                <a 
                  href={instagramUrl} 
                  target="_blank" 
                  rel="noopener noreferrer"
                  aria-label="Instagram"
                  className="w-8 h-8 flex items-center justify-center rounded-full bg-gray-800 hover:bg-pink-600 transition-all text-gray-300 hover:text-white"
                >
                  <svg className="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                </a>
              )}
              {youtubeUrl && (
                <a 
                  href={youtubeUrl} 
                  target="_blank" 
                  rel="noopener noreferrer"
                  aria-label="YouTube"
                  className="w-8 h-8 flex items-center justify-center rounded-full bg-gray-800 hover:bg-red-600 transition-all text-gray-300 hover:text-white"
                >
                  <svg className="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                </a>
              )}
              {linkedinUrl && (
                <a 
                  href={linkedinUrl} 
                  target="_blank" 
                  rel="noopener noreferrer"
                  aria-label="LinkedIn"
                  className="w-8 h-8 flex items-center justify-center rounded-full bg-gray-800 hover:bg-blue-500 transition-all text-gray-300 hover:text-white"
                >
                  <svg className="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg>
                </a>
              )}
              {twitterUrl && (
                <a 
                  href={twitterUrl} 
                  target="_blank" 
                  rel="noopener noreferrer"
                  aria-label="Twitter"
                  className="w-8 h-8 flex items-center justify-center rounded-full bg-gray-800 hover:bg-sky-500 transition-all text-gray-300 hover:text-white"
                >
                  <svg className="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                </a>
              )}
              {telegramUrl && (
                <a 
                  href={telegramUrl} 
                  target="_blank" 
                  rel="noopener noreferrer"
                  aria-label="Telegram"
                  className="w-8 h-8 flex items-center justify-center rounded-full bg-gray-800 hover:bg-sky-400 transition-all text-gray-300 hover:text-white"
                >
                  <svg className="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M9.04 15.32 8.7 20.1c.5 0 .72-.21.97-.47l2.34-2.23 4.86 3.55c.89.49 1.52.23 1.76-.82L21.93 4.6h.01c.27-1.32-.48-1.84-1.36-1.5L1.46 10.5c-1.3.5-1.28 1.23-.22 1.56l4.96 1.55L17.7 6.36c.54-.36 1.04-.16.63.2L9.04 15.33Z"/></svg>
                </a>
              )}
              {whatsappChannelUrl && (
                <a 
                  href={whatsappChannelUrl} 
                  target="_blank" 
                  rel="noopener noreferrer"
                  aria-label="WhatsApp Channel"
                  className="w-8 h-8 flex items-center justify-center rounded-full bg-gray-800 hover:bg-emerald-500 transition-all text-gray-300 hover:text-white"
                >
                  <svg className="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M19.05 4.91A10 10 0 0 0 12.04 2C6.5 2 2 6.5 2 12.04c0 1.77.46 3.5 1.34 5.02L2 22l5.07-1.33a10 10 0 0 0 4.96 1.27h.01c5.54 0 10.04-4.5 10.04-10.04a9.95 9.95 0 0 0-3.03-7.04ZM12.04 20.27a8.27 8.27 0 0 1-4.21-1.16l-.3-.18-3.01.79.8-2.94-.2-.31a8.25 8.25 0 0 1 12.86-10.2 8.21 8.21 0 0 1 2.42 5.85c0 4.59-3.74 8.32-8.36 8.32Zm4.55-6.18c-.25-.13-1.48-.73-1.71-.81-.23-.08-.4-.13-.56.13-.17.25-.65.81-.8.98-.15.17-.29.18-.54.06-.25-.13-1.06-.39-2.02-1.24a7.6 7.6 0 0 1-1.4-1.74c-.15-.25-.02-.39.11-.51.11-.11.25-.29.38-.43.13-.15.17-.25.25-.42.08-.17.04-.31-.02-.43-.06-.13-.56-1.36-.77-1.86-.2-.49-.41-.42-.56-.43h-.48a.93.93 0 0 0-.67.31c-.23.25-.88.86-.88 2.1 0 1.24.9 2.43 1.03 2.6.13.17 1.78 2.71 4.31 3.8.6.26 1.07.41 1.43.53.6.19 1.15.16 1.58.1.48-.07 1.48-.6 1.69-1.18.21-.58.21-1.07.15-1.18-.06-.1-.23-.16-.48-.29Z"/></svg>
                </a>
              )}
            </div>
          </div>

          {/* Quick Links */}
          <div>
            <h3 className="text-lg font-bold mb-4">Quick Links</h3>
            <ul className="space-y-2">
              <li>
                <Link to="/" className="text-gray-400 hover:text-white transition-colors text-sm">Home</Link>
              </li>
              <li>
                <Link to="/about" className="text-gray-400 hover:text-white transition-colors text-sm">About Us</Link>
              </li>
              <li>
                <Link to="/blogs" className="text-gray-400 hover:text-white transition-colors text-sm">Blogs</Link>
              </li>
              <li>
                <Link to="/contact" className="text-gray-400 hover:text-white transition-colors text-sm">Contact Us</Link>
              </li>
            </ul>
          </div>

          {/* Legal */}
          <div>
            <h3 className="text-lg font-bold mb-4">Legal Policies</h3>
            <ul className="space-y-2">
              <li>
                <Link to="/terms" className="text-gray-400 hover:text-white transition-colors text-sm">Terms & Conditions</Link>
              </li>
              <li>
                <Link to="/privacy" className="text-gray-400 hover:text-white transition-colors text-sm">Privacy Policy</Link>
              </li>
              <li>
                <Link to="/refund" className="text-gray-400 hover:text-white transition-colors text-sm">Refund Policy</Link>
              </li>
            </ul>
          </div>

          {/* Contact Info */}
          <div>
            {(address || phone || email) && <h3 className="text-lg font-bold mb-4">Contact Details</h3>}
            <ul className="space-y-3">
              {address && (
                <li className="flex gap-3 text-gray-400 text-sm">
                  <MapPin size={18} className="flex-shrink-0 text-blue-400" />
                  <span>{address}</span>
                </li>
              )}
              {phone && (
                <li className="flex gap-3 text-gray-400 text-sm">
                  <Phone size={18} className="flex-shrink-0 text-blue-400" />
                  <a href={`tel:${cleanPhone}`} className="hover:text-white transition">{phone}</a>
                </li>
              )}
              {email && (
                <li className="flex gap-3 text-gray-400 text-sm">
                  <Mail size={18} className="flex-shrink-0 text-blue-400" />
                  <a href={`mailto:${email}`} className="hover:text-white transition">{email}</a>
                </li>
              )}
              {googleReviewsUrl && (
                <li className="flex gap-3 text-gray-400 text-sm">
                  <MapPin size={18} className="flex-shrink-0 text-blue-400" />
                  <a href={googleReviewsUrl} target="_blank" rel="noopener noreferrer" className="hover:text-white transition">Read our Google reviews</a>
                </li>
              )}
            </ul>
          </div>
        </div>
      </div>

      {/* Bottom Footer */}
      <div className="border-t border-gray-800">
        <div className="container mx-auto px-4 py-6">
          <div className="flex flex-col md:flex-row justify-between items-center gap-4">
            <p className="text-gray-400 text-sm text-center md:text-left">
              {copyright}
            </p>
            <p className="text-gray-400 text-xs text-center md:text-right">
              {credit ? `${credit} · ` : ''}Managed by{' '}
              <a
                href="https://www.classbackupapp.in/"
                target="_blank"
                rel="noopener noreferrer"
                className="font-semibold text-gray-200 hover:text-white underline underline-offset-2"
              >
                Class Backup
              </a>
            </p>
          </div>
        </div>
      </div>
    </footer>
  );
};

export default Footer;
