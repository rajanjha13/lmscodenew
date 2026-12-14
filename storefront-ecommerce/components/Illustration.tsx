/**
 * Illustration — flat-style educational SVG scenes.
 *
 * Hand-drawn in the same minimalist palette unDraw / Storyset use, but
 * rendered inline so the colors automatically follow the live brand theme
 * via CSS custom properties (`--nex-brand`, `--nex-accent`).
 *
 * Switch the `name` prop to swap scenes:
 *   - 'study'        Student reading at a desk      (about page hero, free-books)
 *   - 'online-class' Laptop with graduation cap     (login / register hero)
 *   - 'community'    A group of learners            (about page bottom)
 *   - 'success'      Trophy on a podium             (achievements / return page)
 *   - 'empty-cart'   Shopping cart with books       (empty cart / checkout)
 *   - 'support'      Headset agent + chat bubbles   (contact / help)
 *   - 'reading'      Reader in an armchair          (blog list)
 *
 * Each scene is a single inline SVG so it ships with zero network requests
 * and Tailwind classes can resize / position it like any other element.
 */

import * as React from 'react';

type Scene =
  | 'study'
  | 'online-class'
  | 'community'
  | 'success'
  | 'empty-cart'
  | 'support'
  | 'reading';

interface Props {
  name: Scene;
  className?: string;
  /** ARIA label; pass empty string to mark as decorative. */
  label?: string;
  /** Override accent color (defaults to the live brand variable). */
  accent?: string;
}

const PALETTE = {
  brand:   'var(--nex-brand, #f59e0b)',
  brand2:  'var(--nex-brand-grad-to, #ef4444)',
  accent:  'var(--nex-accent, #0b3d91)',
  ink:     '#0f172a',
  paper:   '#ffffff',
  muted:   '#cbd5e1',
  shadow:  'rgba(15,23,42,.08)',
};

export function Illustration({ name, className = 'w-full h-auto', label, accent }: Props) {
  const a = accent || PALETTE.brand;
  const aria = label === undefined ? sceneTitle(name) : label;
  const props = {
    className,
    role: aria ? 'img' : 'presentation',
    'aria-label': aria || undefined,
    'aria-hidden': aria ? undefined : true,
  } as const;

  switch (name) {
    case 'study':       return <StudyScene a={a} {...props} />;
    case 'online-class':return <OnlineClassScene a={a} {...props} />;
    case 'community':   return <CommunityScene a={a} {...props} />;
    case 'success':     return <SuccessScene a={a} {...props} />;
    case 'empty-cart':  return <EmptyCartScene a={a} {...props} />;
    case 'support':     return <SupportScene a={a} {...props} />;
    case 'reading':     return <ReadingScene a={a} {...props} />;
  }
}

function sceneTitle(s: Scene): string {
  switch (s) {
    case 'study':         return 'Student studying with a book';
    case 'online-class':  return 'Online class on a laptop';
    case 'community':     return 'A group of learners';
    case 'success':       return 'Student celebrating success';
    case 'empty-cart':    return 'Empty shopping cart';
    case 'support':       return 'Support agent ready to help';
    case 'reading':       return 'Person reading a book';
  }
}

/* =================================================================== */
/* Scenes — minimalist flat-style, brand-aware                          */
/* =================================================================== */

interface SP { a: string; className?: string; role?: string; 'aria-label'?: string; 'aria-hidden'?: boolean; }

function Base({ children, ...p }: SP & { children: React.ReactNode }) {
  return (
    <svg viewBox="0 0 600 420" xmlns="http://www.w3.org/2000/svg" {...p}>
      {/* Subtle ground shadow shared across scenes. */}
      <ellipse cx="300" cy="380" rx="220" ry="14" fill={PALETTE.shadow} />
      {children}
    </svg>
  );
}

