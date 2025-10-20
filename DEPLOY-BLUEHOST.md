CAHOW – Bluehost Deployment Options

Overview
- Easiest (recommended for beginners): WordPress plugin included in this repo at `wordpress/cahow-wp/`.
- Alternative (advanced): Run the existing Node.js full‑stack app on a Bluehost VPS/Dedicated plan that supports Node apps.

Option A — WordPress Plugin (Shared hosting friendly)
1) Install WordPress (Bluehost marketplace → My Sites → Create Site).
2) Build the plugin zip or use the one provided:
   - Provided: `dist/cahow-wp-plugin.zip` (already built).
   - Or build locally: `bash scripts/package-wp-plugin.sh` (requires zip tool) → upload the produced file.
3) WordPress Admin → Plugins → Add New → Upload Plugin → choose the zip → Install Now → Activate.
4) The plugin auto‑creates pages:
   - /home → Home (hero + latest jobs + featured experts)
   - /jobs → Job listings and search (budget/time/urgent filters)
   - /post-a-job → Post a job with attachments (login required)
   - /freelancers → Directory of freelancers (budget/rating/verified filters)
   - /profile → Profile editor
   - /my-jobs → Manage your jobs (mark complete/cancel/reopen)
   - /my-bids → See your bids (withdraw pending)
   - /services → Services marketplace (filters)
   - /list-a-service → Create a service (login required)
5) Settings → Reading → Set “Your homepage displays” to “A static page” and choose “Home”. Save.
6) Appearance → Menus → Add the pages above to your main menu. Save.
7) Users → Add new users and assign roles:
   - “CAHOW Client” → can post jobs
   - “CAHOW Freelancer” → can submit bids and maintain a profile
8) Add categories at WP Admin → Posts → Categories (taxonomy “Categories” under the CAHOW menu items) and use them in job forms.
   - Or use CAHOW → Import Categories to insert a sensible default set.
9) Permalinks: Settings → Permalinks → “Post name”. Save to refresh rewrites.

 Notes & Customization
- Styles: The plugin loads a small, brand‑colored stylesheet at `wordpress/cahow-wp/assets/style.css` — adjust as needed.
- Data: The Jobs page supports richer filters (budget range, time posted, urgent). The Freelancers page supports budget, rating, and verified filters. Use the “CAHOW Freelancer” role for people you want to appear in the directory and add profile details under the user profile.
 - Categories: Use CAHOW → Import Categories to load a default set with icons. Edit icons per category under the Categories screen.
 - Reviews: Job pages include a review form for the job owner’s profile; ratings aggregate into the freelancer directory.
- SEO/Analytics: Use standard WP plugins (Yoast/RankMath; Site Kit or Umami via theme header).
- Security: Nonces are used for job/bid forms. Ensure your WordPress stays up‑to‑date.

Option B — Node.js App on Bluehost (advanced)
Prereqs: Bluehost VPS or Dedicated plan with Node.js support and SSH, Node 22+.

Steps
1) SSH into the server. Upload this repo to your app directory.
2) Install system/node deps:
   - Install Node 22 (nvm recommended) and pnpm: `corepack enable` then `corepack prepare pnpm@10 --activate`.
3) Set env vars in a `.env` file (copy `.env.example` and edit):
   - DATABASE_URL (MySQL credentials from Bluehost)
   - JWT_SECRET
   - OAUTH_SERVER_URL / VITE_* if you keep OAuth; otherwise remove auth or replace.
   - BUILT_IN_FORGE_API_URL / BUILT_IN_FORGE_API_KEY if using LLM/storage helpers.
4) Install and build:
   - `pnpm install`
   - `pnpm db:push` (if running Drizzle migrations)
   - `pnpm build`
5) Configure a Node app in the Bluehost panel (or PM2 via SSH):
   - Startup file: `dist/index.js`
   - Working dir: repo root
   - Node version: 22.x
   - Environment: load vars from `.env`
6) Point your domain/subdomain to the app (reverse proxy in Bluehost’s Node App tool) and ensure the public client is served from `dist/public` by the server (already configured).

Caveats
- Shared Bluehost plans do not run persistent Node apps; use WP plugin instead.
- The current OAuth (custom) won’t be available by default on Bluehost; prefer WP auth when using the plugin.
