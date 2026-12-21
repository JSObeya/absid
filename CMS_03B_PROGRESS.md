# CMS 03B progress

Started 2026-12-21 on codex/03a-verification-03b. Checkpoint 6de5ecf contains the independent audit, security fixes and plan. Full MySQL regression passed 36/502. Use a dedicated disposable MySQL test schema and never the portal database.

|Specification stage|Work, files and evidence|Status and next steps|
|---|---|---|
|1 audit|Reviewed routes, OperationsAdminController, PublicSiteController, SecureFileController, sanitizer, private uploads, layouts, CMS/resource views, permissions and migrations. No DB changes.|Source audit complete. Legacy public gallery and resource files need inventory before rollout.|
|2 foundation|CmsDashboardController, overview and CMS Blade views, dashboard layout and web routes. Existing permissions, real counts, recent edits and review lists. Fixed slug overwrite, announcement and FAQ publication checks, private draft uploads and malformed link regex. No schema changes. CmsWorkflowTest 1/11 passed.|Partial. Expand navigation and granular access with each new module. Browser checks pending.|

Stages 3–13 remain open per CMS_03B_IMPLEMENTATION_PLAN.md. No external side effects. Test with local fixtures only.
|3–4 authoring and workflow, 2026-12-21|EditorialController, EditorialTransaction, ContentRevisionService, AppServiceProvider, routes/web.php and console.php, history and CMS views. Added content_revisions in 2026_12_21_000001. CmsWorkflowTest exercised submit, correction, approval, schedule, early denial, repeated ticks and draft restoration. Full suite 37/527 passed after preventing seeder audit from resolving a web session.|Partial. Existing publisher shortcuts remain. Reviewer assignment, rich editor, advanced fields, bulk actions, expiry and taxonomy pending. Browser checked only public /resources empty state on isolated DB.|
|5 homepage and navigation, 2026-12-21|SiteLayoutController, public layout, home, site-menu, admin layout and overview, web routes. Reused system_settings JSON. CmsWorkflowTest + PublicWebsiteSmokeTest passed 3/64, including circular and unsafe links, preview isolation and ordering.|Partial. Nine sections, shared header and extra footer links. Remaining banner windows, images, page selector and independent navigation locations.|