function StudyScene(p: SP) {
  return (
    <Base {...p}>
      {/* Desk */}
      <rect x="80" y="320" width="440" height="14" rx="4" fill={PALETTE.muted} />
      <rect x="100" y="334" width="14" height="46" fill={PALETTE.muted} />
      <rect x="486" y="334" width="14" height="46" fill={PALETTE.muted} />
      {/* Lamp */}
      <path d="M150 320 L150 200 L210 180" stroke={PALETTE.ink} strokeWidth="4" fill="none" strokeLinecap="round" />
      <path d="M205 175 L260 200 L240 220 Z" fill={p.a} />
      <circle cx="250" cy="240" r="10" fill={p.a} opacity="0.25" />
      {/* Books stack */}
      <rect x="380" y="280" width="100" height="14" rx="3" fill={p.a} />
      <rect x="385" y="294" width="100" height="14" rx="3" fill={PALETTE.accent} />
      <rect x="390" y="308" width="100" height="12" rx="3" fill={PALETTE.ink} />
      {/* Open book */}
      <path d="M180 310 L180 252 L300 252 L300 310 Z" fill={PALETTE.paper} stroke={PALETTE.ink} strokeWidth="3" strokeLinejoin="round" />
      <path d="M300 310 L300 252 L420 252 L420 310 Z" fill={PALETTE.paper} stroke={PALETTE.ink} strokeWidth="3" strokeLinejoin="round" />
      <path d="M300 252 L300 310" stroke={PALETTE.ink} strokeWidth="3" />
      <path d="M200 270 H280 M200 282 H270 M320 270 H400 M320 282 H390" stroke={PALETTE.muted} strokeWidth="3" strokeLinecap="round" />
      {/* Student head/body */}
      <circle cx="300" cy="180" r="40" fill={p.a} />
      <circle cx="300" cy="160" r="22" fill="#f4d4b1" />
      <path d="M278 160 a22 22 0 0 1 44 0 a22 22 0 0 1 -44 0 Z" fill="none" />
      <path d="M280 152 q20 -22 40 0" stroke={PALETTE.ink} strokeWidth="6" fill="none" strokeLinecap="round" />
      <circle cx="293" cy="163" r="2" fill={PALETTE.ink} />
      <circle cx="307" cy="163" r="2" fill={PALETTE.ink} />
      <path d="M295 175 q5 4 10 0" stroke={PALETTE.ink} strokeWidth="2" fill="none" strokeLinecap="round" />
      <path d="M260 220 L260 252 M340 220 L340 252" stroke={p.a} strokeWidth="14" strokeLinecap="round" />
    </Base>
  );
}

function OnlineClassScene(p: SP) {
  return (
    <Base {...p}>
      {/* Laptop */}
      <rect x="160" y="160" width="280" height="180" rx="14" fill={PALETTE.ink} />
      <rect x="174" y="174" width="252" height="152" rx="6" fill={PALETTE.paper} />
      {/* Screen video tile */}
      <rect x="190" y="190" width="220" height="100" rx="6" fill="#e2e8f0" />
      <circle cx="300" cy="232" r="22" fill={p.a} />
      <path d="M290 222 L314 234 L290 246 Z" fill={PALETTE.paper} />
      <rect x="195" y="295" width="40" height="14" rx="4" fill={p.a} />
      <rect x="240" y="295" width="40" height="14" rx="4" fill={PALETTE.accent} />
      <rect x="285" y="295" width="40" height="14" rx="4" fill={PALETTE.muted} />
      {/* Laptop base */}
      <rect x="130" y="340" width="340" height="14" rx="6" fill={PALETTE.ink} />
      {/* Graduation cap floating */}
      <g transform="translate(420 110)">
        <path d="M-50 0 L0 -22 L50 0 L0 22 Z" fill={p.a} />
        <path d="M0 22 L0 50 L40 32 L40 12" fill="none" stroke={p.a} strokeWidth="4" strokeLinecap="round" />
        <circle cx="44" cy="10" r="6" fill={PALETTE.accent} />
      </g>
      {/* WiFi waves */}
      <g stroke={p.a} strokeWidth="3" fill="none" strokeLinecap="round" opacity="0.7">
        <path d="M120 130 q30 -30 60 0" />
        <path d="M105 110 q45 -45 90 0" />
        <path d="M90 90 q60 -60 120 0" />
      </g>
    </Base>
  );
}

