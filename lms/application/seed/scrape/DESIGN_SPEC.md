# nexedu.org — Design Spec (extracted from live WordPress site)

> Captured: 2026-05-09  
> Source HTML: `D:\nexedu public site\scrape\html\home.html`  
> Live URL: <https://nexedu.org>

---

## 1) Brand identity

| Property | Value |
|----------|-------|
| Site name | **NEX Edu Classes** |
| Tagline (above the fold) | *One-Stop Destination For Commerce Students* |
| Brand wordmark | `NEX Edu` (white) + `Classes` (yellow gradient) |
| Tone | Modern, dark, premium, exam-focused |
| Logo | Wordmark only — no separate symbol on the site |
| Live phone | **+91 6290303823** |
| Live email | **support@nexedu.org** |
| Live address | **Girish Park, Kolkata, West Bengal** |
| Map link | <https://maps.app.goo.gl/2qMXjc9gqHNDk6Fm6> |

### Social handles (canonical)

| Network | URL |
|---------|-----|
| YouTube  | <https://www.youtube.com/@Nexedu_classes> |
| Instagram | <https://www.instagram.com/nexedu_classes/> |
| Telegram | <https://t.me/nex_edu> |
| WhatsApp channel | <https://whatsapp.com/channel/0029Vb8FQthC6Zvj82kFQH47> |
| WhatsApp DM | <https://wa.me/+916290303823> |
| Play Store | <https://play.google.com/store/apps/details?id=com.nexedu.classes> |

---

## 2) Colour palette (verbatim)

The current site uses **two scoped sections** with their own variables — a
**dark hero / master section** (`#NexEduMaster`) and a **dark footer**
(`#NexCustomFooter`). Both share the same dark navy background and yellow
brand accent, so use these tokens going forward:

| Token | Hex / value | Where it's used |
|-------|-------------|-----------------|
| `--brand-yellow` | **`#FACC15`** | Wordmark accent, primary CTA bg, footer dividers, link hover |
| `--brand-yellow-hover` | `#FDE047` | Primary CTA hover |
| `--brand-yellow-glow` | `rgba(250, 204, 21, 0.4)` | CTA box-shadow |
| `--brand-gradient` | `linear-gradient(135deg, #FACC15 0%, #F59E0B 100%)` | "Classes" wordmark gradient |
| `--brand-accent` | `#34D399` (Growth Green) | Search icon, ambient glow |
| `--dark-bg` / `--primary-bg` | **`#030712`** | Page background of hero & footer |
| `--dark-surface` | `rgba(255, 255, 255, 0.03)` | Search bar bg, card bg |
| `--dark-border` / `--border-color` | `rgba(255, 255, 255, 0.08)` | Subtle borders |
| `--dark-text-main` / `--text-main` | `#F9FAFB` | Primary text on dark |
| `--dark-text-dim` / `--text-dim` | `#9CA3AF` | Secondary text on dark |
| `--light-bg` | `#F8FAFC` | Light-mode sections (Why Us, What We Provide) |
| `--light-surface` | `#FFFFFF` | White cards inside light sections |
| `--light-border` | `#E2E8F0` | Borders inside light sections |
| `--light-text-main` | `#0F172A` | Headings inside light sections |
| `--light-text-dim` | `#475569` | Body text inside light sections |
| Star colour | `#F59E0B` | Trust-badge stars |
| Checkout primary (legacy WooCommerce) | `#007AFF` | Astra/Woo "place order" button |
| Checkout primary hover | `#0056B3` | |

> ⚠ The site also keeps Astra theme defaults (`--ast-global-color-0..7`) for
> WooCommerce/Elementor pages. They are **not** the brand palette — only the
> tokens above drive the public-facing experience.

---

## 3) Typography

| Family | Weights | Where |
|--------|---------|-------|
| **Plus Jakarta Sans** | 400, 500, 600, 700, 800, 900 | Hero & all `#NexEduMaster` text |
| **Roboto** | 400, 500, 700 | Footer body & links |
| **Montserrat** | 400, 600, 700, 800 | Footer headings (`<h3>`) |
| Astra default | — | Inherited by Astra widgets / WooCommerce blocks |

