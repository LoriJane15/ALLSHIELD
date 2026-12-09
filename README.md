# SHIELD

Laravel 12 rebuild of the legacy raw-PHP SHIELD platform — a Philippine multi-agency
ELCAC portal (Davao del Sur) tracking **Former Rebel (FR)** reintegration and the
**RCSP / IMPLAN** barangay community-support workflow.

Legacy app being replaced: `../shield` (procedural PHP + PDO, SkyDash Bootstrap template).

## Stack

Laravel 12 · PHP 8.2 · Blade · Tailwind v3 + Vite · Leaflet · MySQL/MariaDB.
Auth is **username-based** (Breeze, adapted) — there is no self-registration,
no email on file, and no email password reset. The Super Admin provisions accounts.

## Setup

Requires PHP 8.2+, Composer, Node 18+, and MySQL/MariaDB (XAMPP is fine).

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Set the database block in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_DATABASE=shield_db
DB_USERNAME=root
DB_PASSWORD=
FILESYSTEM_DISK=public

# Source DB for the one-off legacy import
LEGACY_DB_DATABASE=kp_datacenter
LEGACY_DB_USERNAME=root
LEGACY_DB_PASSWORD=
```

Then:

```bash
mysql -u root -e "CREATE DATABASE shield_db CHARACTER SET utf8mb4"
mysql -u root -e "CREATE DATABASE kp_datacenter CHARACTER SET utf8mb4"
mysql -u root kp_datacenter < "../shield/Database/kp_datacenter (6).sql"

