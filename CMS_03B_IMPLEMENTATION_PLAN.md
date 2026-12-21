# 03B implementation plan

Use the supplied 42-section specification, preserving official text, records, fees, permissions and the existing Laravel monolith. Baseline 6ffddb1. OperationsAdminController serves combined CMS and resource forms. PublicSiteController handles publication, search and protected downloads. Existing models include Page, Post, Faq, MediaItem, TechnicalResource and ResourceCategory. Page already has scheduled_at, Post has a publication scope. Keep SecureFileController isolated from CMS assets. Reuse HtmlSanitizerService, PrivateFileService, Spatie and AuditLogService. Use Blade and Alpine within layouts.dashboard and public layouts. No Livewire dependency required.

|Directive group / specification stage|Sections|Change and acceptance evidence|
|---|---|---|
|1 / 1 audit|1–3, 33|Trace current routes, templates, permissions, upload disks, regression suite and readiness gate. Resolve implicit page overwrite and publication bypass.|
|1 / 2 foundation|4–5, 30–31|Admin CMS overview controller, permission-filtered navigation, real counts, queues and activity. Extend existing grants without role resets. Verify denied and permitted access.|
|2 / 3 authoring|6, 9–11, 14–15|Extend page/post/FAQ forms, metadata, taxonomy and announcement audiences. Protect system slugs and appointment privacy. Review editor license and server allowlist. Tests 1–4, 15, 17.|
|2 / 4 workflow|16–18|Add indexed content revisions and review records, transactional transitions, draft restoration, Lagos scheduling and expiry via console scheduler. Test 5–10 and hidden direct URLs.|
|3 / 5 homepage and menus|7–8|Add ordered sections and menu items with controlled Blade templates, authorized previews, parent validation and route allowlist. Preserve fallback. Tests 11–14.|
|4 / 6 library|12–13|Extend media_items with private storage metadata and collections. Guard replacement, references, consent and gallery publication. Tests 19–24.|
|5 / 7 knowledge centre|19–21, 26–27|Extend existing resources and categories, version metadata, filters, member bookmarks unique by user/resource. Tests 25–26, 30, 38–40.|
|6 / 8 review|23–25|Store revision-bound reviewer decisions, checklists, dates and reminders. Invalidate on edit, no assumed intervals. Tests 31–37.|
|5 / 9 access|22|Reuse authorized route, record download after checks. Private owner history. Tests 27–29, 40.|
|7 / 10 SEO|28, 32|Extend metadata, sitemap and redirects. Apply shared visibility before counts. Tests 16, 18, 40.|
|7 / 11 reports|34–35|Share scoped queries across printable reports and CSV. Integrate existing training, directory, governance, partners and notifications. Reconcile totals.|
|8 / 12 QA|29, 33, 36–38|Run isolated MySQL suite including 41–50, Vite build, desktop/tablet/mobile keyboard and browser checks of each editor, search, preview and download.|
|8 / 13 handover|39–42|Record evidence, remaining risks, deployment prerequisites and user guides. No deployment.|

Use additive migrations with foreign keys and unique indexes. Preserve prior URLs and test missing permissions, stale approvals, draft leakage, cross-owner access and repeated scheduler ticks. Checkpoint after passing each group. External gates include official technical policy, redistribution rights, approved images, signatories and hosting cron.
