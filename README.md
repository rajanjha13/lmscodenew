# LMS Code New (Multi-Client Template)

Contains the complete LMS + Storefront stack ready for Coolify deployment:

- `lms/` — CodeIgniter 3 LMS (LiveKit HD, 3-step Teacher Studio, Participants & Moderation, OPcache, Redis sessions/cache, auto `database/schema.sql` initialization)
- `storefront-ecommerce/` — Next.js Ecommerce Storefront
- `storefront-non-ecommerce/` — Vite/React Non-Ecommerce Storefront

## Quick Coolify Deployment (New Client)
1. Create **MySQL** and **Redis** resources in the client's Coolify project.
2. Deploy `lms/` with Base Directory `/lms` and set Environment Variables:
   - `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` (tables auto-create on first boot from `lms/database/schema.sql`)
   - `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`
   - `LIVEKIT_WS_URL`, `LIVEKIT_API_KEY`, `LIVEKIT_API_SECRET`
3. Attach a Persistent Volume for `/app/uploads` so uploaded media persists across rebuilds.
4. Deploy either `storefront-ecommerce/` or `storefront-non-ecommerce/` depending on the client's plan.