Loaded from Google Fonts:
```
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Roboto:wght@400;500;700&display=swap');
```

Hero title: `font-size: clamp(28px, 6vw, 64px); font-weight: 900; letter-spacing: -1px; line-height: 1.1; white-space: nowrap;`

---

## 4) Hero / Home (verbatim layout)

Section id: `#NexEduMaster` → contains a single `<section class="hero-section">`.

```
┌──────────────────────────────────────────────────────────────────┐
│  [pill]  👑 ONE-STOP DESTINATION FOR COMMERCE STUDENTS            │
│                                                                    │
│   ███ NEX Edu  ┃ Classes (gradient)                                │
│                                                                    │
│   ┌──────────── Search bar (glass) ────────────┐                  │
│   │  Searching for [BCom | CA, CMA | XI & XII Commerce | BSc.] │  │
│   └────────────────────────────────────────────┘                  │
│                                                                    │
│   [ Explore Courses → ]   [ Free Book Library 📖 ]                │
│                                                                    │
│   ★★★★½  Trusted by Commerce Students                              │
│                                                                    │
│   ─── JOIN OUR ACTIVE STUDENT COMMUNITY ───                        │
│   [WA] [YT] [Play] [TG]                                            │
└──────────────────────────────────────────────────────────────────┘
```

Visual ingredients:

- **Background**: `#030712` + `repeating-linear-gradient(45deg, rgba(255,255,255,.02) 0 1px, transparent 1px 20px)` mask; ambient blurred radial-gradient glows in yellow + green.
- **Pill above headline** (`commerce-highlight`): yellow text on `rgba(250,204,21,.1)` chip, 1px yellow border.
- **Headline**: `NEX Edu` in white, `Classes` in `--brand-gradient` (web-kit-text-fill: transparent).
- **Search bar** (`search-ui-bar`): glass card (`rgba(255,255,255,.02)`, `border 1px rgba(255,255,255,.08)`, `border-radius: 16px`, `backdrop-filter: blur(12px)`). Inside, a **typewriter** cycles through:
  ```
  ["BCom", "CA, CMA", "XI & XII Commerce", "BSc."]
  ```
  (animated cursor in `--brand-yellow`)
- **Primary CTA**: pill button, yellow bg `#FACC15`, black text, glow shadow.
- **Secondary CTA**: ghost button, transparent bg, 1px white border 8 % opacity.
- **Trust badge**: glass pill with 4½ amber `#F59E0B` stars.
- **Community footer**: thin top-border, label *"Join our active student community"*, four 40×40 rounded-square social buttons.

JS file (inline at bottom of `home.html`) drives the typewriter; rotation
and timing constants:

```js
const words = ["BCom", "CA, CMA", "XI & XII Commerce", "BSc."];
let typingSpeed = 100; // ms
```

---

## 5) Other home sections (in order)

1. **Why Commerce Students Choose Us** (`features-section`)  
   4-card grid on light bg.
   Cards: *Premium Content* · *Friendly Fees* · *All-in-One Hub* · *Hybrid Learning*  
   Card icons: `fa-chart-line`, `fa-wallet`, `fa-rocket`, `fa-chalkboard-teacher`.
2. **What We Provide** (`provide-section`)  
   - 6 inline check-list bullets (`fa-check-circle`):
     - Practical Problem Solving · Daily Class Backup · Doubt Clearing Sessions · Exam Suggestion Papers · Premium Study Materials · Quick Revision Sheets
   - 4 detail cards: *Academic Excellence*, *Cross-Platform Access*, *Specialized Materials*, *Expert Faculty Support*.  
     Each card has a yellow icon top-border and `fa-graduation-cap`, `fa-laptop-code`, `fa-book-reader`, `fa-comments`.
3. **Latest Offers** — WooCommerce product slider (live courses).
4. **Achievements** — Elementor counters/grid.
5. **Recent Posts** — 6 most-recent blog cards (auto-pulled from WP REST).

---

## 6) Footer (verbatim)

