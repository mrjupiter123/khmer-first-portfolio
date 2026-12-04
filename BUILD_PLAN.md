# Build plan

## Scope and constraints
One local Laravel + MySQL application with Blade and compiled Tailwind. Khmer is the default UI, English is selectable. No Vue is needed for these server-rendered forms. Public profile, articles, education and sourced price records; private owner/editor dashboard; immutable signal publications, evidence-based results, manually entered realized trades, exact Telegram previews and approvals, mock sender and opt-in private test-channel adapter. Production publishing is implemented but remains off; no broker connection, trade execution, Facebook posting, imported private history, client balances or records.

## Environment and assumptions
- Empty workspace; PHP 8.3.30, Composer 2.9.3, Node 24.13, npm 11.6; PDO MySQL/SQLite available. Laragon MySQL 8.4.3 installed, no listener found on 3306.
- Laravel 13 selected after checking official support policy (PHP >=8.3; security support through March 2028). Hosting PHP, document root, SSH/Composer, workers and cron capabilities unknown. No cPanel capability is assumed.
- UTC persistence; Asia/Phnom_Penh display and calendar-day boundaries. No account credentials are seeded; owner provisioning prompts locally.
- All content and trading examples are explicitly samples. Name, biography, broker, contact URLs and commission arrangement remain placeholders. Feature gates off until developer records compliance approval. Actual P&L stays private.

## Data model
- users: role owner/editor; no registration route; password hashes.
- articles: bilingual news/analysis/education and publication state, source URL.
- prices: instrument/value/unit/source URL/source name/observed UTC/live or previous close/sample label.
- signals: direction, entry range, stop, targets, analysis, event UTC, draft/manual state and original Telegram URL; snapshots frozen before approval.
- publications: exact text, destination, payload digest, creator/approver/sender, lifecycle, message ID, attempts and unknown-delivery review. Unique publication per source/destination snapshot.
- outcomes and corrections: append-only actor/time/evidence/status; ambiguous TP/SL remains unverified.
- closed_trades: demo/live, closed UTC, currency, gross, commission, fees and signed swap; complete amounts required. Currency-separated decimal sums, no cash flows/unrealized values.
- destinations: allowlisted mock/test roles plus a single configured public production channel, disabled by default and enabled only by an owner after the server flag is on.
- recap schedules: approved snapshot, UTC due time derived from Cambodia date/time, off by default; no account P&L in outgoing text.
- settings/audit events: independent compliance gates, append-only actions, no secrets.

## Task status
- [x] Inspect empty workspace and local PHP/database tools.
- [x] Choose supported framework; check official Telegram Bot API documentation.
- [x] Scaffold, dependencies, MySQL local database (isolated 8.4.3, loopback port 3308; generated local credentials in ignored .env).
- [x] Public bilingual pages and dashboard forms, authentication/authorization.
- [x] Immutable publication, mock/test adapters, results, corrections, realized P&L, recap and optional approved-snapshot scheduling.
- [x] Feature/security/workflow tests including retries, permission failures and midnight boundaries.
- [x] Build frontend, inspect desktop/mobile public site and login, document setup and remaining verification limits.
- [x] Focused local scaffold, implementation, responsive/scheduling fixes and verification/documentation commits.

## Phase 2 readiness
- [x] Optional one-time dispatch of explicitly approved daily recap snapshots; scheduling defaults off and supports cancellation. Separate admin/public destination scopes; account P&L is excluded from all outgoing recaps.
- [x] Separate public signal/performance/referral gates off by default; production requires the server switch, audited owner activation, exact configured ID/public scope and applicable compliance gate.
- [x] Private test-channel bot setup documented against the official Bot API.
- [ ] Real test-channel call: intentionally not attempted; no bot secret/channel supplied.
- [ ] Hosting/cPanel staging, workers and cron: capabilities unknown; deployment-specific instructions deferred until verified.
- [x] Production adapter implemented on explicit request; activation remains off. No real Telegram API calls or public messages during implementation.

## Verification outcome
See TEST_REPORT.md for commands and scenario evidence. Automated tests use fake HTTP responses and isolated databases. Application MySQL contains only labelled editorial/price samples and no seeded staff login. Browser inspection covers Khmer public page, language switching and phone login; authenticated dashboard pages are rendered in HTTP tests, with dashboard visual inspection still outstanding.

## Verification approach
Use isolated fake data, HTTP feature tests through login/draft/preview/approve/mock-send/outcome/recap, database assertions, official API HTTP fakes, MySQL migration/test pass if available, production-gate and role tests. Test wins/losses/no-trade/unverified/cancelled/untriggered, exact signed-swap math and currency/demo/live isolation. Test duplicate submissions and unknown-delivery suppression. Run asset build and bounded visual inspection. Never make a real Telegram call during verification.


## Production Telegram follow-up — 4 December 2026
- [x] Add `TELEGRAM_PRODUCTION_ENABLED=false` and `TELEGRAM_PRODUCTION_CHAT_ID=-1005995187731` for Jupiter Daily Signal.
- [x] Migration prepares a disabled production/public destination; existing test destinations and private-test sender rules retained.
- [x] Owner-only audited activation/deactivation and approval; exact preview and original send locking/unknown-delivery protections reused.
- [x] Enforce channel identity, administrator/Post Messages permission, public signal/performance compliance gates and account-P&L privacy.
- [x] Mocked production/regression tests and exact README setup/activation steps.
- [ ] Real channel verification/delivery: intentionally unperformed. Server flag and owner activation remain off.


## Signal message style follow-up — 4 December 2026
- [x] Red SELL / green BUY Khmer headings, bold Telegram entities, individual TP lines, clean decimals and the requested Khmer footer.
- [x] Optional paired, manually entered planned risk/reward percentages; no inferred returns or account data.
- [x] Preserve sample labels, Cambodia timestamp, disclosures and existing immutable publication snapshots.
- [x] Escape preview text; freeze formatting with the payload; preserve approvals, compliance gates and duplicate-send handling.
- [x] Add formatter/HTTP-fake/regression tests; migrate nullable fields and document operator use.
- [ ] Real Telegram delivery/appearance: deliberately unverified. Production stays off and no real message is sent.
