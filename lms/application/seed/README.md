# LMS Seed Data

This folder ships pre-baked content used by the **Website Builder** and the
**WordPress migration** tooling so a freshly deployed LMS can be turned into
a fully-branded Nex EDU storefront with one click.

## What's inside

```
seed/
├── README.md                       (this file)
├── website_builder_seed.sql        (60 brand fields → Website Builder)
└── scrape/
    ├── api/                        (raw WordPress REST JSON: posts, pages, tags, categories, media)
    ├── images/                     (253 scraped media files, ~96 MB)
    ├── DESIGN_SPEC.md              (extracted brand spec from nexedu.org)
    └── BLOG_INDEX.md               (table of all 43 captured posts)
```

## Three ways to load the data

### A. One click from the admin UI (recommended)

1. Log in as a super-admin.
2. Open **Website Builder** in the sidebar.
3. Click **"Seed brand defaults"** → fills colors, fonts, hero, footer, contact.
4. Click **"Import scraped blogs"** → reads from `seed/scrape/` and inserts
   categories, tags, posts and copies cover images to `uploads/blog/wp/`.

Both actions are idempotent — safe to re-run.

### B. CLI on the server

```bash
cd /path/to/lms
php index.php cli_migrate seed_wb
php index.php cli_migrate scrape_import application/seed/scrape
```

### C. Pure SQL (no PHP CLI access needed)

For shared hosting where you only have phpMyAdmin:

1. Import `website_builder_seed.sql` via phpMyAdmin → "Import" tab.
2. For blog content, use option A or B above (cover images need PHP for the
   file copy step; SQL alone can't move binaries).

## Re-importing after WordPress updates

If `nexedu.org` adds new posts, replace `seed/scrape/api/posts_p1.json` and
the matching media JSONs with fresh scrapes (the original PowerShell
scrape script lives in the chat history) and re-run option A or B. Existing
posts with the same slug will be **updated**, not duplicated.