php artisan migrate
php artisan import:legacy --fresh   # transforms kp_datacenter -> shield_db
php artisan storage:link
npm run build
php artisan serve
```

## Document Text Editor (Docker / ONLYOFFICE Docs)

ALLSHIELD integrates a self-hosted **ONLYOFFICE Docs** server (`onlyoffice/documentserver:latest`) via Docker so authorized officers can open, edit, auto-save, print, and download official `.docx` drafts directly in the browser.

If ONLYOFFICE is disabled (`ONLYOFFICE_ENABLED=false`), missing its URL/JWT secret, or temporarily unreachable, draft previews automatically fall back to the built-in HTML preview and `.docx`/PDF downloads without breaking the workflow.

### Supported Documents & Generation Modes

| Module | Document | Scope / Storage Path (under `storage/app/private/`) | Generation Method |
|---|---|---|---|
| **39th IB** | Custodial Debriefing Report (CDR) | `ib39-cdr` → `onlyoffice/drafts/ib39-cdr/{id}/draft.docx` | Native `.docx` via `CdrDraftDocxService` (PHPWord — instant, native Word headers/footers & tables) |
| **39th IB** | FEA Drafts (TIR, CVIF, PTIS, Justification) | `ib39-fea` → `onlyoffice/drafts/ib39-fea/{id}/draft.docx` | Async HTML → `.docx` via ONLYOFFICE `ConvertService.ashx` |
| **JAPIC** | JAPIC Certification | `japic-certification` → `onlyoffice/drafts/japic-certification/{id}/draft.docx` | Async HTML → `.docx` via ONLYOFFICE `ConvertService.ashx` |
| **PSWDO** | E-CLIP Enrollment Form | `pswdo/enrollments/{id}/drafts/eclip_enrollment_form.docx` | Native `.docx` via `EclipDraftDocxService` (PHPWord — instant) |
| **PSWDO** | Initial Interview Form | `pswdo-initial-interview` → `onlyoffice/drafts/pswdo-initial-interview/{id}/draft.docx` | Async HTML → `.docx` via ONLYOFFICE `ConvertService.ashx` |
| **PSWDO** | Profiling Interview Form | `pswdo-profiling-interview` → `onlyoffice/drafts/pswdo-profiling-interview/{id}/draft.docx` | Async HTML → `.docx` via ONLYOFFICE `ConvertService.ashx` |
| **PSWDO** | Endorsement Letter | `pswdo-endorsement-letter` → `onlyoffice/drafts/pswdo-endorsement-letter/{id}/draft.docx` | Async HTML → `.docx` via ONLYOFFICE `ConvertService.ashx` |

**How editing & auto-save behave:**
- Drafts open in **Word Editor (Auto-Save)** mode for authorized editors and **Read-Only View** once the record is finalized/completed (save callbacks to finalized documents are rejected with HTTP `409`).
- When ONLYOFFICE saves (`status: 2` on close or `status: 6` on force-save), Laravel validates the JWT, downloads the edited `.docx` (max 20 MB, verified ZIP/DOCX signature), writes it to private storage, and sets `"custom_edited": true` in the companion `.meta.json`.
- If the structured form fields are later updated after manual Word edits, the editor displays a notice with a **Regenerate from Form** button so the officer can either keep their manual Word edits or rebuild the `.docx` from the latest form data.

### How the Components Connect

Understanding the three network hops prevents almost all configuration issues:

```text
1. Browser ──────► ONLYOFFICE_URL (e.g. http://localhost:8082)
                   Loads /web-apps/apps/api/documents/api.js and editor UI.

2. ONLYOFFICE ───► ONLYOFFICE_INTERNAL_APP_URL (e.g. http://host.docker.internal:8000)
   Container       Fetches .docx files (/onlyoffice/.../file?token=...),
                   fetches temp HTML (/onlyoffice/convert-source/{uuid}?token=...),
                   and POSTs auto-save callbacks (/onlyoffice/.../callback).

3. Laravel ──────► ONLYOFFICE_URL (e.g. http://localhost:8082)
                   Calls /ConvertService.ashx and downloads saved/converted .docx files.
                   (Download host/port must match ONLYOFFICE_URL exactly for SSRF protection.)
```

---

### Prerequisites

1. **Docker**
   - **Windows / macOS:** [Docker Desktop](https://www.docker.com/products/docker-desktop/) running with at least **4 GB RAM** allocated (ONLYOFFICE bundles PostgreSQL, RabbitMQ, Nginx, and document converters inside the container; image size is ~3.5 GB).
   - **Linux:** Docker Engine + Docker Compose v2 plugin (`docker compose version`).
2. **PHP `zip` extension & Composer packages**
   - Required by `phpoffice/phpword` to generate native `.docx` drafts.
   - Verify the extension is enabled:
     - **Windows (PowerShell):** `php -m | Select-String zip`
     - **macOS / Linux:** `php -m | grep -i zip`
   - If missing on XAMPP/Windows, open `php.ini`, uncomment `extension=zip`, and restart PHP/Apache.
   - Ensure dependencies are installed: `composer install`.
3. **Available local ports**
   - `8000` for Laravel (default `php artisan serve` port)
   - `8082` for ONLYOFFICE Docs (configurable via `ONLYOFFICE_PORT`)

---

### Step 1: Generate a Shared JWT Secret

Both Laravel (`config/onlyoffice.php`) and the Docker container (`docker-compose.onlyoffice.yml`) must share the **exact same** HMAC-SHA256 secret (`ONLYOFFICE_JWT_SECRET`). Generate a 64-character random hex secret:

```bash
# Works on Windows (PowerShell/CMD), macOS, and Linux (uses PHP)
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Copy the output string for the next step.

---

### Step 2: Configure `.env`

Open `.env` in the repository root and set `APP_URL` and the ONLYOFFICE variables:

```dotenv
APP_URL=http://127.0.0.1:8000

# Self-hosted ONLYOFFICE Docs for live .docx draft editing
ONLYOFFICE_ENABLED=true
ONLYOFFICE_PORT=8082
ONLYOFFICE_URL="http://localhost:8082"
ONLYOFFICE_INTERNAL_APP_URL="http://host.docker.internal:8000"
ONLYOFFICE_JWT_SECRET="paste-your-64-char-generated-secret-here"
```

#### Complete Environment Variable Reference (`config/onlyoffice.php` & `docker-compose.onlyoffice.yml`)

| Variable | Required | Default | Description |
|---|---|---|---|
| `ONLYOFFICE_ENABLED` | Yes | `false` | Master toggle. Must be `true` (and `ONLYOFFICE_URL` + `ONLYOFFICE_JWT_SECRET` non-empty) to activate the Word editor. |
| `ONLYOFFICE_PORT` | No | `8082` | Host port mapped to container port `80` in `docker-compose.onlyoffice.yml` (`${ONLYOFFICE_PORT:-8082}:80`). |
| `ONLYOFFICE_URL` | Yes | `http://localhost:8082` | URL reachable by **both the user's browser and Laravel**. Must match `ONLYOFFICE_PORT`. Do **not** mix `localhost` and `127.0.0.1` — keep it consistent. |
| `ONLYOFFICE_INTERNAL_APP_URL` | Yes | `http://host.docker.internal:8000` | Base URL **inside the ONLYOFFICE Docker container** that routes back to Laravel. `OnlyOfficeService::toInternalUrl()` automatically rewrites `APP_URL` to this base URL for file downloads, conversion sources, and callbacks. |
| `ONLYOFFICE_JWT_SECRET` | Yes | *(empty in Laravel; `change-this-onlyoffice-secret` in Compose)* | Shared HS256 signing secret read automatically by both Laravel and `docker-compose.onlyoffice.yml`. If left empty in `.env`, Laravel disables ONLYOFFICE. |
| `ONLYOFFICE_JWT_HEADER` | No | `Authorization` | HTTP header name for JWT tokens. Must match `JWT_HEADER` in `docker-compose.onlyoffice.yml` (leave at default `Authorization`). |
| `ONLYOFFICE_CALLBACK_TIMEOUT` | No | `15` | Timeout in seconds for Laravel HTTP requests to ONLYOFFICE (`ConvertService.ashx` and edited `.docx` downloads). Increase to `30`–`45` on slower machines. |

#### Choosing the Right URLs for Your Local Server Setup

| How You Run Laravel | `APP_URL` | `ONLYOFFICE_URL` | `ONLYOFFICE_INTERNAL_APP_URL` |
|---|---|---|---|
| `php artisan serve --host=0.0.0.0 --port=8000` (recommended) | `http://127.0.0.1:8000` | `http://localhost:8082` | `http://host.docker.internal:8000` |
| `php artisan serve --host=0.0.0.0 --port=8080` (custom port) | `http://127.0.0.1:8080` | `http://localhost:8082` | `http://host.docker.internal:8080` |
| XAMPP / Apache / Nginx on port `80` (root `http://localhost`) | `http://localhost` | `http://localhost:8082` | `http://host.docker.internal` |
| XAMPP / Apache in a subfolder (e.g. `http://localhost/allshield/public`) | `http://localhost/allshield/public` | `http://localhost:8082` | `http://host.docker.internal/allshield/public` |
| LAN testing from other PCs (host IP e.g. `192.168.1.50`) | `http://192.168.1.50:8000` | `http://192.168.1.50:8082` | `http://192.168.1.50:8000` (or `http://host.docker.internal:8000`) |

> **Important (Laragon / Herd / Valet `.test` domains):** Custom local hostnames like `http://allshield.test` are resolved by your host's DNS/hosts file, **not** inside the Docker container. Either serve via `php artisan serve --host=0.0.0.0 --port=8000` with `http://host.docker.internal:8000`, or map the domain to `host-gateway` under `extra_hosts` in `docker-compose.onlyoffice.yml`.

---

### Step 3: Start the ONLYOFFICE Docker Container

From the repository root (where `.env` and `docker-compose.onlyoffice.yml` live), start the container:

```bash
docker compose -f docker-compose.onlyoffice.yml up -d
```

What `docker-compose.onlyoffice.yml` configures automatically:
- **Container name:** `allshield-onlyoffice-docs` (`restart: unless-stopped`)
- **JWT enforcement:** `JWT_ENABLED=true`, `JWT_HEADER=Authorization`, `JWT_IN_BODY=true`, and `JWT_SECRET` read from `ONLYOFFICE_JWT_SECRET` in `.env`
- **Local/private network access:** `ALLOW_PRIVATE_IP_ADDRESS=true` and `ALLOW_META_IP_ADDRESS=true` so ONLYOFFICE is allowed to fetch drafts from and post callbacks to `host.docker.internal` and private LAN IPs
- **Host gateway mapping:** `extra_hosts: ["host.docker.internal:host-gateway"]` (required on Linux and safe on Windows/macOS)
- **Persistent volumes:** `onlyoffice_data` (`/var/www/onlyoffice/Data`) and `onlyoffice_logs` (`/var/log/onlyoffice`)

Wait **30–90 seconds** on the first startup while ONLYOFFICE downloads the image and initializes its internal PostgreSQL, RabbitMQ, and converter services.

---

### Step 4: Start Laravel Reachable from Docker

Clear cached config so Laravel picks up the `.env` changes, then start the server bound to `0.0.0.0` (all interfaces) — **not** `127.0.0.1` alone — so Docker can connect to port `8000`:

```bash
php artisan config:clear
php artisan serve --host=0.0.0.0 --port=8000
```

> **Windows Firewall note:** When you run `php artisan serve --host=0.0.0.0 --port=8000` for the first time, Windows Defender Firewall may prompt you to allow `php.exe`. Allow access on **Private networks** (or add an inbound rule for TCP port `8000` on Private/WSL networks) so the Docker container can reach Laravel.

> **Concurrency note:** HTML-to-DOCX drafts use asynchronous polling (`/onlyoffice-drafts/{scope}/{entityId}/poll-convert`) specifically so they do not deadlock single-threaded `php artisan serve` on Windows. On Linux/macOS, you can also uncomment `PHP_CLI_SERVER_WORKERS=4` in `.env` for faster parallel handling.

---

### Step 5: Verify Every Hop Before Opening the Editor

Run these checks from the repository root to confirm everything is wired up correctly:

**1. Check the container is running:**
```bash
docker ps --filter name=allshield-onlyoffice-docs
```
Expected: `STATUS` shows `Up ...` and `PORTS` shows `0.0.0.0:8082->80/tcp`.

**2. Check ONLYOFFICE health from your host:**
```powershell
# Windows PowerShell
(Invoke-WebRequest -UseBasicParsing http://localhost:8082/healthcheck).Content
```
```bash
# macOS / Linux / Git Bash
curl -s http://localhost:8082/healthcheck
```
Expected: `true` (if it fails or returns `false`, wait another 30 seconds and retry while the container finishes booting).

**3. Check the editor API script loads:**
Open `http://localhost:8082/web-apps/apps/api/documents/api.js` in your browser (or `curl -I`). Expected: HTTP `200 OK` JavaScript response.

**4. Check the container can reach Laravel (most important check):**
```bash
docker exec allshield-onlyoffice-docs curl -sI http://host.docker.internal:8000/up
```
Expected: `HTTP/1.1 200 OK` (Laravel's built-in `/up` health route). If this hangs or returns `Connection refused`, ONLYOFFICE cannot fetch documents or save edits — see the troubleshooting table below.

**5. (Optional) Run the automated ONLYOFFICE feature test suite:**
```bash
php artisan test --filter=PswdoEclipOnlyOfficeTest
```
This verifies JWT signing/verification, SSRF host validation, native `.docx` generation (E-CLIP & CDR), scoped HTML conversion, save callbacks, and form regeneration without needing to touch live records.

---

### Day-to-Day Docker Commands

```bash
# Watch live container logs
docker compose -f docker-compose.onlyoffice.yml logs -f

# Inspect ONLYOFFICE internal converter / docservice logs
docker exec allshield-onlyoffice-docs tail -n 100 /var/log/onlyoffice/documentserver/docservice/out.log
docker exec allshield-onlyoffice-docs tail -n 100 /var/log/onlyoffice/documentserver/converter/out.log

# Apply .env changes (REQUIRED after editing ONLYOFFICE_JWT_SECRET or ONLYOFFICE_PORT)
docker compose -f docker-compose.onlyoffice.yml up -d --force-recreate
php artisan config:clear

# Stop the container (preserves volumes)
docker compose -f docker-compose.onlyoffice.yml down

# Pull the latest ONLYOFFICE Docs image and recreate
docker compose -f docker-compose.onlyoffice.yml pull
docker compose -f docker-compose.onlyoffice.yml up -d

# Full reset (stops container and deletes ONLYOFFICE volumes/cache)
docker compose -f docker-compose.onlyoffice.yml down -v
```

---

### Security & Production (HTTPS) Notes

- **CSRF & JWT:** `bootstrap/app.php` exempts `onlyoffice/*` from browser CSRF cookies because requests come directly from the ONLYOFFICE container. Every route under `/onlyoffice/*` (`routes/web.php`) enforces HMAC-SHA256 JWT validation:
  - File downloads require a signed short-lived `token` query parameter (1-hour TTL) scoped to the exact document/entity.
  - Ephemeral HTML conversion endpoints require a signed `token` (5-minute TTL) and delete the temp HTML immediately after conversion.
  - Save callbacks verify the signed JWT from the `Authorization: Bearer` header or JSON body `token` before accepting any update.
- **SSRF protection:** `OnlyOfficeService::fetchEditedDocument()` rejects any download URL returned by ONLYOFFICE whose `scheme`, `host`, or `port` does not exactly match `ONLYOFFICE_URL`.
- **HTTPS in production:** When ALLSHIELD is deployed over `https://`, browsers block loading `api.js` over plain `http://` (mixed content). Put ONLYOFFICE Docs behind an HTTPS reverse proxy (Nginx / Caddy / Traefik) forwarding WebSockets (`Upgrade` and `Connection` headers), set `ONLYOFFICE_URL="https://docs.your-domain.gov.ph"`, and use a strong production `ONLYOFFICE_JWT_SECRET`.

---

### Troubleshooting

| Symptom | Likely Cause | Fix |
|---|---|---|
| Page shows **"Unable to connect to ONLYOFFICE Docs"** | Container is stopped, still booting, or `ONLYOFFICE_URL` / `ONLYOFFICE_PORT` mismatch. | Wait 60s after `docker compose up -d`, check `http://localhost:8082/healthcheck` returns `true`, and verify `ONLYOFFICE_URL` matches `ONLYOFFICE_PORT`. |
| Editor opens, then shows **"Download failed"** or **"The document could not be saved"** | ONLYOFFICE container cannot reach Laravel at `ONLYOFFICE_INTERNAL_APP_URL`. | Run `docker exec allshield-onlyoffice-docs curl -sI http://host.docker.internal:8000/up`. Make sure Laravel runs with `php artisan serve --host=0.0.0.0 --port=8000`, verify the port matches `ONLYOFFICE_INTERNAL_APP_URL`, and allow port `8000` in Windows Defender Firewall. |
| Stuck on **"Preparing Word document..."** or silently falls back to HTML preview | Conversion request to `ConvertService.ashx` failed or timed out, or container cannot fetch `/onlyoffice/convert-source/...`. | Check `storage/logs/laravel.log` for `ONLYOFFICE` warnings and run `docker exec allshield-onlyoffice-docs tail -n 50 /var/log/onlyoffice/documentserver/converter/out.log`. Increase `ONLYOFFICE_CALLBACK_TIMEOUT=30` if the machine is slow. |
| **HTTP 403** or **"The document security token is not correctly formed"** | `ONLYOFFICE_JWT_SECRET` in `.env` was edited after the container started, or Laravel config is cached. | Run `docker compose -f docker-compose.onlyoffice.yml up -d --force-recreate` and `php artisan config:clear`. Verify inside container with `docker exec allshield-onlyoffice-docs printenv JWT_SECRET`. |
| `laravel.log` shows **`Rejected ONLYOFFICE download URL with unexpected host`** | `ONLYOFFICE_URL` host/port doesn't match the host ONLYOFFICE embeds in its file URLs (e.g., mixing `127.0.0.1:8082` and `localhost:8082`). | Use the exact same hostname and port in `ONLYOFFICE_URL` as how the browser reaches ONLYOFFICE (e.g. `http://localhost:8082`), then run `php artisan config:clear`. |
| `Bind for 0.0.0.0:8082 failed: port is already allocated` | Another service is using port `8082`. | Change `.env` to `ONLYOFFICE_PORT=8083` and `ONLYOFFICE_URL="http://localhost:8083"`, run `docker compose -f docker-compose.onlyoffice.yml up -d --force-recreate`, and `php artisan config:clear`. |
| Error referencing `ZipArchive` when opening CDR or E-CLIP drafts | PHP `zip` extension is disabled. | Enable `extension=zip` in `php.ini` and restart PHP. |
| Container keeps restarting or exits with code `137` | Insufficient memory allocated to Docker Desktop. | Increase Docker Desktop memory limit to at least **4 GB** (Settings → Resources) and restart the container. |

## Roles and areas

Each role area mirrors one legacy `accounts/<role>/` folder and is gated by the
`role` middleware.

| Role | Prefix | Legacy folder |
|---|---|---|
| `super_admin` | `/super-admin` | `super_admin/` |
| `admin` (Katuparan Center) | `/katuparan` | `katuparan_center/` |
| `lgu` (DILG) | `/lgu` | `dilg_lgu/` |
| `gov_agency` | `/agency` | `gov_agency/` |
| `mblrc` | `/mblrc` | `mblrc/` |
| `39th_ib` | `/39th-ib` | `39th-IB/` |
| `afp` | `/afp` | `afp/` |

## File layout

Uploads live on the `public` disk (`storage/app/public`, served via `storage:link`):

| Path | Contents | Legacy source |
|---|---|---|
| `rcsp/{rcsp_barangay_id}/` | RCSP monitoring form files | `accounts/dilg_lgu/file_uploads/` |
| `rcsp/_unmatched/` | Form files with no row in the April-2025 dump | same |
| `implan/agenda/` | IMPLAN agenda documents | `accounts/gov_agency/agendaFile_bank/` |
| `implan/photos/` | Implementation documentation photos | `accounts/gov_agency/documentation_photos/`, `uploads/documentation/` |
| `fr/certificates/` | FR assistance certificates | `accounts/mblrc/certificates/` |

Static assets are under `public/assets/` (SkyDash theme, images, vendors), plus:

| Path | Contents |
|---|---|
| `public/assets/uploadLogo/` | Per-user logos — referenced by `users.logo` |
| `public/assets/logoAgency/` | Agency logos — referenced by `gov_agencies.profile` |
| `public/assets/mapping/` | QGIS barangay polygon layers + styles (from `39th-IB/final_mapping/`) |
| `public/landing/` | The original static landing site |

## Tests

```bash
php artisan test
```

The `Smoke*`, `Ib39Map` and `RcspBroadcast` tests exercise real routes against the
**imported legacy dataset**, so they skip on the default in-memory SQLite suite.
To run them:

```bash
DB_CONNECTION=mysql DB_DATABASE=shield_db DB_USERNAME=root DB_PASSWORD= \
  php vendor/bin/phpunit
```

> `tests/TestCase.php` refuses to let `RefreshDatabase` run against any database
> outside `WIPEABLE`. Without that guard, running the suite with
> `DB_CONNECTION=mysql` lets the Breeze tests `migrate:fresh` your working
> `shield_db` and destroy the import. Those tests skip themselves instead.

## Real-time comments

RCSP comment threads broadcast over **Laravel Reverb**, replacing the legacy
Ratchet daemon (`websocket_server.php`). Comments are still saved over HTTP; the
broadcast only pushes them to the other party.

```bash
php artisan reverb:start     # alongside `php artisan serve`
```

`RcspCommentPosted` publishes on the private channel `rcsp-form.{id}` — the
legacy "room" keyed by form id. `routes/channels.php` applies the same
municipality rule the HTTP endpoints use, so an LGU can only listen to threads
for its own municipality (the legacy server let any client join any room).
With `BROADCAST_CONNECTION` unset the app runs normally, just without live push.

## Migration status

Working: all 7 role areas, auth, RCSP review + monitoring, IMPLAN lifecycle
(create → agency response → verify → reassign), FR registration and profiles,
file upload/serving, and the legacy data import.

Everything with real behaviour in the legacy app is now migrated, including the
39th-IB choropleth map, the branded error pages, and the real-time comment threads.

### UI

Every page uses the original **SkyDash** Bootstrap theme from `public/assets/`,
matching the legacy chrome per role:

| Layout | Roles | Legacy equivalent |
|---|---|---|
| `layouts/skydash-h` | Katuparan Center, AFP | `_navbar-top.php` + `_navbar-bottom.php` |
| `layouts/skydash-v` | all other roles | `_sidebar.php` |

There is **no Tailwind in any view** — `tailwind.config.js` remains only for the
build pipeline. The Breeze scaffolding views and components that shipped with the
starter kit were removed once every screen had been rebuilt on SkyDash.

Destructive actions use SweetAlert (`data-confirm` on the form, handled in
`resources/js/confirm-dialog.js`), as the legacy app did, falling back to the
native `confirm()` if the vendor script fails to load.

Three legacy jQuery plugins were **not** carried over, replaced by native
equivalents rather than dropped: `bootstrap-datepicker` → `<input type="date">`,
`dropify` → plain styled file inputs, `select2` → plain selects (it was used on
exactly one legacy page). DataTables, lightGallery, x-editable and bar-rating
were loaded by the legacy template but never actually called.

### Security parity with the legacy app

The legacy root `.htaccess` set `X-Content-Type-Options`, `X-Frame-Options` and
`X-XSS-Protection`; Apache is no longer in the picture, so
`App\Http\Middleware\SecurityHeaders` sets them (plus `Referrer-Policy`) instead.
`X-XSS-Protection` is sent as `0` — the old auditor is deprecated and itself
exploitable.

`config/security_helpers.php` has no direct port; Laravel covers it natively:

| Legacy helper | Now |
|---|---|
| `sanitizeInput`, `escapeOutput` | Blade escaping + form-request validation |
| `generateCSRFToken`, `validateCSRFToken` | Laravel CSRF middleware |
| `checkRateLimit` | `RateLimiter` in `LoginRequest` (5 attempts) |
| `validateFileUpload` | `mimes:` + `max:` rules on every upload |

### Legacy pages deliberately not ported

These are static mockups in the legacy app — hardcoded rows, no queries, and in
several cases a `foreach` over a variable that is never assigned. They render but
do nothing, so there is no behaviour to reproduce:

| Legacy file | Why |
|---|---|
| `katuparan_center/page_fr.php`, `page_fr_profile.php` | Hardcoded names + stock template faces |
| `katuparan_center/page_agency_implan_{afp,dilg,dnd,doh,dole}.php` | Static "Status of Accomplishment" markup |
| `katuparan_center/page_services.php` | Client-side navigation menu only |
| `dilg_lgu/page_rcsp_implementation_status.php` | 1528 lines, six copy-pasted phase tables, `$distinctForms` never assigned |
| `39th-IB/former-rebels.php`, `former-rebels-profile.php` | `$approvedForms` never assigned; "Pending" tab is fake data |

### Legacy pages that map to a differently-named route

| Legacy file | Now |
|---|---|
| `dilg_lgu/page_rscp_eval.php` | `/lgu/rcsp` (view is titled "RCSP Evaluation") |
| `katuparan_center/page_report.php` | `/katuparan/rcsp` ("Bulk File Submission") |
| `katuparan_center/page_view_completed_docu.php` | `/lgu/rcsp/{id}/monitoring` (compliance report) |
| `mblrc/fr_monitoring.php` | `/mblrc/former-rebels` |
| `39th-IB/add_rcsp.php` | `/39th-ib/areas` (same `frmap_barangays` update + colour history) |

## Local RCSP demonstration data

The application includes an explicitly invoked, non-official RCSP demonstration
catalog. It never runs from `DatabaseSeeder` and refuses production. After applying
the RCSP hardening migration in a local environment, set a strong password and run:

```powershell
$env:RCSP_DEMO_PASSWORD = 'ChooseYourOwnStrong123'
php artisan db:seed --class=RcspDemoSeeder
```

The password must be at least 12 characters and contain uppercase, lowercase, and
a number. Sign in as `rcsp_lgu_demo` for the municipality-scoped LGU workflow or
`katuparan_demo` for Katuparan review. All `DEMO` phases, activities, locations,
remarks, users, and records are synthetic test content—not official RCSP requirements.

Seeded examples appear under **RCSP Barangays** (LGU) and **RCSP Forms**
(Katuparan): pending, submitted, in-progress/returned, and completed. `DEMO Manual
Workflow Barangay` is intentionally not enrolled. Use **Add RCSP Barangay** and
**Submit**, then **View Form** to submit each phase. Katuparan opens the clickable
row in **Bulk File Submission**, reviews every activity, adds required return
remarks, and clicks **Submit**. The LGU corrects returned activities and submits
again. After all activities are approved, use **Proceed to Phase N** through Phase
5 and finally **Complete**. **View Phases** shows approved history.


## Known data caveat

`Database/kp_datacenter (6).sql` was generated **24 April 2025**, but the legacy app
kept changing until September 2025. The import therefore reflects an old snapshot:
`import:legacy` skips 166 `agency_implan_responses` rows and all
`implementation_files` / `implementation_photos` rows because they reference
IMPLAN ids absent from `fr_rscp_implementation` in that dump. Re-run the import
against a current dump to pick them up.
