CAHOW WordPress Bundle

One repository containing everything needed to install CAHOW on WordPress:

- CAHOW Theme (styling): `wordpress/cahow-theme` (+ zip at `dist/cahow-theme.zip`)
- CAHOW Plugin (features): `wordpress/cahow-wp` (+ zip at `dist/cahow-wp-plugin.zip`)
- One‑Zip Installer Plugin: `wordpress/cahow-bundle` (+ zip at `dist/cahow-bundle.zip`)

Quickest Install (single zip)
1) Build the bundle (or use the prebuilt zip in `dist/` if present):
   - macOS/Linux: `bash scripts/package-bundle.sh`
2) WordPress → Plugins → Add New → Upload Plugin
3) Upload `dist/cahow-bundle.zip`, Install, Activate.
4) Done. Theme + plugin installed/activated, pages + menus created, Home set, permalinks set, categories seeded, demo content added.

Alternate Install (theme + plugin separately)
1) Theme: Appearance → Themes → Add New → Upload → `dist/cahow-theme.zip` → Activate
2) Plugin: Plugins → Add New → Upload → `dist/cahow-wp-plugin.zip` → Activate
3) (Optional) Demo content: Install “One Click Demo Import”, then Appearance → Import Demo Data → CAHOW Starter
4) If needed, import pages: Tools → Import → WordPress → upload `wordpress/cahow-wp/demo/pages.xml`

Local Packaging
- Theme zip: `bash scripts/package-wp-theme.sh` → `dist/cahow-theme.zip`
- Plugin zip: `bash scripts/package-wp-plugin.sh` → `dist/cahow-wp-plugin.zip`
- All‑in‑one bundle: `bash scripts/package-bundle.sh` → `dist/cahow-bundle.zip`

Repo Structure
- `wordpress/cahow-theme`: minimal brand theme (Elementor‑friendly) with CAHOW colors and front page template
- `wordpress/cahow-wp`: full marketplace plugin (jobs, bids, services, profiles, messages, favorites, reviews, reports, Elementor widgets)
- `wordpress/cahow-bundle`: installer plugin that deploys theme + plugin and auto‑configures pages/menus
- `dist/`: packaged zips after running scripts
- `scripts/`: packaging scripts

Importing to GitHub
1) Create a new empty GitHub repository (no README/license yet)
2) In this project folder:
   - `git init`
   - `git add .`
   - `git commit -m "Initial import"`
   - `git branch -M main`
   - `git remote add origin https://github.com/your-user/your-repo.git`
   - `git push -u origin main`

GitHub Actions (optional)
- A workflow is included to package zips on push: see `.github/workflows/package.yml`.
  Artifacts appear under the workflow run for easy download.

# cahowcf
