# Entity Relationship Diagram — `absid-membership-portal`

```mermaid
erDiagram
    USERS ||--o{ EXECUTIVE_APPOINTMENTS : "holds"
    USERS ||--o{ APPLICATIONS : "submits"
    USERS ||--o| MEMBERS : "becomes"
    USERS ||--o{ INVOICES : "billed"
    USERS ||--o{ AUDIT_LOGS : "triggers"

    MEMBERSHIP_CATEGORIES ||--o{ MEMBERSHIP_FEE_SCHEDULES : "defines"
    MEMBERSHIP_CATEGORIES ||--o{ APPLICATIONS : "categorizes"
    MEMBERSHIP_CATEGORIES ||--o{ MEMBERS : "classifies"

    APPLICATIONS ||--|| APPLICANT_PROFILES : "has"
    APPLICATIONS ||--o{ APPLICATION_REVISIONS : "snapshots"
    APPLICATIONS ||--o{ APPLICATION_DOCUMENTS : "attaches"
    APPLICATIONS ||--o{ APPLICATION_ENDORSEMENTS : "endorsed_by_2_execs"
    APPLICATIONS ||--o{ APPLICATION_REVIEWS : "screened_by"
    APPLICATIONS ||--o{ COUNCIL_DECISIONS : "decided_by"
    APPLICATIONS ||--o| HONORARY_NOMINATIONS : "nominated_for"
    APPLICATIONS ||--o| HONORARY_CONFERRALS : "conferred_by"
    APPLICATIONS ||--o{ APPLICATION_STATUS_HISTORIES : "tracks"
    APPLICATIONS ||--o{ INVOICES : "generates"
    APPLICATIONS ||--o| MEMBERS : "completes_as"

    EXECUTIVE_APPOINTMENTS ||--o{ APPLICATION_ENDORSEMENTS : "authorizes"

    INVOICES ||--o{ PAYMENTS : "paid_by"
    PAYMENTS ||--o| PAYMENT_RECEIPTS : "issues"
    PAYMENTS ||--o{ FINANCIAL_ADJUSTMENTS : "adjusted_by"

    MEMBERS ||--o{ MEMBERSHIP_STATUS_HISTORIES : "tracks"
    MEMBERS ||--o| DIRECTORY_LISTINGS : "opts_into"
    MEMBERS ||--o{ MEMBERSHIP_CERTIFICATES : "issued"
    MEMBERS ||--o{ MEMBERSHIP_ID_CARDS : "issued"
    MEMBERS ||--o{ WELFARE_CASES : "applies_for"
    MEMBERS }o--o{ PROFESSIONAL_SPECIALIZATIONS : "specializes_in"

    DOCUMENT_TEMPLATES ||--o{ MEMBERSHIP_CERTIFICATES : "formats"
    DOCUMENT_TEMPLATES ||--o{ MEMBERSHIP_ID_CARDS : "formats"

    TRAINING_PROGRAMMES ||--o{ EVENT_REGISTRATIONS : "enrolls"
    RESOURCE_CATEGORIES ||--o{ TECHNICAL_RESOURCES : "groups"
    PARTNERS ||--o{ PARTNERSHIP_ACTIVITIES : "logs"
```
