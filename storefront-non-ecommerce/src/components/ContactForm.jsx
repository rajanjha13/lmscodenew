import { useState } from 'react';
import { Send, Loader2, CheckCircle2, AlertCircle } from 'lucide-react';
import { submitContactForm } from '../services/api';

const ContactForm = () => {
  const [formData, setFormData] = useState({
    fullName: '',
    email: '',
    phone: '',
    query: ''
  });

  const [loading, setLoading] = useState(false);
  const [status, setStatus] = useState({ type: null, message: '' });

  const handleChange = (e) => {
    setFormData({
      ...formData,
      [e.target.name]: e.target.value
    });
    if (status.type) {
      setStatus({ type: null, message: '' });
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!formData.fullName.trim() || !formData.email.trim() || !formData.phone.trim() || !formData.query.trim()) {
      setStatus({ type: 'error', message: 'Please fill in all 4 fields.' });
      return;
    }

    setLoading(true);
    setStatus({ type: null, message: '' });

    try {
      const res = await submitContactForm(formData);
      setStatus({
        type: 'success',
        message: res?.message || 'Thank you for your inquiry! Our team will get back to you shortly.'
      });
      setFormData({
        fullName: '',
        email: '',
        phone: '',
        query: ''
      });
    } catch (err) {
      setStatus({
        type: 'error',
        message: err.message || 'Failed to send message. Please check your network and try again.'
      });
    } finally {
      setLoading(false);
    }
  };

  return (
    <section className="w-full py-8 md:py-10">
      <div className="container mx-auto px-4">
        <div className="max-w-4xl mx-auto bg-white border border-slate-200/80 rounded-2xl md:rounded-3xl shadow-sm overflow-hidden">
          <div className="grid md:grid-cols-2 gap-0">
            {/* Left Side - Image */}
            <div className="hidden md:flex bg-gradient-to-br from-blue-900 to-white flex-col justify-center items-center relative overflow-hidden">
              <img 
                src="/cf.png" 
                alt="Contact Us" 
                className="w-full h-full object-cover absolute inset-0"
              />
            </div>

            {/* Right Side - Form */}
            <div className="p-6 md:p-8 flex flex-col justify-center">
              <h2 className="text-2xl md:text-3xl font-bold text-gray-800 mb-2">Get In Touch</h2>
              <p className="text-xs md:text-sm text-gray-600 mb-6">Have questions? Leave a message and we'll reply to you shortly.</p>

              {status.type === 'success' && (
                <div className="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-xs md:text-sm flex items-center gap-2">
                  <CheckCircle2 size={18} className="flex-shrink-0 text-emerald-600" />
                  <span>{status.message}</span>
                </div>
              )}

              {status.type === 'error' && (
                <div className="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs md:text-sm flex items-center gap-2">
                  <AlertCircle size={18} className="flex-shrink-0 text-rose-600" />
                  <span>{status.message}</span>
                </div>
              )}

              <form onSubmit={handleSubmit} className="space-y-4">
                {/* Full Name */}
                <div>
                  <label className="block text-xs font-semibold text-gray-700 mb-1">
                    Full Name <span className="text-rose-500">*</span>
                  </label>
                  <input
                    type="text"
                    name="fullName"
                    value={formData.fullName}
                    onChange={handleChange}
                    required
                    placeholder="Enter your name"
                    className="w-full px-3 py-2 bg-white border border-gray-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-gray-800 text-sm"
                  />
                </div>

                {/* Email & Phone Grid */}
                <div className="grid md:grid-cols-2 gap-3">
                  <div>
                    <label className="block text-xs font-semibold text-gray-700 mb-1">
                      Email Address <span className="text-rose-500">*</span>
                    </label>
                    <input
                      type="email"
                      name="email"
                      value={formData.email}
                      onChange={handleChange}
                      required
                      placeholder="name@example.com"
                      className="w-full px-3 py-2 bg-white border border-gray-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-gray-800 text-sm"
                    />
                  </div>

                  <div>
                    <label className="block text-xs font-semibold text-gray-700 mb-1">
                      Phone / Mobile Number <span className="text-rose-500">*</span>
                    </label>
                    <input
                      type="tel"
                      name="phone"
                      value={formData.phone}
                      onChange={handleChange}
                      required
                      placeholder="Enter mobile number"
                      className="w-full px-3 py-2 bg-white border border-gray-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-gray-800 text-sm"
                    />
                  </div>
                </div>

                {/* Query / Message */}
                <div>
                  <label className="block text-xs font-semibold text-gray-700 mb-1">
                    Your Query / Message <span className="text-rose-500">*</span>
                  </label>
                  <textarea
                    name="query"
                    rows="3"
                    value={formData.query}
                    onChange={handleChange}
                    required
                    placeholder="How can we help you?"
                    className="w-full px-3 py-2 bg-white border border-gray-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-gray-800 text-sm resize-none"
                  ></textarea>
                </div>

                {/* Submit Button */}
                <button
                  type="submit"
                  disabled={loading}
                  className="w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold py-2.5 px-4 rounded-xl shadow-md hover:shadow-lg transform active:scale-95 transition-all flex items-center justify-center gap-2 text-sm md:text-base disabled:opacity-60"
                >
                  {loading ? (
                    <>
                      <Loader2 size={18} className="animate-spin" />
                      <span>Sending Message...</span>
                    </>
                  ) : (
                    <>
                      <span>Submit Query</span>
                      <Send size={16} />
                    </>
                  )}
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
};

export default ContactForm;
