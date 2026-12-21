# ABSID MASTER PROMPT 03B

## ADVANCED CONTENT MANAGEMENT SYSTEM, DYNAMIC WEBSITE MANAGEMENT AND TECHNICAL KNOWLEDGE CENTRE

### 1. Project context and assignment

Act as a senior Laravel software architect, full-stack developer, database engineer, CMS specialist, UI/UX designer, application security engineer and software quality assurance specialist.

Continue development of the existing Association of Benue Solar Installers and Dealers (ABSID) Website and Membership Management System located at:

`C:\laragon\www\absid-membership-portal`

The project has previously undergone:

- Master Prompt 01 — Initial Application Development.
- Master Prompt 02 — Comprehensive System Audit and Gap Closure.
- Master Prompt 02 Pass 2 — Additional Functional Improvements.
- Master Prompt 03A — Priority Security and Functional Integrity Completion.

Verify the actual completion status of these phases before making changes. The last independently inspected release before Prompt 03A was v1.1.1, Git commit `252f866`.

Your assignment is to develop a comprehensive, secure, modern and user-friendly Content Management System and Technical Knowledge Centre within the existing ABSID application.

Do not rebuild the application from scratch.

Preserve all existing functional modules, membership records, administrative privileges, executive workflows, approved membership fees, financial transactions, security corrections and Hostinger deployment compatibility.

### 2. Authoritative association requirements

Ensure all website content continues to represent the official ABSID vision, mission and objectives.

ABSID is a professional, non-profit and non-partisan association.

The enhanced CMS and Technical Knowledge Centre must particularly support:

- Professionalism, competence and ethical conduct.
- Technical, safety, environmental and quality assurance standards.
- Professional development, mentorship and knowledge exchange.
- Collaboration with industry, regulators, government, financial institutions and academia.
- Member welfare awareness.
- Installer training and refresher courses.
- Improved relationships between solar industry stakeholders and the general public.

Preserve the authoritative wording of the official vision, mission and seven objectives.

Do not invent association history, achievements, affiliations, accreditations, executive names or institutional endorsements.

### 3. Initial implementation audit

Before modifying the application:

1. Inspect the current Git repository and branch.
2. Review existing CMS controllers, models, views and routes.
3. Review the current technical resource module.
4. Review all CMS and resource-related permissions.
5. Review database migrations.
6. Inspect the implementation of Master Prompt 03A.
7. Identify previously implemented features.
8. Identify remaining deficiencies.
9. Establish a safe Git checkpoint where authorized.
10. Prepare an incremental implementation plan.

Pay particular attention to:

- `OperationsAdminController.php`
- `PublicSiteController.php`
- `SecureFileController.php`
- `HtmlSanitizerService.php`
- `PrivateFileService.php`
- `routes/web.php`
- `resources/views/admin/operations/cms.blade.php`
- `resources/views/admin/operations/resources.blade.php`
- `resources/views/public/resource-show.blade.php`
- Public and administrative layouts.
- Existing CMS models and database tables.

Do not duplicate existing functionality.

Generate `CMS_03B_IMPLEMENTATION_PLAN.md` before proceeding.

### 4. Technology and architectural requirements

Maintain the existing technology stack:

- Laravel.
- PHP.
- MySQL or compatible MariaDB.
- Eloquent ORM.
- Laravel Blade.
- Tailwind CSS.
- Alpine.js.
- Livewire where beneficial.
- Vite.
- Spatie Laravel Permission.
- Lucide icons.
- Database-backed queues.
- Laravel Scheduler.
- PHPUnit or the existing test framework.

Use a modular monolithic architecture.

Refactor oversized CMS controller responsibilities into dedicated controllers and service classes where appropriate.

Suggested components include:

- CmsDashboardController.
- PageManagementController.
- PostManagementController.
- HomepageManagementController.
- MenuManagementController.
- MediaLibraryController.
- FaqManagementController.
- SeoManagementController.
- ResourceManagementController.
- ResourceReviewController.
- ContentPublishingService.
- ContentRevisionService.
- MediaManagementService.
- ResourceDownloadService.

Use naming conventions consistent with the existing repository.

Do not introduce unnecessarily complex infrastructure or dependencies.

### 5. Dedicated CMS administration dashboard

Replace or extend the existing combined CMS administration interface with a dedicated Content Management dashboard.

Include real database-driven statistics for:

- Total pages.
- Published pages.
- Draft pages.
- Archived pages.
- News articles.
- Scheduled articles.
- Pending content approvals.
- Media assets.
- Frequently asked questions.
- Technical resources.
- Resources awaiting technical review.
- Recently modified content.

Include:

- Recent administrative activities.
- Upcoming scheduled publications.
- Pending editorial reviews.
- Expired or overdue technical reviews.
- Quick actions for creating content.
- Search and filtering.
- Relevant notifications.

Create a responsive administrative sidebar containing:

1. CMS Overview.
2. Homepage Management.
3. Pages.
4. News and Articles.
5. Announcements.
6. Navigation Menus.
7. Media Library.
8. Frequently Asked Questions.
9. Technical Resources.
10. Resource Categories.
11. Technical Reviews.
12. SEO Management.
13. Website Settings.
14. Content Revision History.

Display modules according to user permissions.

Never use fabricated statistics in production.

### 6. Advanced website page management

Implement comprehensive website page management.

Authorized administrators must be able to:

- Create pages.
- Edit existing pages.
- Save drafts.
- Preview unpublished pages.
- Submit pages for review.
- Approve pages.
- Publish immediately.
- Schedule publication.
- Unpublish pages.
- Archive pages.
- Restore archived pages.
- Duplicate pages as drafts.
- Reorder pages where appropriate.
- Search and filter pages.

Each page should support:

- Page title.
- URL slug.
- Summary.
- Main content.
- Featured image.
- Page template.
- Author.
- Publication status.
- Publication date and time.
- Reviewer.
- Revision history.
- SEO title.
- Meta description.
- Canonical URL where applicable.
- Search indexing preference.

Provide pagination and bulk actions with appropriate permissions.

Prevent duplicate page slugs.

Protect essential system routes from being overwritten by user-defined page slugs.

Preserve the existing authoritative ABSID vision, mission and objectives.

### 7. Homepage management system

Implement a controlled, section-based homepage management system.

Do not create an unrestricted code execution or custom JavaScript editor.

Allow authorized users to configure, reorder, show or hide approved homepage sections.

Support the following section types:

1. Hero banner.
2. Association introduction.
3. Vision and mission.
4. Association objectives.
5. Membership categories.
6. Membership application process.
7. Featured members.
8. Upcoming events.
9. Latest news.
10. Technical resources.
11. Approved partners.
12. Media gallery.
13. Public safety awareness.
14. Frequently asked questions.
15. Membership call to action.
16. Contact information.

For the hero banner, support:

- Headline.
- Supporting text.
- Background image.
- Image alternative text.
- Primary button label.
- Primary button destination.
- Secondary button label.
- Secondary button destination.
- Publication status.
- Display order.
- Optional start and end dates.

Use controlled section templates that preserve consistent branding, responsive behavior and accessibility.

Provide homepage preview functionality before publishing changes.

Allow approved section reordering through an accessible drag-and-drop interface or equivalent ordering controls.

Do not expose unpublished content publicly.

### 8. Dynamic navigation menu management

Implement a database-driven menu management system.

Support:

- Main desktop navigation.
- Mobile navigation.
- Footer navigation.
- Quick links.
- Member dashboard navigation where appropriate.

Authorized administrators must be able to:

- Create menu items.
- Edit menu labels.
- Select internal pages.
- Link to approved system routes.
- Add external links.
- Create dropdown menus.
- Reorder menu items.
- Enable or disable items.
- Manage parent-child relationships.
- Define appropriate visibility conditions.

Each menu item should support:

- Menu location.
- Label.
- Link type.
- Destination.
- Parent item.
- Display order.
- Publication status.
- Open-in-new-tab preference.

Validate all destinations.

Reject unsafe URL schemes.

Prevent circular menu relationships.

Ensure administrator-controlled menu visibility does not replace server-side route authorization.

Provide fallback navigation if menu configuration becomes incomplete.

### 9. News, articles and press release management

Extend the existing news module into a comprehensive editorial system.

Support:

- Association news.
- Industry news.
- Technical articles.
- Public awareness campaigns.
- Safety announcements.
- Press releases.
- Conference reports.
- Training announcements.
- Partner activities.

Provide:

- Article creation and editing.
- Draft saving.
- Content preview.
- Editorial submission.
- Approval workflow.
- Scheduled publication.
- Unpublishing.
- Archiving.
- Author management.
- Featured images.
- Categories.
- Tags.
- Excerpts.
- Related articles.
- Search.
- Pagination.
- Publication history.
- SEO metadata.