function CommunityScene(p: SP) {
  const heads = [
    { x: 160, fill: p.a, skin: '#f4d4b1' },
    { x: 250, fill: PALETTE.accent, skin: '#d6a682' },
    { x: 340, fill: PALETTE.brand2, skin: '#f0c79a' },
    { x: 430, fill: PALETTE.ink, skin: '#cf966a' },
  ];
  return (
    <Base {...p}>
      {heads.map((h, i) => (
        <g key={i}>
          <circle cx={h.x} cy={210} r={36} fill={h.fill} />
          <circle cx={h.x} cy={185} r={20} fill={h.skin} />
          <circle cx={h.x - 6} cy={186} r={2} fill={PALETTE.ink} />
          <circle cx={h.x + 6} cy={186} r={2} fill={PALETTE.ink} />
          <path d={`M${h.x - 6} 197 q6 4 12 0`} stroke={PALETTE.ink} strokeWidth="2" fill="none" strokeLinecap="round" />
          <rect x={h.x - 30} y="240" width="60" height="80" rx="8" fill={h.fill} />
        </g>
      ))}
      {/* Speech bubbles */}
      <g fill={p.a} opacity="0.85">
        <path d="M120 110 q0 -22 22 -22 h70 q22 0 22 22 v22 q0 22 -22 22 h-30 l-22 22 v-22 h-18 q-22 0 -22 -22 z" />
        <path d="M390 90 q0 -18 18 -18 h62 q18 0 18 18 v18 q0 18 -18 18 h-22 l-18 18 v-18 h-22 q-18 0 -18 -18 z" />
      </g>
      <text x="180" y="125" fontFamily="system-ui" fontSize="22" fontWeight="700" fill={PALETTE.paper} textAnchor="middle">Hi!</text>
      <text x="438" y="105" fontFamily="system-ui" fontSize="22" fontWeight="700" fill={PALETTE.paper} textAnchor="middle">A+</text>
    </Base>
  );
}

function SuccessScene(p: SP) {
  return (
    <Base {...p}>
      {/* Podium */}
      <rect x="240" y="280" width="120" height="80" fill={p.a} />
      <rect x="120" y="320" width="120" height="40" fill={PALETTE.accent} />
      <rect x="360" y="310" width="120" height="50" fill={PALETTE.ink} />
      <text x="300" y="338" fontFamily="system-ui" fontSize="34" fontWeight="800" fill={PALETTE.paper} textAnchor="middle">1</text>
      <text x="180" y="350" fontFamily="system-ui" fontSize="22" fontWeight="800" fill={PALETTE.paper} textAnchor="middle">2</text>
      <text x="420" y="345" fontFamily="system-ui" fontSize="22" fontWeight="800" fill={PALETTE.paper} textAnchor="middle">3</text>
      {/* Trophy */}
      <g transform="translate(300 200)">
        <path d="M-40 -50 h80 v40 a40 40 0 0 1 -80 0 z" fill={p.a} />
        <rect x="-12" y="-2" width="24" height="40" fill={p.a} />
        <rect x="-30" y="38" width="60" height="14" rx="4" fill={PALETTE.ink} />
        <path d="M-40 -42 q-30 0 -30 30 q0 18 30 22" stroke={p.a} strokeWidth="6" fill="none" strokeLinecap="round" />
        <path d="M40 -42 q30 0 30 30 q0 18 -30 22" stroke={p.a} strokeWidth="6" fill="none" strokeLinecap="round" />
        <text x="0" y="20" fontFamily="system-ui" fontSize="34" fontWeight="800" fill={PALETTE.paper} textAnchor="middle">★</text>
      </g>
      {/* Confetti */}
      <g>
        <rect x="80" y="80" width="10" height="10" fill={p.a} transform="rotate(20 85 85)" />
        <rect x="500" y="100" width="10" height="10" fill={PALETTE.accent} transform="rotate(-20 505 105)" />
        <circle cx="120" cy="160" r="6" fill={PALETTE.brand2} />
        <circle cx="480" cy="180" r="6" fill={p.a} />
        <rect x="180" y="60" width="10" height="10" fill={PALETTE.brand2} transform="rotate(40 185 65)" />
        <circle cx="430" cy="60" r="5" fill={PALETTE.accent} />
      </g>
    </Base>
  );
}

function EmptyCartScene(p: SP) {
  return (
    <Base {...p}>
      {/* Cart body */}
      <path d="M170 170 L210 170 L240 290 L450 290 L470 200 L240 200" fill="none" stroke={PALETTE.ink} strokeWidth="6" strokeLinejoin="round" strokeLinecap="round" />
      <circle cx="270" cy="330" r="22" fill={PALETTE.paper} stroke={PALETTE.ink} strokeWidth="6" />
      <circle cx="420" cy="330" r="22" fill={PALETTE.paper} stroke={PALETTE.ink} strokeWidth="6" />
      <circle cx="270" cy="330" r="6" fill={PALETTE.ink} />
      <circle cx="420" cy="330" r="6" fill={PALETTE.ink} />
      {/* Tilted books spilling beside */}
      <g transform="translate(110 240) rotate(-15)">
        <rect x="0" y="0" width="70" height="14" rx="3" fill={p.a} />
        <rect x="0" y="14" width="70" height="14" rx="3" fill={PALETTE.accent} />
        <rect x="0" y="28" width="70" height="14" rx="3" fill={PALETTE.brand2} />
      </g>
      {/* Sparkles */}
      <g fill={p.a} opacity="0.7">
        <path d="M340 230 l4 -10 l4 10 l10 4 l-10 4 l-4 10 l-4 -10 l-10 -4 z" />
        <path d="M380 250 l3 -7 l3 7 l7 3 l-7 3 l-3 7 l-3 -7 l-7 -3 z" />
      </g>
    </Base>
  );
}

