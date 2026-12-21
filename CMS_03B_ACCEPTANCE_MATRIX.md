# 03B acceptance register

Baseline fbc8521. Section numbers link to the full requirements in docs/prompts/MASTER_PROMPT_03B.md. Source names are repository filenames or PHP classes. Tests identify evidence to inspect, not blanket proof. Subsequent stage entries supersede the baseline.

|ID|Expected|Existing implementation|Tables|Evidence|Gap or action|Priority|Baseline|
|---|---|---|---|---|---|---|---|
|1|Editorial scope and local Git|Git fbc8521 and CMS_03B_PROGRESS.md|none|Git history|Preserve branch|High|Verified and accepted|
|2|Official wording and fees|ReferenceDataSeeder and MembershipCategorySeeder|system_settings, membership_categories|ApplicationWorkflowTest|Confirm approved copy|High|Outstanding software implementation|
|3|Audit and preservation|AUDIT_03A_INDEPENDENT_VERIFICATION_REPORT.md|migrations|SecurityHardening03ATest|Verify remaining paths|High|Outstanding software implementation|
|4|Laravel modular architecture|AppServiceProvider and routes/web.php|permissions|CmsWorkflowTest|Reduce combined controller responsibilities|High|Outstanding software implementation|
|5|Dashboard and navigation|CmsDashboardController and overview.blade.php|pages, posts, faqs, media_items|CmsWorkflowTest|Add assignment queue|High|Outstanding software implementation|
|6|Page management|EditorialController and OperationsAdminController|pages|CmsWorkflowTest|Add templates, order, bulk actions and expiry|High|Outstanding software implementation|
|7|Homepage controls|SiteLayoutController and home.blade.php|system_settings|CmsWorkflowTest|Add section types and banner rotation|High|Outstanding software implementation|
|8|Menu destinations|layouts/site-menu.blade.php|system_settings|CmsWorkflowTest|Add page selection and visibility|High|Outstanding software implementation|
|9|News lifecycle|Post and public/news-show.blade.php|posts|SecurityHardening03ATest|Manage taxonomy and related items|High|Outstanding software implementation|
|10|Safe rich text|editor.js and HtmlSanitizerService|pages, posts, faqs|CmsWorkflowTest|Add images, captions and tables|High|Outstanding software implementation|
|11|Audience restrictions|Announcement and MemberPortalController|announcements|CmsWorkflowTest|Add file and history|Critical|Outstanding software implementation|
|12|Media controls|MediaLibraryController|media_items|CmsWorkflowTest|Variants and references|Critical|Outstanding software implementation|
|13|Albums|public/gallery.blade.php|media_items|GapClosureVerificationTest|Add covers, consent, batch uploads|High|Outstanding software implementation|
|14|FAQ management|OperationsAdminController|faqs|SecurityHardening03ATest|Add archive|High|Outstanding software implementation|
|15|Governance publication|PublicSiteController|executive_appointments, pages|RoleMatrixAuthorizationTest|Profile and document approval|Critical|Outstanding software implementation|
|16|Editorial review|EditorialController|pages, posts|CmsWorkflowTest|Assignment and authorization|Critical|Outstanding software implementation|
|17|Revision history|ContentRevisionService|content_revisions|CmsWorkflowTest|Changed field comparison|High|Outstanding software implementation|
|18|Scheduling|routes/console.php|pages, posts, announcements|CmsWorkflowTest|Expiry tests|High|Outstanding software implementation|
|19|Knowledge categories|ResourceReviewController|resource_categories|CmsWorkflowTest|Verify category filters|High|Outstanding software implementation|
|20|Resource types|TechnicalResource|technical_resources|CmsWorkflowTest|Additional files and tags|High|Outstanding software implementation|
|21|Authoring|OperationsAdminController and review.blade.php|technical_resources|CmsWorkflowTest|Publication filters|High|Outstanding software implementation|
|22|Protected downloads|PublicSiteController|resource_downloads|SecurityHardening03ATest|Suspended member and secondary files|Critical|Outstanding software implementation|
|23|Professional review|ResourceReviewController|resource_reviews|CmsWorkflowTest|Compare decisions and successors|Critical|Outstanding software implementation|
|24|Checklist|ResourceReviewController|system_settings|CmsWorkflowTest|Confirm approved checklist|High|Outstanding software implementation|
|25|Review reminders|ReviewReminderService|technical_resources, jobs|CmsWorkflowTest|Operational queue proof|High|Outstanding software implementation|
|26|Member dashboard|KnowledgeController|resource_bookmarks, resource_downloads|SecurityHardening03ATest|Owner dashboard|High|Outstanding software implementation|
|27|Public library|public/resources.blade.php|technical_resources|SecurityHardening03ATest|Verify search disclosure|High|Outstanding software implementation|
|28|SEO and redirects|layouts/public.blade.php|page_aliases, pages, posts|CmsWorkflowTest|Defaults, canonical URLs, article aliases|High|Outstanding software implementation|
|29|Visual accessibility|layouts/dashboard.blade.php|none|PublicWebsiteSmokeTest|Retest breakpoints and keyboard|High|Outstanding software implementation|
|30|Permissions|routes/web.php and RoleAndPermissionSeeder|permissions|RoleMatrixAuthorizationTest|Assignment restrictions|Critical|Outstanding software implementation|
|31|Referential integrity|database/migrations|migrations|RefreshDatabase|Test incremental changes|Critical|Outstanding software implementation|
|32|Scoped search|PublicSiteController|posts, technical_resources|CmsWorkflowTest|Author and public search|High|Outstanding software implementation|
|33|Server security|SecureFileController and HtmlSanitizerService|audit_logs|SecurityAndAccessControlTest|Upload and leakage tests|Critical|Outstanding software implementation|
|34|Reports|ContentReportController|resource_reviews, resource_downloads|CmsWorkflowTest|Group totals and author scopes|High|Outstanding software implementation|
|35|Portal integration|MemberPortalController and PublicSiteController|members, training_programmes|FullMembershipJourneysTest|Test new entry points|High|Outstanding software implementation|
|36|Hosting|HOSTINGER_DEPLOYMENT.md and vite.config.js|jobs|Vite build|Rehearse target environment|High|Awaiting external configuration|
|37|Scenarios|tests/Feature|isolated schema|PHPUnit|Verify all 50 separately|High|Outstanding software implementation|
|38|Browser QA|resources/views|fixture only|Browser report|Exercise interfaces|High|Outstanding software implementation|
|39|Documentation|CMS_ARCHITECTURE.md and CMS_USER_GUIDE.md|none|Document review|Refresh handover|High|Outstanding software implementation|
|40|Stage order|CMS_03B_PROGRESS.md|none|Git history|Record stage evidence|High|Outstanding software implementation|
|41|Acceptance|CMS_03B_FINAL_ACCEPTANCE_REPORT.md|none|Matrix|Reconcile outstanding items|High|Outstanding software implementation|
|42|Boundaries|CMS_03B_STAGING_READINESS_REPORT.md|none|Git status|Keep local only|High|Verified and accepted|