Allow authorized officers to designate featured articles.

Allow article categories and tags to be managed administratively.

Do not publish unverified technical claims or fabricated association achievements.

Support external source attribution where an article refers to another publication.

### 10. Content editor

Integrate a maintained and Laravel-compatible rich-text content editor.

Select the editor after reviewing package compatibility, licensing and deployment requirements.

The editor should support:

- Headings.
- Bold and italic text.
- Ordered and unordered lists.
- Tables.
- Quotations.
- Links.
- Images.
- Captions.
- Code snippets where useful.
- Accessible alternative text.
- Undo and redo.
- Content preview.

Sanitize content server-side.

Prevent:

- Cross-site scripting.
- Unsafe HTML.
- Embedded malicious scripts.
- Dangerous iframes.
- Unsafe links.
- Unrestricted JavaScript execution.
- Event-handler attribute injection.

Reuse or strengthen the existing HtmlSanitizerService.

Do not rely only on client-side editor restrictions.

### 11. Announcement management

Extend the existing announcement system.

Support announcement categories such as:

- General announcements.
- Membership notices.
- Training opportunities.
- Executive council notices.
- Public safety notices.
- Conference announcements.
- Regulatory updates.

Allow targeting by:

- Public website.
- All registered members.
- Professional Members.
- Associate Members.
- Honorary Members.
- Applicants.
- Authorized executive groups.

Support priority, publication dates, expiry dates, status, attachments and publication history.

expired announcements must no longer appear as active notices.

Keep confidential member and executive announcements inaccessible to unauthorized visitors.

Email or other notification delivery should use the existing communication infrastructure.

Do not implement duplicate notification systems or initiate unauthorized bulk messaging.

### 12. Comprehensive media library

Develop a centralized media library for authorized CMS officers.

Support:

- Image uploads.
- PDF uploads.
- Approved document uploads.
- Media thumbnails.
- Search.
- Categories or collections.
- Alternative text.
- Captions.
- Attribution.
- Publication status.
- Upload history.
- File size reporting.
- File type identification.
- Media preview.
- Safe replacement.
- Archiving.
- Authorized deletion.

Allow media assets to be selected from the library instead of repeatedly uploading duplicate copies.

Support image optimization where compatible with the hosting environment.

Create appropriately sized thumbnails and responsive image variants where practical.

Distinguish between:

- Public assets.
- Member-only resources.
- Confidential administrative files.

Never move private membership documents into the public media library.

Validate file types, file signatures, sizes and extensions.

Prevent executable file uploads.

Do not permit an ordinary media library administrator to access sensitive member identity documents.

Before deleting an asset, identify whether it is referenced by published content.

Prevent accidental deletion of assets in active use.

### 13. Media gallery management

Extend the public photo gallery.

Support categories or albums for:

- ABSID conferences.
- Training and workshops.
- Solar exhibitions.
- Public awareness campaigns.
- Professional development events.
- Approved partnership activities.
- Association meetings.

Allow authorized officers to:

- Create albums.
- Upload multiple images.
- Edit captions.
- Set cover photographs.
- Reorder photographs.
- Publish and unpublish albums.
- Archive photographs.

Ensure permissions and consent requirements are respected when publishing photographs of identifiable individuals.

Clearly distinguish illustrative images from actual association activities.

Do not publish fictional images as evidence of real events.

### 14. Frequently asked questions management

Complete the existing FAQ module.

Implement:

- FAQ creation.
- FAQ editing.
- Question categorization.
- Rich-text answers with sanitization.
- Publication controls.
- Display ordering.
- Search.
- Pagination.
- Archiving.
- Revision history.

Suggested categories include:

- About ABSID.
- Membership eligibility.
- Membership application.
- Fees and payments.
- Executive endorsements.
- Certificates and ID cards.
- Training and development.
- Member services.
- Public verification.
- Technical resources.
- Welfare.

Ensure FAQ answers remain consistent with the official membership rules.

Do not allow ordinary FAQ content to alter approved fee schedules or constitutional workflows.

### 15. Executive council and governance content

Create or improve administrative management of approved public governance information.

Support:

- Executive council profiles.
- Approved officer photographs.
- Official positions.
- Public biographies.
- Organizational structure.
- Approved constitution documents.
- Code of conduct.
- Governance policies.
- Official resolutions approved for publication.

Where possible, integrate executive profiles with the existing executive appointments module.

Do not create a separate conflicting source of executive authority.

