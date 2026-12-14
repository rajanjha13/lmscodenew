'use client';

import { useState } from 'react';

interface Props {
  whatsapp?: string;
  email?: string;
  brandName?: string;
}

export function ContactFormClient({ whatsapp, email, brandName }: Props) {
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [course, setCourse] = useState('');
  const [message, setMessage] = useState('');
  const [sent, setSent] = useState(false);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const text = [
      `Hello ${brandName || 'Team'},`,
      `Name: ${name.trim()}`,
      `Phone: ${phone.trim()}`,
      course.trim() ? `Course / Exam: ${course.trim()}` : '',
      message.trim() ? `Message: ${message.trim()}` : '',
    ]
      .filter(Boolean)
      .join('\n');

    const waDigits = (whatsapp || '').replace(/[^0-9]/g, '');
    if (waDigits) {
      window.open(`https://wa.me/${waDigits}?text=${encodeURIComponent(text)}`, '_blank', 'noopener,noreferrer');
      setSent(true);
      return;
    }
    if (email) {
      window.location.href = `mailto:${email}?subject=${encodeURIComponent('Course Inquiry — ' + name.trim())}&body=${encodeURIComponent(text)}`;
      setSent(true);
    }
  };

  return (
    <form onSubmit={handleSubmit} className="bg-white border border-slate-200 rounded-2xl p-5 sm:p-7 shadow-sm space-y-4 w-full">
      <div>
        <h2 className="text-xl sm:text-2xl font-bold text-slate-900">Get in touch</h2>
        <p className="mt-1 text-sm text-slate-600">Request a callback or ask about batches, notes, and fees.</p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div className="min-w-0">
          <label className="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Your Name *</label>
          <input
            type="text"
            required
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Enter full name"
            className="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-nex-brand focus:outline-none"
          />
        </div>
        <div className="min-w-0">
          <label className="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Phone / WhatsApp *</label>
          <input
            type="tel"
            required
            value={phone}
            onChange={(e) => setPhone(e.target.value)}
            placeholder="+91 98765 43210"
            className="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-nex-brand focus:outline-none"
          />
        </div>
      </div>

      <div className="min-w-0">
        <label className="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Course / Exam Interest</label>
        <input
          type="text"
          value={course}
          onChange={(e) => setCourse(e.target.value)}
          placeholder="e.g. CA Foundation, B.Com Sem 1, Crash Course"
          className="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-nex-brand focus:outline-none"
        />
      </div>

      <div className="min-w-0">
        <label className="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Message</label>
        <textarea
          rows={3}
          value={message}
          onChange={(e) => setMessage(e.target.value)}
          placeholder="How can our academic counselors help you?"
          className="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-nex-brand focus:outline-none"
        />
      </div>

      <div className="flex flex-col sm:flex-row sm:items-center gap-3 pt-1">
        <button type="submit" className="nex-btn-primary w-full sm:w-auto min-h-[44px]">
          Send Inquiry
        </button>
        {sent ? (
          <span className="text-xs font-semibold text-emerald-700">Inquiry opened — our team will reply shortly!</span>
        ) : null}
      </div>
    </form>
  );
}
