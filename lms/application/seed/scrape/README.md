# nexedu.org scrape — captured 2026-05-09

Everything pulled from the live WordPress site (`https://nexedu.org`) so we
can rebuild it in the new Next.js storefront without keeping a dependency on
the old WP install.

```
scrape/
├── DESIGN_SPEC.md          ← brand palette, fonts, hero & footer breakdown
├── BLOG_INDEX.md           ← table of every captured post + local file link
├── README.md               ← this file
├── api/                    ← raw WP REST API JSON (input for the migrator)
│   ├── categories.json     (11 categories)
│   ├── tags.json + tags_p2..p6.json   (504 tags total)
│   ├── users.json          (1 author: "NEX Edu")
│   ├── posts_p1.json       (43 posts, _embed=author/term/featuredmedia)
│   ├── pages_p1.json       (19 pages incl. /cart, /checkout, /e-library, …)
│   └── media_p1..p3.json   (291 media items — featured images & uploads)
├── html/                   ← raw HTML for hero/footer/legal page reference
│   ├── home.html           (the home page – source of DESIGN_SPEC tokens)
│   ├── courses.html
│   ├── e-library.html
│   ├── contact.html / contact-us.html
│   ├── refund-policy.html
│   ├── privacy-policy.html
│   ├── shipping-policy.html
│   ├── terms-conditions.html
│   ├── news-updates.html
│   ├── admission-form-custom.html
│   ├── payment-successful-unlock-your-learning-experience.html
│   ├── class-schedules-nex-edu-classes.html
│   ├── how-to-enroll-in-nex-edu-classes.html
│   ├── sem-6-cbcs-results-bcom-nex-edu-classes.html
│   └── super-profile-nex-edu-classes.html
├── pages/                  ← every WP page, body extracted into Markdown
├── blogs/                  ← every blog post (43 .md files w/ YAML front-matter)
└── images/                 ← all featured/media files (~291 binaries)
```

## How to use this dump

### 1) Re-skin the new Next.js storefront

Open `DESIGN_SPEC.md` and copy the colour tokens into
`D:\nexedu public site\frontend\tailwind.config.ts` under
`theme.extend.colors.nex`. The dump already includes the dark hero +
yellow accent palette (`#030712`, `#FACC15`) and the four-column footer
markup so we can mirror it 1-for-1.

### 2) Import the blog into the new LMS

```bash
cd D:\lms web app nex edu
php index.php cli_migrate wp https://nexedu.org      # imports /wp-json/wp/v2/* into blog_*
php index.php cli_migrate wp_redirects               # writes wp_redirects.{map,htaccess}
```

The migrator reads the same JSON shapes we already saved here, so if the
network goes down you can also point it at `scrape/api/posts_p1.json` and
extend the script to read from disk.

### 3) Rebuild + redeploy the storefront

```powershell
pwsh -File "D:\nexedu public site\deploy\build-and-upload.ps1" `
  -FtpHost ftp.nexedu.org -FtpUser u… -FtpPass '…'
```

## Captured stats

| Asset            | Count |
|------------------|------:|
| Blog posts       | **43** |
| Static pages     | **19** |
| Categories       | **11** |
| Tags             | **504** |
| Authors          | 1 |
| Media files      | 291 (downloaded into `images/`) |

## Notes & gotchas

- The host (Hostinger + Cloudflare) starts returning **403 Forbidden** to
  rapid scripted requests. The PowerShell scrapers in this folder use a
  desktop UA + `Referer` header + ≥ 2 s spacing between hits and that works
  reliably.
- `/about/` and `/terms-and-conditions/` aren't real WP pages on the live
  site. The actual slugs are `/contact-us/` and `/terms-conditions/`
  respectively (see `pages_p1.json`).
- The site has a single author (`NEX Edu`, id 1). All posts will inherit
  that during migration.
- The "About" content lives inside the homepage and the `Why Us` /
  `What We Provide` sections; there is no separate `/about` page to import.
- Cart/checkout pages are WooCommerce and tightly coupled to plugins —
  they are **not** migrated as pages; we rebuild them in Next.js.