Clearly distinguish public executive profile information from system-level permissions and governance authorization.

Hide personal addresses, private telephone numbers, identity documents and confidential appointment records.

Prevent publication of unapproved governance documents.

### 16. Content publishing and approval workflow

Implement a controlled content lifecycle.

Suggested states:

- Draft.
- Submitted for Review.
- Changes Requested.
- Approved.
- Scheduled.
- Published.
- Unpublished.
- Archived.

Allow an officer with the appropriate permission to perform each transition.

Implement:

- Editorial submission.
- Reviewer assignment.
- Review comments.
- Correction requests.
- Resubmission.
- Approval.
- Immediate publication.
- Scheduled publication.
- Unpublishing.
- Archiving.

Maintain a complete publication history.

Allow authorized reviewers to compare content changes.

Do not automatically publish safety-critical technical resources through ordinary editorial approval.

Technical publications must follow the separate review process described below.

### 17. Content revision and rollback management

Implement version history for pages, articles and applicable resource content.

For every significant content update, record:

- Content type.
- Content identifier.
- Revision number.
- Previous content.
- Updated content.
- Author.
- Change summary.
- Timestamp.
- Approval status where applicable.

Provide a revision comparison interface.

Allow authorized users to restore historical versions as new drafts.

A restored version must not automatically bypass required publication approvals.

Use database transactions for critical revision operations.

Do not overwrite the audit trail.

### 18. Scheduled publishing

Implement shared-hosting-compatible scheduled content publishing.

Support:

- Future publication date.
- Future publication time.
- Optional expiry date.
- Scheduled homepage banners.
- Scheduled announcements.
- Scheduled news articles.
- Scheduled public pages.

Use Laravel Scheduler and database-backed records.

Prevent premature publication.

Ensure future-dated content is not publicly accessible through direct URLs before its publication time.

Implement idempotent scheduler processing.

Configure time display for Africa/Lagos.

Maintain consistent timestamp handling.

Document the required Hostinger cron configuration.

Do not require continuously running Node.js services.

### 19. Technical Knowledge Centre

Develop the existing ABSID technical resource library into a comprehensive Technical Knowledge Centre.

The knowledge centre must support the association's objectives of professional competence, technical safety, responsible installation practices and industry knowledge exchange.

Provide searchable and categorized resources covering:

- Solar PV Fundamentals.
- Solar PV System Design.
- Photovoltaic Modules.
- Solar Charge Controllers.
- Inverters.
- Battery Energy Storage Systems.
- Electrical Protection.
- DC and AC Wiring.
- Earthing and Lightning Protection.
- Installation Safety.
- Testing and Commissioning.
- Maintenance.
- Troubleshooting.
- Energy Audits.
- Environmental Sustainability.
- Professional Ethics.
- Technical Standards.
- Industry Regulation.
- Renewable-Energy Business Management.

Make resource categories administratively configurable.

Do not assume that third-party technical standards may be publicly reproduced or redistributed without permission.

### 20. Supported technical resource types

Support the following resource types:

- Technical articles.
- PDF documents.
- Training handouts.
- Installation checklists.
- Maintenance guides.
- Technical case studies.
- Troubleshooting guides.
- Technical diagrams.
- Videos.
- External links.
- Approved calculators or tools.
- Official regulatory publications.
- Approved manufacturer documentation.

Each resource should include relevant metadata:

- Title.
- Slug.
- Description.
- Resource category.
- Resource type.
- Author.
- Publisher or organization.
- Source attribution.
- Source URL where applicable.
- Publication date.
- Last review date.
- Next review date.
- Version number.
- Applicable equipment or manufacturer where relevant.
- Access level.
- Technical review status.
- Publication status.
- Featured image.
- Supporting files.

Do not invent technical citations, author identities, manufacturer specifications or regulatory approvals.

### 21. Technical resource authoring and administration

Authorized resource officers must be able to:

- Create resources.
- Edit existing resources.
- Upload approved documents.
- Save drafts.
- Categorize resources.
- Add tags.
- Submit resources for review.
- Preview resources.
- Replace resource attachments.
- Schedule publication.
- Unpublish resources.
- Archive obsolete resources.
- Create new revisions.
- Manage source attribution.

Provide dedicated list views with:

- Search.
- Pagination.
- Category filters.
- Access-level filters.
- Resource-type filters.
- Review-status filters.
- Publication-status filters.
- Author filters.
- Review-date filters.

