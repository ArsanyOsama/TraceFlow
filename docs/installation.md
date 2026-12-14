# Installation and reproducibility
## Existing local environment
PHP 8.4.28, Laravel 12.77.0, Composer 2.11.4 and PostgreSQL 17.6 were executed here. Composer lockfiles retain exact packages. Bootstrap 5.3.8 CSS/JS is local. The portable cluster uses loopback trust authentication, so it must remain bound to 127.0.0.1; it is a local test setup. No Windows service/global PATH was installed.

`python tools/run-local.py` uses `.runtime/php/php.exe`, `.runtime/postgres/pgsql/bin` and `.runtime/pgdata`. Optional overrides: TRACEFLOW_PHP, TRACEFLOW_PG_BIN, TRACEFLOW_PGDATA. If PostgreSQL is already running under your control, use `--database-running`; the launcher then neither starts nor stops it. All APIs and test processes must be launched in the same Codex Windows sandbox session because network compartments differ across terminal calls. The supervisor handles this.

## Fresh checkout
Install PHP 8.4 (curl, fileinfo, mbstring, openssl, PDO PostgreSQL, pgsql, zip and intl extensions), Composer and PostgreSQL. Run `composer install` in operations and quality. Copy each `.env.example` to `.env`, generate a distinct Laravel APP_KEY per application and set the **same random 32+ character QUALITY_SERVICE_KEY** in both. Set DB host/port/database and distinct usernames. Use file sessions/cache; separate session cookies are already configured. One-off construction generators were archived in ignored .runtime/construction-archive; the distributed source contains the authored applications and reusable helpers.

Create a fresh local database `traceflow` using your database administrator account. Create login roles `tf_ops` and `tf_quality` with locally chosen passwords. In that database: `REVOKE CREATE ON SCHEMA public FROM PUBLIC; CREATE SCHEMA ops AUTHORIZATION tf_ops; CREATE SCHEMA identity AUTHORIZATION tf_ops; CREATE SCHEMA qrs AUTHORIZATION tf_quality;`. Set the roles' search paths to `ops,identity` and `qrs` respectively, matching DB_SEARCH_PATH. Supply the matching passwords in `.env`. Do not grant Quality privileges on ops/identity. Migrations create their tables in the owning schema.

Run `php artisan migrate --force` in each application and `php artisan db:seed --force` in operations only. Seeds run only in local/testing, create synthetic accounts and preserve existing accounts. Start each Laravel app on a different local port (8000/8001), with Operations reachable at OPS_URL from Quality. The repository router in tools/router.php supports PHP's built-in server. Alternatively use ordinary `php artisan serve --host=127.0.0.1 --port=8000` and port 8001. No npm/Vite build is required for the authored Blade/CSS/vanilla-JS screens.

Never use destructive migrate:fresh against an existing team database. No reset command is provided that can erase an unrelated database. To get a completely clean demo, create a separate empty database and schemas, update both local env files, migrate and seed it.

## Tool-specific notes
The Codex sandbox makes PHP is_readable/is_writable checks on workspace paths unreliable even when file writes succeed. bootstrap/app.php uses per-process permitted temporary directories for generated framework caches only when that sandbox is detected. tools/run-phpunit.php runs unmodified PHPUnit with temporary test-file copies for the same reason. Ordinary local execution uses the project's standard paths. No Laravel/PHPUnit vendor sources were patched.

Browser verification uses Playwright and installed Chrome. Set TRACEFLOW_NODE to your Node executable, TRACEFLOW_PLAYWRIGHT to the installed Playwright module path, and TRACEFLOW_CHROME to the browser executable if the bundled defaults differ. In an ordinary environment install Playwright as a development dependency and use its supported browser installation. Browser screenshots are automated evidence, not the manual video required by the rubric.

Flutter/Android installation is separate. See mobile/README.md for the actual passing native phone test and signed debug artifact. The final normal replacement install is blocked by internal phone storage; do not confuse this with a failed native workflow.


## Four-worker local profile and measured limits
Use python tools/run-local.py --scaled for four PHP processes per backend behind the local non-retrying proxy on the usual 8000/8001 ports. The worker profile enables bundled OPcache with timestamp checking; restart after deployment/config changes. The default profile remains convenient for a single operator. The 20-user NFR passed only on the documented four-worker setup after four explicit warmups: 100 stock/trace reads, 500 batches, 5000 movements, p95 1.5213 seconds. The single-worker results (10.9288 seconds without OPcache; 3.9828 seconds with it) are retained, not hidden. This is a local coursework process pool, not a production server recommendation; deploy with an appropriately configured PHP process manager and HTTPS for production. The proxy never retries mutations.

## Isolated workload and restore verification
python tools/verify-nfr.py creates separately named tf_verify_* databases, imports only the current schema, seeds exactly 500 synthetic batches and 5000 synthetic movements, creates 20 load users and preserves raw per-read times. It restores a custom-format backup to another new database and verifies counts/quantities. It never deletes/reset the existing traceflow database. Verification databases and backups contain only local synthetic data but stay outside source archives. The latest restore took 1.747 seconds on the same local PostgreSQL instance; this is not a separate-machine disaster drill.

Fresh independent PostgreSQL cluster recovery was also executed: initialization, roles, backup restore and 500/5000/5000 count/quantity checks completed in 8.415 seconds. See docs/testing/clean-instance-restore-results.json. Fresh clean-source Composer installs and end-to-end setup passed; see reproducibility-results.json.
