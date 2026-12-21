# CMS architecture

The Laravel monolith uses Blade, Alpine, Spatie permissions and the existing dashboard and public layouts. The public server root remains public/. Only public/build needs compiled frontend assets. The database queue and scheduler require no new persistent services.

|Surface|Entry points|Storage and controls|
|---|---|---|
|Content|CmsDashboardController, OperationsAdminController, EditorialController, admin/operations/{overview,cms,history}|Page, Post, Faq. EditorialTransaction serializes existing edit requests. AppServiceProvider saved observers invoke ContentRevisionService. Snapshots are sensitive administrative data.|
|Website|SiteLayoutController, public/home and layouts/site-menu|SystemSetting keys site_layout_draft and site_layout_live. Ordered section IDs and menu rows reference fixed templates and validated destinations.|
|Media|MediaLibraryController and existing upload form|MediaItem records reference gallery files. Controlled delivery allows current published items or CMS staff. Legacy public references require inventory.|
|Knowledge|ResourceReviewController, KnowledgeController, OperationsAdminController, PublicSiteController|TechnicalResource released scope uses version, state, access and publication date. Changes clear approvals. Members have private bookmarks and download selections.|
|Reporting|ContentReportController and admin/operations/content-report|Server-selected tables, bound filters, UTC dates, no member identity in CSV.|
|Scheduling|routes/console.php|Publication every minute. ReviewReminderService daily at 08:00 Lagos time, database channel only.|

Apply all six 2026_12_21 migrations before enabling application writes. Existing approved resources are mapped to version 1, preserving existing decisions. This is not a retrospective review. Page aliases resolve by ID to published content. No general redirect destination field is exposed. Avoid direct SQL content edits as those bypass model events.