Include appropriate permissions and audit logging.

### 22. Secure resource download management

Review any download improvements already implemented during Master Prompt 03A.

Preserve and extend secure resource download functionality.

Support:

- Public resource downloads.
- Members-only resource downloads.
- Authorized administrative resource downloads.
- Resource file previews where safe and supported.
- Accurate filenames.
- Appropriate content types.
- Download counters.
- Download activity records where appropriate.

Ensure every protected download checks:

- Authentication.
- Active membership where required.
- Resource access level.
- Resource publication status.
- Technical review status.
- File existence.
- Relevant administrative permissions.

Do not allow private or unapproved files to be accessed directly through predictable storage URLs.

Unapproved safety-critical resources must not be publicly accessible through uploaded file links.

Use authorized download controllers or equivalent secure file-serving mechanisms.

### 23. Technical review and quality assurance

Implement a dedicated technical review workflow for safety-critical resources.

Suggested review states:

- Draft.
- Awaiting Technical Review.
- Under Technical Review.
- Corrections Required.
- Resubmitted.
- Technically Approved.
- Rejected.
- Review Expired.
- Superseded.
- Archived.

Authorized technical reviewers should be able to:

- View submitted resources.
- Review technical content.
- Request corrections.
- Record technical observations.
- Approve resources.
- Reject resources.
- Set review dates.
- Identify superseded publications.
- Record source verification.

Keep technical approval separate from ordinary editorial publishing permission.

Prevent unauthorized publication of unapproved safety-critical content.

Maintain reviewer identity, review date, resource revision and review decision.

Material changes to an approved safety-critical resource must trigger a fresh technical review.

Ensure that the review relates to the actual published revision of the resource.

Do not allow technical approval to be silently transferred to altered content.

### 24. Technical review checklist

Provide a configurable technical resource review checklist.

Suggested checklist items include:

- Technical accuracy.
- Correct electrical terminology.
- Appropriate units.
- Relevant source references.
- Manufacturer specification consistency.
- Appropriate safety precautions.
- Clear scope and limitations.
- Applicable technical standards identified.
- No unsupported regulatory claims.
- No misleading professional certification claims.
- Adequate revision information.
- Appropriate publication access level.

The checklist assists authorized reviewers but does not constitute professional certification.

Final approval remains subject to qualified technical review and association policy.

Do not automatically approve electrical installation instructions on the basis of AI-generated content alone.

### 25. Technical resource review reminders

Implement review-date management.

Allow authorized officers to define appropriate review intervals for different resource categories.

Support:

- Upcoming review reminders.
- Overdue review alerts.
- Technical reviewer notifications.
- Review assignment lists.
- Review completion status.
- Resource supersession.
- Review history.

Do not invent mandatory review intervals as official ABSID policies.

Make proposed defaults configurable and clearly identify them as pending approval.

Apply approved rules for whether overdue resources remain visible, receive a warning or are withdrawn.

Use the existing notification and scheduling architecture.

### 26. Member knowledge centre experience

Provide an enhanced Technical Knowledge Centre for registered members.

Include:

- Resource dashboard.
- Category browsing.
- Full-text search where practical.
- Keyword filters.
- Recently published resources.
- Featured technical resources.
- Latest safety updates.
- Download buttons.
- Resource source information.
- Review status.
- Resource version information.
- Saved resources or bookmarks.
- Personal resource download history, where appropriate.

Allow members to save useful resources to their profiles.

Keep resource bookmarks private to their owners.

Ensure suspended or revoked membership accounts cannot access restricted resources.

Do not confuse reading or downloading a technical resource with completion of an accredited training course.

### 27. Public knowledge centre experience

Provide a well-organized public knowledge centre containing approved public resources.

Include:

- Public safety awareness materials.
- Solar energy educational articles.
- Guidance on choosing professional installers.
- Equipment maintenance awareness.
- General renewable-energy information.
- Approved technical publications.
- Search and filtering.
- Clear author and source attribution.

Display members-only resources using approved metadata where appropriate without revealing their private contents.

Provide a membership call to action for resources restricted to registered members.

Avoid misleading professional or regulatory accreditation claims.

### 28. SEO administration

Implement comprehensive SEO management for approved public content.

Support:

- Page-specific SEO titles.
- Meta descriptions.
- Open Graph titles.
- Open Graph descriptions.
- Social sharing images.
- Canonical URLs.
- Sitemap inclusion.
- Search indexing preferences.
- URL slug management.
- Appropriate structured data.
- Website-wide default SEO settings.