Section id: `#NexCustomFooter` (tag-isolated to bypass Astra/Elementor styles).

**Background** `#030712` · **top border** `rgba(255,255,255,.08)` · **container** `max-width: 1200px; padding: 0 25px`.

**Layout** — CSS Grid `repeat(auto-fit, minmax(240px, 1fr))`, gap `40px 30px`, four columns on desktop, single column on mobile.

| Col | Heading | Items |
|----|---------|-------|
| 1 | **NEX Edu Classes** + tagline *"Shaping Minds, Building Futures. Your reliable partner for college and school coaching in Kolkata."* + 5 social icons | YouTube · Telegram · WhatsApp · Instagram · Super Profile (`fa-user-circle`) |
| 2 | **Courses** | Courses · News & Updates · Class Schedules · Super Profile |
| 3 | **Useful Links** | Order Tracking · Refund Policy · Terms & Conditions · Contact Us · Privacy Policy · Shipping Policy |
| 4 | **Get In Touch** | 📍 Girish Park, Kolkata, WB · 📞 +91 6290303823 · ✉ support@nexedu.org |

Each `<h3>` has a 40 × 3 px yellow underline (`::after`).  
Each link icon is `--brand-yellow`.  
Link hover: shifts right 5 px and turns yellow.  
Social icons: 40 × 40 circle, `rgba(255,255,255,.05)` bg, white-icon → on hover bg becomes `--brand-yellow` and icon turns black.

**Copyright bar**:  
```
© 2026 NEX Edu Classes. | All Rights Reserved.
```
Centered, 14 px, dim grey, top divider `1px solid rgba(255,255,255,.08)`.

---

## 7) Tokens for our Tailwind config (drop-in)

```ts
// tailwind.config.ts → theme.extend.colors.nex
nex: {
  bg:        '#030712', // dark mode hero/footer
  surface:   '#0B1120', // optional darker surface
  ink:       '#F9FAFB', // text on dark
  muted:     '#9CA3AF', // dim text
  line:      'rgba(255,255,255,0.08)',

  // Light-section overrides (Why Us, What We Provide)
  lightBg:   '#F8FAFC',
  lightSurface: '#FFFFFF',
  lightInk:  '#0F172A',
  lightMuted:'#475569',
  lightLine: '#E2E8F0',

  // Yellow brand
  brand:        '#FACC15',
  brandHover:   '#FDE047',
  brandGlow:    'rgba(250,204,21,0.4)',
  brandGrad:    'linear-gradient(135deg, #FACC15 0%, #F59E0B 100%)',

  // Accents
  accent:    '#34D399', // green
  star:      '#F59E0B', // amber stars
}
```

---

## 8) Iconography

The live site loads **Font Awesome 6.4.0** (free) from cdnjs:

```html
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
```

Icons used in the captured markup:
`fa-crown`, `fa-search`, `fa-arrow-right`, `fa-book-open`, `fa-star`,
`fa-star-half-alt`, `fa-whatsapp`, `fa-youtube`, `fa-google-play`,
`fa-telegram-plane`, `fa-instagram`, `fa-user-circle`, `fa-map-marker-alt`,
`fa-phone`, `fa-envelope`, `fa-chart-line`, `fa-wallet`, `fa-rocket`,
`fa-chalkboard-teacher`, `fa-check-circle`, `fa-graduation-cap`,
`fa-laptop-code`, `fa-book-reader`, `fa-comments`.

For our Next.js build prefer SVGs (lucide / heroicons) but the names above
map 1:1 if you want to stay on Font Awesome.

---

## 9) WordPress stack (for reference)

- Theme: **Astra** (`--ast-*` CSS variables)
- Page builder: **Elementor**
- Commerce: **WooCommerce** (`/cart`, `/checkout`, `/order-tracking`, `/login`)
- Forms: **Ninja Forms** (`#admission-form-custom`)
- Filtering: **wpc-filters-open** (PWB filter plugin)
- Misc: Meta Pixel, OneSignal push tag, Cloudflare CDN

These tell us what feature-parity the current users expect — full e-commerce,
free-resource gating, blog, admission form, push.
