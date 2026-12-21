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

## Section 37 scenario evidence

The following IDs refer to the numbered scenarios within section 37. Each result covers the named automated behavior on the isolated MySQL build. Broader feature, browser and operational acceptance are tracked separately. The test names below are searchable in tests/Feature. Supplemental evidence includes SecurityHardening03ATest for preview success, CmsWorkflowTest for approval and draft search, the three membership journeys and the separate concurrent test.

|ID|Expected behavior|PHPUnit method or check|Local result|
|---|---|---|---|
|1|Authorized page creation|test_overview_permissions_and_page_integrity|Verified and accepted|
|2|Existing page editing|test_seo_aliases_sitemap_and_report_scope|Verified and accepted|
|3|Draft preview authorization|test_overview_permissions_and_page_integrity and test_full_cms_management_search_filter_pagination_edit_preview_unpublish_archive_and_faq_reorder|Verified and accepted|
|4|Unauthorized publishing prevention|test_overview_permissions_and_page_integrity|Verified and accepted|
|5|Editorial review|test_overview_permissions_and_page_integrity|Verified and accepted|
|6|Scheduled publishing|test_overview_permissions_and_page_integrity|Verified and accepted|
|7|Unpublishing|test_full_cms_management_search_filter_pagination_edit_preview_unpublish_archive_and_faq_reorder|Verified and accepted|
|8|Archiving|test_full_cms_management_search_filter_pagination_edit_preview_unpublish_archive_and_faq_reorder|Verified and accepted|
|9|Revision creation|test_overview_permissions_and_page_integrity|Verified and accepted|
|10|Revision restoration|test_overview_permissions_and_page_integrity|Verified and accepted|
|11|Homepage section management|test_scheduled_campaign_and_page_menu_disappear_when_due|Verified and accepted|
|12|Navigation menu ordering|test_controlled_layout_and_menu_validation|Verified and accepted|
|13|Invalid menu URL rejection|test_controlled_layout_and_menu_validation|Verified and accepted|
|14|Circular menu prevention|test_controlled_layout_and_menu_validation|Verified and accepted|
|15|FAQ editing|test_profile_approval_archive_and_editor_image_boundaries|Verified and accepted|
|16|SEO metadata validation|test_seo_aliases_sitemap_and_report_scope|Verified and accepted|
|17|Slug uniqueness|test_overview_permissions_and_page_integrity|Verified and accepted|
|18|Redirect loop prevention|test_seo_aliases_sitemap_and_report_scope|Verified and accepted|
|19|Authorized file uploads|test_private_media_and_publication_controls|Verified and accepted|
|20|Invalid file rejection|test_private_media_and_publication_controls|Verified and accepted|
|21|Private asset authorization|test_private_media_and_publication_controls|Verified and accepted|
|22|Safe asset replacement|test_private_media_and_publication_controls|Verified and accepted|
|23|Prevention of accidental deletion of referenced assets|test_rejected_technical_content_and_referenced_photo_cannot_be_released_or_removed|Verified and accepted|
|24|Media publication controls|test_private_media_and_publication_controls|Verified and accepted|
|25|Resource creation|test_revision_specific_safety_review|Verified and accepted|
|26|Resource editing|test_revision_specific_safety_review|Verified and accepted|
|27|Public resource downloads|test_technical_resource_pdf_download_authorization_for_public_members_only_and_unapproved|Verified and accepted|
|28|Members-only download authorization|test_technical_resource_pdf_download_authorization_for_public_members_only_and_unapproved|Verified and accepted|
|29|Suspended member access denial|test_technical_resource_pdf_download_authorization_for_public_members_only_and_unapproved|Verified and accepted|
|30|Resource category management|test_revision_specific_safety_review|Verified and accepted|
|31|Technical review submission|test_revision_specific_safety_review|Verified and accepted|
|32|Technical reviewer authorization|test_revision_specific_safety_review|Verified and accepted|
|33|Correction requests|test_revision_specific_safety_review|Verified and accepted|
|34|Approval and rejection|test_rejected_technical_content_and_referenced_photo_cannot_be_released_or_removed and test_revision_specific_safety_review|Verified and accepted|
|35|Revision-specific technical approval|test_revision_specific_safety_review|Verified and accepted|
|36|Prevention of unauthorized safety-critical publication|test_revision_specific_safety_review|Verified and accepted|
|37|Review reminders|test_revision_specific_safety_review|Verified and accepted|
|38|Resource bookmarking|test_technical_resource_pdf_download_authorization_for_public_members_only_and_unapproved|Verified and accepted|
|39|Resource archiving|test_rejected_technical_content_and_referenced_photo_cannot_be_released_or_removed|Verified and accepted|
|40|Prevention of private resource disclosure through search or direct URLs|test_technical_resource_pdf_download_authorization_for_public_members_only_and_unapproved|Verified and accepted|
|41|Existing membership application workflow|test_complete_23_step_professional_membership_journey, plus associate and honorary journeys|Verified and accepted|
|42|Executive council endorsement and approval|test_two_distinct_endorsements_enforced_no_auto_approval_and_material_change_invalidates|Verified and accepted|
|43|Payment verification|test_amount_and_currency_validation_webhook_signature_and_idempotency|Verified and accepted|
|44|Membership registration number generation|test_registration_number_format_validation_bounded_retries_and_concurrent_uniqueness, plus tests/ConcurrentRegistration.php|Verified and accepted|
|45|Certificate and ID card generation|test_sequential_unique_reg_numbers_certificate_gating_pdf_qr_verification_and_revocation|Verified and accepted|
|46|Existing roles and permissions|test_all_twelve_roles_have_strictly_enforced_server_side_access_boundaries|Verified and accepted|
|47|Administrative dashboard|test_training_capacity_waitlist_attendance_and_dashboard_csv_exports|Verified and accepted|
|48|Training and events|test_training_capacity_waitlist_attendance_and_dashboard_csv_exports|Verified and accepted|
|49|Welfare confidentiality|test_welfare_confidentiality_separation_of_duties_and_audit_log_immutability|Verified and accepted|
|50|Hostinger production build compatibility|Vite production build and route listing|Awaiting external configuration|