Update the existing sitemap automatically as public content changes.

Exclude drafts, private resources, unpublished pages, administrative interfaces and member-confidential content.

Prevent duplicate canonical URLs.

Validate redirect destinations.

When an established public slug changes, support an appropriate permanent redirect where authorized.

Do not introduce redirect loops.

Do not rely on SEO settings as a substitute for authorization.

### 29. Public website design and consistency

Preserve and enhance the existing professional renewable-energy design identity.

Use the established approved branding or the existing provisional palette:

- Forest green.
- Energy green.
- Solar gold.
- Deep navy.
- Off-white.
- White.

Ensure consistency across:

- Headlines.
- Typography.
- Buttons.
- Images.
- Content cards.
- Resource categories.
- Navigation menus.
- Forms.
- Tables.
- Pagination.
- Public and administrative layouts.

Use responsive layouts for desktop, tablet and mobile.

Maintain readable typography, appropriate spacing, accessible contrast and keyboard navigation.

Avoid excessive animations or decorative elements that reduce usability.

### 30. Roles and permissions

Extend the existing permission system with granular CMS and technical resource permissions.

Proposed permissions include:

- cms.dashboard.view
- cms.pages.view
- cms.pages.create
- cms.pages.update
- cms.pages.archive
- cms.pages.restore
- cms.pages.preview
- cms.homepage.manage
- cms.menus.manage
- cms.posts.manage
- cms.posts.review
- cms.posts.publish
- cms.media.upload
- cms.media.manage
- cms.faq.manage
- cms.announcements.manage
- cms.seo.manage
- cms.revisions.view
- cms.revisions.restore
- resources.view_public
- resources.view_private
- resources.create
- resources.update
- resources.submit_review
- resources.review
- resources.approve_safety
- resources.publish
- resources.archive
- resources.manage_categories
- resources.manage_reviews
- resources.reports.view

Review and map existing permissions before creating new ones.

Avoid conflicting or redundant permission names.

Preserve backward compatibility.

Distinguish:

- Content Author.
- Content Editor.
- Publisher.
- Media Administrator.
- Technical Resource Officer.
- Technical Reviewer.
- Authorized Executive Officer.
- System Administrator.

Treat these as proposed system roles or permission groupings, not newly established constitutional offices.

Enforce every permission server-side.

Do not rely only on hidden navigation items.

### 31. Database architecture

Review the existing database schema before creating new tables.

Reuse existing tables including, where applicable:

- pages
- posts
- media_items
- faqs
- announcements
- technical_resources
- resource_categories
- system_settings
- audit_logs
- users
- permissions

Introduce new tables or extend existing ones only where required.

Suggested structures include:

- homepage_sections
- homepage_banners
- navigation_menus
- navigation_menu_items
- post_categories
- tags
- taggables
- media_collections
- media_collection_items
- content_revisions
- content_reviews
- content_publication_histories
- resource_revisions
- resource_reviews
- resource_review_checklists
- resource_review_checklist_items
- resource_attachments
- resource_bookmarks
- resource_downloads
- url_redirects
- seo_metadata

Refine these structures according to the existing architecture.

Do not create unnecessary duplicate tables.

Implement:

- Foreign keys.
- Unique constraints.
- Appropriate indexes.
- Safe deletion rules.
- Referential integrity.
- Transactional consistency.
- Historical record preservation.

Use backward-compatible migrations.

Do not run destructive migration commands on existing association databases.

### 32. Search and filtering

Implement efficient database-driven search for public and administrative content.

Support relevant searches across:

- Pages.
- News articles.
- FAQs.
- Technical resources.
- Resource categories.
- Media assets.
- Content authors.
- Technical reviewers.

Provide search filters according to available metadata.

Optimize search queries using appropriate indexes, pagination and eager loading.

Use database-native full-text search where compatible and beneficial.

Do not require Elasticsearch, external search services or Redis.

Prevent private content from being disclosed through search results, result counts, excerpts or suggestions.

### 33. CMS security requirements

Implement and verify:

- Server-side authorization.
- CSRF protection.
- Input validation.
- XSS prevention.
- Content sanitization.
- SQL injection prevention.
- Secure image uploads.
- Secure document uploads.
- Private file access controls.
- Draft content protection.
- Preview token security.
- Safe URL validation.
- Prevention of unauthorized publication.
- Prevention of unsafe rich-text content.
- Audit logging.
- Appropriate rate limiting.