function SupportScene(p: SP) {
  return (
    <Base {...p}>
      {/* Person */}
      <rect x="220" y="220" width="160" height="140" rx="20" fill={p.a} />
      <circle cx="300" cy="180" r="46" fill="#f4d4b1" />
      {/* Headset */}
      <path d="M254 175 a46 46 0 0 1 92 0" stroke={PALETTE.ink} strokeWidth="6" fill="none" />
      <rect x="246" y="170" width="12" height="22" rx="4" fill={PALETTE.ink} />
      <rect x="342" y="170" width="12" height="22" rx="4" fill={PALETTE.ink} />
      <path d="M354 192 q14 4 14 22 v18 q0 6 -6 6 h-10" stroke={PALETTE.ink} strokeWidth="6" fill="none" strokeLinecap="round" />
      <circle cx="293" cy="178" r="2" fill={PALETTE.ink} />
      <circle cx="307" cy="178" r="2" fill={PALETTE.ink} />
      <path d="M293 195 q7 6 14 0" stroke={PALETTE.ink} strokeWidth="3" fill="none" strokeLinecap="round" />
      {/* Chat bubbles around */}
      <g fill={PALETTE.accent}>
        <path d="M80 120 q0 -16 16 -16 h60 q16 0 16 16 v16 q0 16 -16 16 h-22 l-16 14 v-14 h-22 q-16 0 -16 -16 z" />
        <path d="M430 80 q0 -16 16 -16 h60 q16 0 16 16 v16 q0 16 -16 16 h-22 l-16 14 v-14 h-22 q-16 0 -16 -16 z" />
      </g>
      <g fill={PALETTE.paper}>
        <circle cx="105" cy="128" r="3" />
        <circle cx="125" cy="128" r="3" />
        <circle cx="145" cy="128" r="3" />
      </g>
      <text x="476" y="100" fontFamily="system-ui" fontSize="20" fontWeight="700" fill={PALETTE.paper} textAnchor="middle">?</text>
    </Base>
  );
}

function ReadingScene(p: SP) {
  return (
    <Base {...p}>
      {/* Armchair */}
      <path d="M150 360 L150 240 q0 -40 40 -40 h220 q40 0 40 40 v120 z" fill={PALETTE.accent} />
      <rect x="130" y="280" width="36" height="80" rx="10" fill={PALETTE.accent} />
      <rect x="434" y="280" width="36" height="80" rx="10" fill={PALETTE.accent} />
      {/* Person body */}
      <rect x="240" y="240" width="120" height="120" rx="20" fill={p.a} />
      <circle cx="300" cy="200" r="32" fill="#f4d4b1" />
      <path d="M280 192 q20 -20 40 0" stroke={PALETTE.ink} strokeWidth="5" fill="none" strokeLinecap="round" />
      <circle cx="294" cy="200" r="2" fill={PALETTE.ink} />
      <circle cx="306" cy="200" r="2" fill={PALETTE.ink} />
      <path d="M294 212 q6 5 12 0" stroke={PALETTE.ink} strokeWidth="2" fill="none" strokeLinecap="round" />
      {/* Open book */}
      <g transform="translate(300 300)">
        <path d="M-60 0 q0 -24 60 -24 q60 0 60 24 v40 q0 -16 -60 -16 q-60 0 -60 16 z" fill={PALETTE.paper} stroke={PALETTE.ink} strokeWidth="3" />
        <path d="M0 -24 v64" stroke={PALETTE.ink} strokeWidth="3" />
        <path d="M-46 -8 H-12 M-46 4 H-16 M12 -8 H46 M14 4 H42" stroke={PALETTE.muted} strokeWidth="3" strokeLinecap="round" />
      </g>
      {/* Floating sparkle */}
      <g fill={p.a}>
        <path d="M460 140 l4 -10 l4 10 l10 4 l-10 4 l-4 10 l-4 -10 l-10 -4 z" />
      </g>
    </Base>
  );
}
