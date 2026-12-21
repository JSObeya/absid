# 03B verification scope and security findings

Keep this branch local pending review. See AUDIT_03A_INDEPENDENT_VERIFICATION_REPORT.md for the baseline. Admin routes require the existing active, authenticated, verified, two-factor and admin permission middleware. State changes use CSRF-protected forms. Protected media and resource delivery checks current session eligibility. No public draft tokens were issued.

|Risk|Control and follow-up|
|---|---|
|Premature exposure|Version and time predicates on the public resource list, home, sitemap, detail and download. Staff permission allows file inspection. Verify old public disks and CDN caches separately before rollout.|
|Privilege separation|Existing cms.manage and cms.publish remain broad. Review authority remains resources.approve_safety. Ordinary non-safety resource creation can still publish directly if the draft option is unchecked. Confirm role grants before wider use.|
|Revision integrity|Row locks and unique history sequence protect CMS edits. TechnicalResource model changes withdraw altered content. Query builder updates outside these paths must be prohibited operationally. Rehearse concurrent author saves.|
|HTML|Quill 2.0.3 loads on demand. HtmlSanitizerService is the server boundary. Test pasted lists, tables, links, malformed markup, source editing and accessibility before rollout. CSP still permits inline and eval.|
|Files|Gallery route restricts file namespace. Social images use published media. Test legacy paths, orphan cleanup and retention. Current reference checks cannot guarantee coverage of arbitrary old paths.|
|Personal information|Download history limited to active owner views. Administrative report omits member identity. Define retention for event logs. Audit sensitive payloads and employee access before launch.|
|Announcements|Audience and time filtered at query time. No bulk delivery. Validate official executive scope and category targeting with approved accounts.|
|Availability|Schedule requires cron. Verify database queue, mail outage handling, reminder delivery and timezone in staging. No live financial operations performed.|