Inspect existing security hardening introduced during Master Prompt 03A.

Do not remove or weaken these controls.

Ensure content previews and scheduled publications cannot bypass authorization.

Validate all user-supplied file names and download requests.

Protect archived, unpublished and superseded content from unintended public exposure.

### 34. CMS and technical resource reports

Provide appropriate administrative reports covering:

- Published content.
- Draft content.
- Pending editorial reviews.
- Scheduled publications.
- Archived content.
- Content activity by author.
- Media library usage.
- Resource distribution by category.
- Resource distribution by access level.
- Pending technical reviews.
- Overdue resource reviews.
- Approved and rejected resources.
- Resource download activity.

Support:

- Search.
- Filters.
- Date ranges.
- Pagination.
- CSV export.
- Printable reports.

Preserve user privacy.

Restrict detailed member download activity to appropriately authorized officers.

Do not generate fabricated analytics.

### 35. Integration with existing ABSID modules

Ensure the enhanced CMS and Technical Knowledge Centre integrate with:

- Public homepage.
- Membership portal.
- Member dashboard.
- Administrative dashboard.
- News and announcements.
- Training and events.
- Executive council profiles.
- Partnerships.
- Role-based access control.
- Notification services.
- Audit logs.
- Existing system settings.

Reuse the existing training and events module when displaying upcoming programmes.

Reuse the existing professional directory when displaying approved featured members.

Reuse verified partner records when displaying approved partnerships.

Do not duplicate existing membership, payment, training or governance records.

### 36. Hostinger compatibility

Preserve the existing Hostinger deployment architecture.

Ensure:

- Compatible PHP dependencies.
- MySQL compatibility.
- Compiled Vite assets.
- Secure public document-root separation.
- Private file storage.
- Compatible image processing.
- Shared-hosting-compatible scheduled publishing.
- Database queue compatibility.
- Efficient file storage.
- Reasonable resource consumption.

Do not require continuously running Node.js processes, Docker, Redis or dedicated background services unless clearly documented as optional infrastructure improvements.

Inspect the existing deployment scripts before modifying them.

Do not initiate production deployment without explicit authorization.

### 37. Automated testing requirements

Implement automated tests for the following:

#### CMS

1. Authorized page creation.
2. Existing page editing.
3. Draft preview authorization.
4. Unauthorized publishing prevention.
5. Editorial review.
6. Scheduled publishing.
7. Unpublishing.
8. Archiving.
9. Revision creation.
10. Revision restoration.
11. Homepage section management.
12. Navigation menu ordering.
13. Invalid menu URL rejection.
14. Circular menu prevention.
15. FAQ editing.
16. SEO metadata validation.
17. Slug uniqueness.
18. Redirect loop prevention.

#### Media library

19. Authorized file uploads.
20. Invalid file rejection.
21. Private asset authorization.
22. Safe asset replacement.
23. Prevention of accidental deletion of referenced assets.
24. Media publication controls.

#### Technical Knowledge Centre

25. Resource creation.
26. Resource editing.
27. Public resource downloads.
28. Members-only download authorization.
29. Suspended member access denial.
30. Resource category management.
31. Technical review submission.
32. Technical reviewer authorization.
33. Correction requests.
34. Approval and rejection.
35. Revision-specific technical approval.
36. Prevention of unauthorized safety-critical publication.
37. Review reminders.
38. Resource bookmarking.
39. Resource archiving.
40. Prevention of private resource disclosure through search or direct URLs.

#### Regression verification

41. Existing membership application workflow.
42. Executive council endorsement and approval.
43. Payment verification.
44. Membership registration number generation.
45. Certificate and ID card generation.
46. Existing roles and permissions.
47. Administrative dashboard.
48. Training and events.
49. Welfare confidentiality.
50. Hostinger production build compatibility.

Use the existing testing conventions and an isolated testing database.

Do not modify real membership records during testing.

### 38. Browser-based verification

Use available browser verification tools to inspect:

- CMS dashboard.
- Page editor.
- Article editor.
- Homepage management.
- Navigation management.
- Media library.
- FAQ management.
- Content previews.
- Technical resource creation.
- Technical review dashboard.
- Public knowledge centre.
- Member knowledge centre.
- Resource download functionality.
- Search and filtering.
- SEO configuration.
- Responsive interfaces.

Test representative desktop, tablet and mobile viewport sizes.

Verify that every visible button performs its intended operation.

