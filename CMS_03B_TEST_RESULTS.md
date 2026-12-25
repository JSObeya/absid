# CMS 03B local QA • 21 December 2026

## Environment and method

PHPUnit 12.5.50, PHP 8.5.6, Laravel 13.48 and MySQL 8.4.3. From the repository root, the run used APP_ENV=testing, DB_CONNECTION=mysql, DB_DATABASE=absid_03a_audit_6ffddb1_testing and an empty DB_URL. This was a newly created disposable schema. Use only a dedicated empty test schema. RefreshDatabase rebuilds the schema. Confirm config cache is absent and connection isolation before running php vendor/bin/phpunit. No development or production migrations were executed.

## Observed runs

|Milestone|Result|
|---|---|
|Security corrections|First run 35 of 36. CSRF rejected simulated production POST. Repeated with CSRF token and verified both sandbox routes. 36 passed, 502 assertions.|
|Editorial history|Session initialization during seeding interfered with 2FA. Avoided premature guard resolution. 37 passed, 527 assertions.|
|Layout and media|Layout subset 3 passed, 64 assertions. Media subset 6 passed, 97 assertions.|
|Knowledge centre|Targeted 5 passed, 87 assertions. Full 40 passed, 575 assertions.|
|Metadata and reports|Nine failures during Blade integration. Fixed an inline PHP directive interfering with navigation. Full 41 passed, 589 assertions.|
|Quill and announcement visibility|42 passed, 600 assertions.|
|Optional grants|43 passed, 613 assertions.|
|Concurrent numbering|Six separate PHP processes shared a start barrier against the same fresh test sequence. Distinct 000001 through 000006 returned. No real registration created.|
|Scheduler|schedule:list showed queue drain and publication every minute plus daily reminders. No Hostinger cron execution.|
|Vite|npm run build produced hashed CSS, JS, editor chunks and manifest. Shared JavaScript approximately 609 KB triggers a size warning. Quill 2.0.3 is BSD-3-Clause. npm reported deprecated transitive lodash.isequal.|

## Browser checks

Local PHP loopback server against disposable MySQL, temporary seeded public relations test account. Tested with the in-app browser. The content overview, combined CMS workspace, layout form, media list, report, revision history, resource creation, technical review and public resource list had no page-width overflow at 1366, 768 and 390 pixels. Opened page formatting controls, inspected Undo/Redo and bold, expanded SEO settings, created a private technical draft and opened its review screen. It did not appear on the public resource list. Stopped both loopback servers.

Browser observations preceded the final permission and hero updates. No claim of exhaustive button, editor round-trip, upload, authenticated member download, cross-browser or accessibility coverage. See CMS_03B_REMAINING_REQUIREMENTS.md.

## Test trace

Feature/Operations/CmsWorkflowTest covers dashboard restrictions, creation, duplicate slug, editorial correction and approval, delayed publication, idempotence, history, restoration, layout drafts, menu validation, media state, review versions, reminders, SEO, reports and notices. Feature/Audit/SecurityHardening03ATest covers authentication, finance, documents, membership, protected downloads, bookmarks and export samples. Feature/Audit/GapClosureVerificationTest covers integrated operations including explicit checklist approval. Existing Membership, Finance, Security, PublicSite, Auth and Operations suites ran with the full suite. Test count is independent of the specification’s 50 acceptance scenarios.

## Latest run (2026-12-25 Integrity Audit & Bugfix Pass)

After applying all 11 additive 03B migrations to local `absid_portal` (23/23 Ran), upgrading `league/commonmark` (`2.10.15 => 2.11.5`, 0 Composer security advisories), and fixing the `Announcement::visibleTo()` lazy-load bug, `/news?author=` filter, empty hero button fallback, non-scalar revision diff rendering, `GalleryImageService` `imagescale()` guard, and missing model casts:
- **`php artisan test`** (isolated MySQL `absid_portal_testing`): **49 passed, 0 failed, 0 risky (724 assertions)** in `94.16s`.
- **`php -l`** across `app/`, `routes/`, `database/`, `tests/`, `config/`: **0 syntax errors**.
- **`php artisan view:cache`:** Passed (`exit 0`).
- **`composer validate --no-check-publish`:** Valid (`exit 0`).
- **`composer audit --no-interaction`:** `No security vulnerability advisories found.`
- **`npm run build`:** Passed (`16.68s`; `app-C9iIj1un.css` 80.78 kB / 14.95 kB gzip; `app-CeSOjyFA.js` 609.26 kB / 173.11 kB gzip; `editor-Bf5MyJFx.js` 204.79 kB / 61.26 kB gzip; `editor-Bf4bJ6eu.css` 24.23 kB / 3.61 kB gzip).
- Interactive browser retest of the final 03B additions remains pending.
