# Progress Log

## 2026-12-19 — Auto-import for Jobs (Adzuna) and Events (Ticketmaster), admin-configurable sync interval

**What changed and why:** Admin wanted public data (businesses, jobs, events) auto-populated.
Business Directory already had this via the existing Lead Finder (Google Places) import flow.
Built the equivalent for Jobs and Events using free public APIs, since Eventbrite's public
search API is dead (shut down 2019) — Ticketmaster Discovery API was the live free alternative.

- `jobs:fetch` — pulls job postings from Adzuna (Canada) for active cities into `job_listings`,
  dedupes via new `external_source`/`external_id` columns.
- `events:fetch` — pulls upcoming events from Ticketmaster Discovery API (CA) for active cities
  into `events`, same dedupe pattern.
- Both ride the same create-new-record-skip-duplicates pattern as the existing `news:fetch`.
- Admin can control how often each syncs from **Site Settings → Data Sync (Jobs & Events)**
  (hourly / 3h / 6h / 12h / daily / disabled). Both commands tick hourly via the scheduler but
  self-throttle against the chosen interval (stored in `settings` table + a last-run
  timestamp), so changing the dropdown takes effect on the next hourly tick — no deploy, no
  schedule-cache clear.

**Files changed:**
- `app/Services/AdzunaService.php`, `app/Services/TicketmasterService.php` (new)
- `app/Console/Commands/FetchJobs.php`, `app/Console/Commands/FetchEvents.php` (new)
- `app/Models/Job.php`, `app/Models/Event.php` — added `external_source`/`external_id` to fillable
- `database/migrations/2026_12_19_122648_...` and `..._122649_...` — add those columns (unique together)
- `config/services.php` — added `adzuna` and `ticketmaster` config blocks
- `bootstrap/app.php` — scheduled both commands hourly
- `app/Filament/Pages/SiteSettings.php` — new "Data Sync" section + settings wiring

**What's left:**
- Production `.env` still needs `ADZUNA_APP_ID`, `ADZUNA_APP_KEY`, `TICKETMASTER_API_KEY` set
  (not committed — see CLAUDE.md rule on secrets) before the commands will do anything live.
- Adzuna account is currently on free **test tier (25 calls total, not recurring)** — needs a
  card added on their dashboard to unlock the real free tier (5,000 calls/month) before this
  can run unattended on a schedule without hitting a wall.
- Ticketmaster API key not yet obtained — events:fetch is wired and tested logically (throttle,
  dedupe) but never called the live Ticketmaster endpoint yet.
- Once both keys are live in production `.env`, confirm `php artisan schedule:list` picks up
  `jobs:fetch` / `events:fetch` and do one supervised manual run on the VPS before trusting the
  scheduler unattended.