Correct broken links, overlapping elements, inaccessible controls and layout defects.

Capture screenshots of completed critical interfaces where possible.

Do not claim browser tests were performed if browser verification was unavailable.

### 39. Required documentation

Generate and maintain:

- `CMS_03B_IMPLEMENTATION_PLAN.md`
- `CMS_ARCHITECTURE.md`
- `CMS_USER_GUIDE.md`
- `CMS_PUBLISHING_WORKFLOW.md`
- `HOMEPAGE_MANAGEMENT_GUIDE.md`
- `NAVIGATION_MANAGEMENT_GUIDE.md`
- `MEDIA_LIBRARY_GUIDE.md`
- `TECHNICAL_KNOWLEDGE_CENTRE_GUIDE.md`
- `TECHNICAL_REVIEW_WORKFLOW.md`
- `SEO_ADMINISTRATION_GUIDE.md`
- `CMS_SECURITY_REPORT.md`
- `CMS_03B_TEST_RESULTS.md`
- `CMS_03B_COMPLETION_REPORT.md`

Update the existing:

- `DATABASE_SCHEMA.md`
- `ERD.md`
- `ROLE_PERMISSION_MATRIX.md`
- `REQUIREMENTS_AUDIT.md`
- `TEST_RESULTS.md`
- `KNOWN_ISSUES.md`
- `PRODUCTION_READINESS_REPORT.md`
- `CHANGELOG.md`

For each requirement, identify the actual implementation, affected files, database changes, test evidence and outstanding limitations.

### 40. Implementation sequence

Execute the implementation in the following controlled stages:

Stage 1 — Existing CMS and resource audit.

Stage 2 — CMS architecture and database enhancements.

Stage 3 — Advanced page, article and FAQ management.

Stage 4 — Content revision and publication workflow.

Stage 5 — Homepage and dynamic menu management.

Stage 6 — Comprehensive media library and photo gallery.

Stage 7 — Technical Knowledge Centre enhancements.

Stage 8 — Technical review and quality assurance workflow.

Stage 9 — Secure resource access and download management.

Stage 10 — SEO management and search optimization.

Stage 11 — CMS analytics, reports and integrations.

Stage 12 — Security testing, regression testing and browser verification.

Stage 13 — Documentation and completion assessment.

At the end of every stage:

1. Run applicable tests.
2. Check database consistency.
3. Verify relevant routes.
4. Inspect the user interface.
5. Correct discovered defects.
6. Update documentation.
7. Record implementation status.
8. Create an appropriate Git commit where authorized.

Do not progress past unresolved critical defects in dependent functionality.

### 41. Definition of done

Master Prompt 03B is considered complete only when:

- A comprehensive CMS administration interface exists.
- Pages and articles can be created, edited, reviewed and published.
- Existing content can be searched, filtered, paginated and archived.
- Homepage sections can be managed administratively.
- Navigation menus are database-driven.
- Media assets can be safely managed.
- FAQs can be fully administered.
- Content revision history is functional.
- Scheduled publication is functional.
- Authorized officers can manage the Technical Knowledge Centre.
- Public and private resource downloads work correctly.
- Technical resources can undergo revision-specific professional review.
- Unapproved safety-critical resources cannot be publicly accessed.
- Technical review reminders are functional.
- Members can browse and save technical resources.
- SEO metadata can be managed.
- Administrative reports are accurate.
- Server-side permissions are enforced.
- Existing membership and financial workflows remain functional.
- Automated regression tests pass.
- Public and administrative interfaces are responsive.
- Hostinger compatibility is preserved.
- Technical and user documentation is updated.
- Remaining limitations and association approval requirements are documented.

### 42. Final execution instructions

Begin by inspecting the existing ABSID repository and verifying the actual results of Master Prompt 03A.

Do not merely generate another implementation proposal.

Implement the complete functionality described in this prompt.

Verify every existing feature before replacing or extending it.

Do not introduce unnecessary dependencies.

Preserve existing data and business rules.

Do not fabricate association content, technical approvals, test results or implementation completion claims.

Request explicit authorization before:

- Production deployment.
- Destructive database operations.
- Public publication of unapproved content.
- Live payment operations.
- Bulk external communication.

Conclude with one of the following assessments:

- Master Prompt 03B successfully implemented and verified.
- Master Prompt 03B conditionally complete, subject to documented dependencies.
- Master Prompt 03B incomplete, with specific implementation blockers.

Begin implementation immediately.
