# Clarin Municipal HRIS — Production Implementation & Governance Guide

> **Canonical project specification and development rules** | Version **1.0.0** | Updated **2026-12-11** | Status: **Proposed for municipal/project approval**
>
> Scope: Municipal Human Resource Information System (HRIS), including Laravel backend/API, user interface, database, integrations, administration, and operations.
>
> **Important:** This guide defines the required approach. It does **not** certify that the application, a particular database schema, a role, or any module has already been implemented, tested, approved, or deployed.

## Read this first: non-negotiable rules

1. **Documentation is part of the feature.** Every **major change MUST update this Markdown file in the same pull request (PR) or change set**. No undocumented major change may be merged, released, or marked done.
2. **Security is server-side.** UI menu visibility is not authorization. Every sensitive API endpoint, query, record, download, and action MUST enforce authenticated, resource-scoped permissions.
3. **No self-approval.** Critical employee changes, salary changes, attendance corrections, leave decisions, payroll approvals, and privileged-role changes MUST follow documented authorization and segregation-of-duties rules. Exceptional cases require a separately approved, logged workflow.
4. **Production data is not disposable.** NEVER reset, truncate, seed demo data into, or destructively migrate a production database. Back up and test restoration before risky changes.
5. **No secrets or real personnel data in Git, logs, issue tickets, AI prompts, screenshots, or test fixtures.** Use synthetic data unless a formally approved, controlled exception is necessary.
6. **The first HRMO Head account is created manually through an approved, audited bootstrap procedure,** not through a public registration page, permanently enabled bootstrap endpoint, or reusable default credentials.
7. **Financial and personnel records require traceability.** Every approval and privileged change needs an actor, time, subject, decision, and appropriate before/after evidence; protect the audit trail against ordinary edits/deletion.
8. **Changes require proof.** Validation, authorization tests, negative-path tests, and deployment/rollback evidence are required before production release.
9. **Requirements are not implementation evidence.** Mark any uncertain table name, route, integration, form, law-dependent rule, or workflow as **proposed** until verified against the actual repository and municipal approvals.
10. **If this guide conflicts with a binding law or formally approved municipal policy, stop and obtain a recorded decision** from the relevant office(s); do not silently assume this draft overrides them.

## Part A — Mandatory production engineering rules

### A1. Document authority, roles, and status

- **Single source of truth:** Maintain this document as `docs/Clarin_HRIS_Production_Guide.md` in the application repository (the file provided here can be copied to that path). Avoid parallel, diverging master specifications.
- **Change authority:** HRMO Head/business process owner approves HR workflows; payroll/accounting/treasury authorities approve their respective financial controls; MIS/technical lead approves infrastructure and access design; DPO/privacy lead reviews personal-data processing; designated project/release owner authorizes deployment. Record the actual names/positions and approved decision, not guesses.
- **Enforcement terms:** **MUST** = release requirement; **SHOULD** = strong recommendation requiring a documented reason if skipped; **MAY** = optional choice.
- **Status tags:** `PROPOSED`, `APPROVED`, `IMPLEMENTED`, `TESTED`, `DEPLOYED`, `DEPRECATED`, `BLOCKED`. A feature changes status only with verifiable evidence; keep these distinct.
- **The original functional overview in Part B is a preserved planning baseline.** Proposed URLs and dashboards are not confirmed routes and must not be described as live.

### A2. Major-change definition and mandatory Markdown update

A change is **MAJOR** if it affects any of the following, even when the code diff is small:

| Category                           | Examples                                                                                         | Required documentation                                                                    |
| ---------------------------------- | ------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------- |
| Authentication and authorization   | Roles, permissions, MFA, registration, password/reset flows, impersonation                       | Permission matrix, threat/risk impact, tests, recovery procedure                          |
| Database/model architecture        | New or changed tables, keys, nullable/unique rules, FK relationships, data migrations, retention | Root/child relationships, ERD or table map, migration + rollback/backout, data validation |
| Employee and 201-file data         | Personal fields, employee lifecycle, attachments, PDS/SALN access                                | Data classification, ownership, access and retention, form/workflow changes               |
| HR workflow/business rule          | Employee registration, approval chains, leave credits, attendance correction, appointments       | Actors, state machine, authorization, exceptions, audit requirements                      |
| Payroll and disbursement           | Formulas, salary schedule, deductions, finalization, payslip access, exports                     | Approved rule/version and effective date, reconciliation, approvers, test cases           |
| Public or internal API/integration | Route contracts, device import, notifications, external systems, file formats                    | API contract, validation, authentication, failure handling, data flows                    |
| Infrastructure/security/privacy    | Deployment, secrets, network, logging, encryption, backups, privacy handling                     | Security impact, operations runbook, restore/rollback test, approvals                     |
| Major UI/navigation/reporting      | Dashboards, privileged exports, visibility, sensitive summaries                                  | Role-to-screen mapping, data exposure review, accessibility/test evidence                 |
| Policy/dependency/legal update     | New rule, supported-version change, policy exception, vendor change                              | Reason, affected requirements, approval, transition/migration plan                        |

**Documentation-first and same-PR workflow:**

1. Write a **Change Record** (template A15) describing the current and proposed behavior, impact, risk, owner, and approval needed; add it to the **Change Register** (A14).
2. Before or alongside code, update the relevant section of this document: architecture, schema, permissions, workflows, API, security, tests, migration, operations, or status.
3. Implement in a reviewed branch. Include migration/compatibility notes and tests, and link the related ticket/PR (plain identifiers are acceptable until assigned).
4. In the **same PR**, update the Change Register with the specific documentation sections modified. Reviewer checks code vs document consistency; `docs-only` changes may be reviewed separately.
5. Before release, record approvals, test evidence, deployment version/date, monitored outcome, and rollback result or readiness. If these are pending, state `PENDING`, not `PASSED`.
6. An urgent security hotfix may follow an approved emergency path, but MUST update this guide within the hotfix change set or before final incident closure; document any temporary exception and expiry. Emergency handling never permits secret exposure or skipping required incident containment.

**PR acceptance rule:** For every PR labeled `major-change`, the canonical Markdown file MUST be changed. Technical review MUST also verify the correctness of the update; a cosmetic or unrelated edit does not satisfy this rule. Configure repository branch protection/CI for mandatory reviews and documentation checks; do not rely only on developer memory.

### A3. Architecture and Laravel code quality

- **Choose and pin a supported Laravel/PHP combination.** Confirm the versions from `composer.lock`, build/runtime and official Laravel deployment requirements; do not claim Laravel 12 or 13 is already installed.
- **Boundaries:** Controllers handle HTTP only; Form Requests validate/authorize inputs; Policies/Gates enforce permissions; Actions/Services implement business workflows; Eloquent models define relationships; queued Jobs handle suitable asynchronous work; Events are used deliberately and documented.
- **Separate `User` (login identity) from `Employee` (personnel record).** Their relationship, if needed, is optional until a verified business decision; a user may exist before an employee record (first HRMO Head), and employee records may exist without self-service accounts. No payroll logic should assume `users.id === employees.id`.
- **Use named domain operations** such as `ApproveLeave`, `CorrectAttendance`, `FinalizePayroll`, and `AssignRole` rather than duplicating authorization/business rules in controllers.
- **Use transactions** for atomic multi-table operations and lock/concurrency control for balances, approvals, payroll finalization, and one-time bootstrap. Ensure external side effects do not occur before transaction commit; use after-commit jobs or equivalent patterns.
- **Prevent duplicate processing:** use unique business keys, idempotency tokens where appropriate, and state checks for retried requests/imports/jobs.
- **Do not trust client fields** such as `user_id`, `role`, `status`, `salary`, `approved_by`, `department_id` or `is_admin`. Derive privileged values from authorized server-side context or approved workflows.
- **Use explicit allowlists** for input fields; no uncontrolled mass assignment; validate foreign keys against both existence and allowed organizational scope.
- **API behavior:** predictable status codes, stable validation errors, pagination for large records, filtering scoped to the current role, versioned contracts when consumers depend on them, and no sensitive exception traces in production responses.
- **Quality:** formatter/linter, static analysis where feasible, dependency vulnerability review, unit + feature tests, code review, and clear naming. Avoid hidden magic permissions or undocumented fallback access.

### A4. Proposed root/child data model and integrity rules

> **Proposed logical model, NOT an assertion that the uploaded files contain these actual tables.** Confirm and document real table names, columns, relationships, and cardinalities by inspecting the live project's migrations/schema before coding. No SQL schema dump was included in the two Markdown uploads.

| Logical root / aggregate        | Related child records (illustrative)                                                                  | Integrity rule                                                                         |
| ------------------------------- | ----------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------- |
| `users` (authentication)        | Role assignments, MFA factors, session/recovery events                                                | Unique login identity; controlled activation; secure role changes                      |
| `employees` (personnel)         | Addresses/contact, family, education, work history, documents, appointments, salary history, training | Stable employee identifier; sensitive details controlled by policy                     |
| `departments` / `org_units`     | Positions, reporting relationships, employee assignment history                                       | Valid organizational hierarchy; maintain effective dates                               |
| `plantilla_items` / `positions` | Approved assignment or occupancy history                                                              | Enforce approved item number uniqueness and non-overlapping occupancy where applicable |
| `attendance_imports`            | Raw device rows, normalized logs, correction requests and decisions                                   | Preserve source evidence; corrections should not silently overwrite raw rows           |
| `leave_requests`                | Approvals, attachments, leave-credit ledger entries                                                   | Enforce legal state transitions; ledger reconciles with balances                       |
| `payroll_periods`               | Payroll runs, line items, deductions, approvals, payslip artifacts                                    | No edits to finalized run; new adjustment/reversal with audit linkage                  |
| `vacancies`                     | Applicants, assessments, recommendations                                                              | PII scoped; documented recruitment review criteria                                     |
| `evaluation_cycles`             | Employee evaluations, review and sign-off history                                                     | Evaluator must be authorized and within scope                                          |
| `audit_events` (append-only)    | Referential subject/action details                                                                    | Independent access, immutability/tamper detection, retention policy                    |

**Every actual database change MUST document**: owning module, parent and child table, relationship (`1:1`, `1:N`, or `N:M`), primary/foreign keys, `ON DELETE` policy, nullability, defaults, unique/check constraints, indexes, effective-date rules, data sensitivity, backfill, test plan, and rollback/backout method.

- Apply **foreign keys and database constraints** in addition to Laravel validation. Prohibit orphan rows and silent cascade deletion of employee/payroll/audit records.
- Distinguish employment and appointment **history** from current assignment; historical data must remain reconstructable for a date/period.
- Treat employee codes, usernames, plantilla numbers, and other identifiers as **business identifiers**, not permission grants. Decide uniqueness scope in the approved schema.
- Use `DECIMAL` / integer minor units for monetary amounts as appropriate; never binary floating point for payroll calculation. Specify rounding, effective-date and versioned rules only after approval.
- Store timestamps consistently (UTC recommended), display official local date/time with `Asia/Manila` where required, and define cutoff/holiday handling for attendance and payroll.
- Soft deletes are **not** a substitute for records retention, confidentiality or audit; document whether deletion is permitted at all. Never delete approved payroll/audit evidence as a routine cleanup.
- Prefer **expand → backfill → validate → switch → contract** for incompatible production schema changes. Avoid destructive `migrate:fresh`, `db:wipe`, force seeders, unreviewed `DROP`, or one-step column removal in production.

### A5. Authentication, 2FA and role-based authorization

- Require **MFA/2FA for every human account**, and stronger controls for privileged accounts (e.g., authenticator app or security key where supported), in line with the HRIS baseline. Protect enrollment and recovery with identity verification and rate limits.
- Use Laravel authentication with secure, rotating sessions/tokens, secure/HttpOnly/SameSite cookie settings where applicable, login throttling, logout and session invalidation after credential/privilege changes. Document idle timeout and device/session policy before launch.
- Deny by default. **No direct API bypass** for role checks, even if a menu item is hidden. A global `super-admin` authorization bypass is forbidden for HR/payroll/financial approvals.
- **Scope permissions by action AND resource**: an Office Head can approve only assigned employees' requests; an employee can view only their own permitted payslips; an Auditor normally has read-only and time/scoped access; a Mayor normally views aggregated reports.
- Keep MIS system administration separate from HRMO business authority, salary approval, payroll release and DPO investigation authority.
- Explicitly log role assignment/removal, permission changes, MFA reset, lockout override, record export, and privileged view of sensitive files. Audit logs themselves must be access controlled.

**Minimum permission matrix (proposed; requires sign-off):**

| Role                      | Core access                                                    | Explicit restriction                                                         |
| ------------------------- | -------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| Employee                  | Own permitted profile, DTR, leave requests, payslips           | No other employee's PII, payroll administration or approval                  |
| Office/Department Head    | Scoped employees and assigned review queues                    | No cross-department access or unauthorized final approval                    |
| HR Officer                | Authorized employee/201-file maintenance; workflow preparation | Cannot independently approve own sensitive changes                           |
| **HRMO Head (`HR HEAD`)** | HR supervision and explicitly delegated HR approvals           | Not automatically payroll release, unrestricted privacy access, or MIS admin |
| Payroll Officer           | Prepare/check draft payroll and reports                        | Cannot independently release own run                                         |
| Municipal Accountant      | Approved payroll review/reconciliation                         | No implicit HR record edit or treasury authority                             |
| Municipal Treasurer       | Authorized approved disbursement outputs                       | No change to salary inputs or payroll calculations                           |
| Mayor/Management          | Aggregated/approved management analytics                       | No automatic individual PII/salary detail access                             |
| MIS/System Administrator  | Technical accounts, infrastructure, monitoring                 | No default 201-file reads or HR/payroll approvals                            |
| DPO                       | Authorized privacy requests, access/incident oversight         | Scope limited to privacy responsibilities                                    |
| Auditor                   | Auditable, generally read-only evidence                        | No editing source transactions without separate approval                     |

### A6. First HRMO Head account — secure _manual_ bootstrap

> The project plans to create the **first `HR HEAD` / HRMO Head** account manually. This is a **one-time controlled operation**, not an open registration flow. The exact role slug is a **proposed application identifier** and must match the codebase's verified role schema.

1. Obtain written approval from the proper municipal authority identifying the account holder and business role; independently verify their identity. Record approver, ticket/change ID, date, and operator.
2. Inspect actual tables/migrations to confirm `users`, `roles`, the assignment pivot/mapping, account status, MFA fields and audit mechanism. Document the real foreign keys in A4/change record **before** creating data.
3. Create or verify the **role/permission definitions** via version-controlled migrations/seed data, reviewed to avoid a broad administrator or payroll privilege. Production seeding must never contain real account credentials.
4. Create **exactly one intended named human account** through a restricted, temporary Artisan console command or a reviewed, one-time administrative process available only to authorized operators. Require an exact identifier, explicit approval reference, and dry-run/preflight mode; use a database transaction; safely fail if already provisioned. Never expose a publicly reachable setup route.
5. Use a cryptographically strong one-time enrollment/reset mechanism with short expiry delivered via a verified channel. Do not hard-code a password, reuse a default password, paste credentials in logs, or put plaintext secrets in `.env`, migrations, tickets or this guide.
6. Keep access **inactive/pending activation** until the user confirms identity, establishes their own credentials, and enrolls in MFA. Force secure completion; no privileged dashboard before enrollment.
7. Verify the assigned role and **negative permissions** (no payroll release, no MIS admin, no unrestricted disciplinary/SALN access). Test authorization as the account, not only by reading the sidebar.
8. Audit creation, operator, approval, role assignment, MFA activation and first successful sign-in **without writing passwords, MFA secrets or recovery codes to logs**. Securely disable/remove bootstrap tooling or the invocation path after completion.
9. Require independent review and a tested recovery procedure for loss of the first account; do not create secret backdoor accounts. Any second privileged account follows normal approved onboarding, not the first-user exception.

**Completion evidence:** verified user ID/account status; role/permission audit; MFA enrolled; denial tests; signed bootstrap approval; disabled bootstrap path; incident/recovery contact recorded. No real account credentials belong in this document.

### A7. HR domain approval and data-handling rules

- **Employee registration/201 files:** prepare → verify supporting documents → approve authorized activation; maintain change reasons and appointment history. Protect PDS, SALN, disciplinary, dependent, identification and medical/other sensitive fields with separate access checks where relevant.
- **Organization/plantilla:** only approved positions/salary grades may feed payroll. Reassignment must use effective dates and prevent conflicting assignment/occupancy. Approval authority and local forms require validation with HRMO.
- **Attendance/DTR:** preserve device import provenance, import batch, source row, timestamps and timezone; deduplicate imports; keep original logs immutable. Employee self-service supports reviewing monthly time records and opening existing DTR and correction screens. Corrections use request → supervisor review → HRMO validation → authorized decision → derived DTR recalculation, never silently replace raw records.
- **Leave:** draft → submitted → department review → HRMO credit/rule validation → authorized decision → ledger posting. Prevent double deductions, overlapping approved requests, unauthorized negative credit balances and duplicated approvals; define exceptions per approved CSC/municipal rules.
- **Payroll:** prepare → validate approved HR/attendance/leave inputs → calculate with rule version/effective date → independent review/reconciliation → required approval → finalize/lock → authorized disbursement output. **Preparers cannot independently approve/release their own payroll.** Closed payroll changes become authorized adjustments or a versioned rerun, never in-place edits.
- **Recruitment/performance:** limit applicant/evaluation access to the approved review panel and role; record scoring criteria, reviewer, status changes and decisions; document appointment transition to employee/201 file.
- **Exports/reports:** report-level filters must not bypass row-level permission checks. Audit sensitive exports, apply least-necessary fields, and protect stored/generated files, including temporary exports and printer workflows.
- Define status values, allowed transitions, approvers, time limits, exception paths, notification recipients, and audit evidence for each module **before implementation**; confirm them with the responsible offices.

### A8. Personal data privacy, file storage and security controls

- Apply Philippine **Republic Act No. 10173 (Data Privacy Act of 2012)** and its IRR, with DPO/legal review of the municipality's specific obligations. Appropriate organizational, physical and technical safeguards are required; this guide alone does not establish compliance.
- Maintain an approved inventory of personal data and processing purposes, lawful basis, collection notices, controller/processor responsibilities, third-party transfers, access review, retention and secure disposal, incident response, and privacy-request handling. Avoid assuming consent is always the proper lawful basis for public employment processing.
- Assess privacy/security impact **before** collecting new sensitive fields, integrating biometric devices, or sharing data externally. Keep an incident plan with owner, escalation, evidence preservation, notification decision process and statutory deadlines determined by DPO/legal review.
- Store 201-file uploads and sensitive exports on **private** storage, not publicly browseable directories. Enforce signed/short-lived authorized access, per-file authorization, strict extension/MIME/content validation, size limits, safe filenames, malware screening where feasible, and encryption where risk-appropriate.
- Encrypt traffic with HTTPS/TLS; use secure secrets management, least-privilege database/service credentials, secure hashing for passwords, key rotation procedures, and separation of production vs development data.
- Use output escaping, CSRF protections for cookie-authenticated state changes, SQL parameterization/ORM, strict CORS allowlists, security headers and documented rate limits. Threat-model high-risk paths using the current **OWASP ASVS** requirements as a testing baseline.
- **Log metadata, not content:** do not log passwords, tokens, MFA secrets, salary detail snapshots, medical details, document bodies, or unnecessary personal identifiers. Encrypt/protect centralized logs and audit access.
- Set data retention and legal holds only after DPO, HRMO and the required records-management authority approve; do not invent a blanket deletion period.

### A9. Production infrastructure, release and operational safety

- **Environment:** `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` generated and protected, production secrets outside version control, secure `.env`/secrets store; ensure only the application `public/` directory is web-served. Do not run the PHP development server as the production web server.
- **Infrastructure:** supported and patched PHP/Laravel/dependencies; TLS termination; least-privilege DB and storage access; production/non-production isolation; secure session/cache/queue service; firewall/network controls; tested time synchronization.
- **Build/deploy:** pin dependencies and use repeatable CI/CD builds; review package vulnerabilities; run tests/static checks; stage and smoke-test before production; approval and change window required for high-risk releases. Use Laravel's documented optimization commands where suitable for the installed version.
- **Migrations:** back up, review data volume/locks, stage-test, use backward-compatible steps and monitor. Apply production migrations only as part of an approved release. **Never run `migrate:fresh`, destructive seeders, or unreviewed rollback commands on production.** Rollback may require app compatibility or restore; do not assume every migration is safely reversible.
- **Asynchronous work:** restart/reload queue workers after release where applicable; retry rules must be idempotent; failures must be observable and alertable; use after-commit dispatch for transactional data.
- **Observability:** health checks, centralized error logging (with PII redaction), latency/error/queue/DB monitoring, audit-log integrity, alert recipients, security event review, and scheduled capacity checks. Define ownership and runbooks for incidents.
- **Backup and disaster recovery:** encrypted restricted backups with scheduled integrity checks and **documented restore drills**; verify restore of DB and document storage together. HRMO/MIS must approve RPO/RTO targets and recovery priority before launch; this draft intentionally does not invent numbers.
- **Recovery/rollback:** every major deployment has an owner, backward-compatibility note, feature disable option where possible, rollback/backout steps, and post-deploy acceptance checks. Do not claim zero-downtime guarantees without testing.
- **No unapproved direct production hotfix.** Emergency changes require recorded approver, incident ID, independent review as soon as practical, and the documentation rule in A2.

### A10. Minimum test and verification matrix

| Area                 | Required evidence before release                                                                                                        |
| -------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| Accounts/MFA         | Unauthorized enrollment/reset blocked; login rate limiting; session invalidation; first HRMO Head 2FA verified                          |
| Roles/scopes         | Authenticated-but-unauthorized endpoint returns 403; cross-department access denied; own-record-only checks; negative permission checks |
| DB/migrations        | FK/unique constraints; correct history; migration tested on representative anonymized copy; data/backout verified                       |
| 201 files/privacy    | Private file cannot be downloaded by URL without permission; restricted PII redaction; audit captures access without leaking content    |
| Attendance/leave     | Duplicate imports rejected; correction approval chain; ledger reconciliation; overlapping leave handling                                |
| Payroll              | Approved effective-date rules; independent approver; manual payroll reconciliation; rounding/boundary tests; finalization lock          |
| Workflow concurrency | Double-approval, concurrent request, retries, repeated import, and duplicate finalization cannot corrupt records                        |
| Exports/reports      | Per-role/department row filtering; forbidden report access; exported artifacts protected and audited                                    |
| Operations           | CI green; backups/restore evidenced; monitoring/alerts tested; smoke tests and rollback/backout plan recorded                           |

**Acceptance definition of done:** requirements and approval captured; implementation reviewed; role/negative tests pass; security/privacy impact assessed; DB migration/backfill reviewed; runbook/rollback checked; this Markdown's affected sections and Change Register updated; version/status and release approvals recorded. If any mandatory item is unmet, status is `BLOCKED` or `PROPOSED`, never `DEPLOYED`.

### A11. Deployment checklist (copy and complete per release)

- [ ] Release ID, owner, approver(s), scope, and deployment window recorded.
- [ ] All applicable major-change entries updated in A14 and relevant technical sections revised.
- [ ] Production configuration and secrets verified; `APP_DEBUG=false`; no test credentials or public setup routes.
- [ ] Least-privilege roles, API policies and MFA verified with negative tests.
- [ ] Automated tests, dependency/security scans and peer review passed.
- [ ] Schema migration/backfill safe, reviewed, and exercised in staging; data snapshots/backups available.
- [ ] Protected employee files and audit/event logs confirmed in scope and access controlled.
- [ ] Payroll rules and reconciliation signed off by the relevant offices, if payroll is affected.
- [ ] Disaster recovery/restore and backout plan are current and assigned to a named owner.
- [ ] CI/CD approved; monitoring and alert contacts prepared; queues/workers handled.
- [ ] Post-release smoke checks, audit evidence, and stakeholder sign-off completed.
- [ ] Release and change entries marked `DEPLOYED` **only after verification**.

### A12. CI and reviewer guardrail for documentation changes

**Repository setup to implement (not present or verified in the uploads):**

1. Add this file to source control at `docs/Clarin_HRIS_Production_Guide.md`.
2. Require PR review and passing tests on the protected main/release branch.
3. In the PR template, require: `Major change? Yes/No`, affected modules, security/privacy impact, DB changes, evidence, approvals, and a link to this document's change entry.
4. Add a CI check: **if a PR is marked `major-change`, fail unless the canonical Markdown file is modified**. A reviewer must reject empty/cosmetic-only updates.
5. For **all** PRs, require a human reviewer to decide whether the change is major; do not let a developer evade the check by omitting the label.
6. Ensure the release checklist checks the change record's documentation status. Keep branch-protection rules version-controlled or documented for operators.

**Suggested PR checklist:**

```text
[ ] Major change: YES / NO (explain)
[ ] Updated docs/Clarin_HRIS_Production_Guide.md or justified minor-only scope
[ ] Change Register ID and sections affected:
[ ] Affected tables/foreign keys/migration and backout:
[ ] Role matrix/authorization and privacy impact:
[ ] Test results including unauthorized paths:
[ ] Business owner, MIS, DPO and financial approval as applicable:
[ ] Rollback/operational impact:
```

### A13. Open decisions / production blockers — do not guess

| Decision required                                                         | Owner to confirm                            | Current status           |
| ------------------------------------------------------------------------- | ------------------------------------------- | ------------------------ |
| Existing repository, framework version, database engine and actual schema | MIS / technical lead                        | **UNVERIFIED**           |
| Verified `HR HEAD` role identifier and exact permissions                  | HRMO + MIS                                  | **PROPOSED**             |
| Manual first-account authority, operator, recovery process                | HRMO + MIS                                  | **PENDING APPROVAL**     |
| Current municipal departments, positions, plantilla and appointment rules | HRMO                                        | **PENDING CONFIRMATION** |
| Exact approval delegation/segregation of duties by transaction            | HRMO / Accountant / Treasurer / Management  | **PENDING CONFIRMATION** |
| Salary schedule, deductions, effective dates and contribution rules       | Payroll / Accountant / applicable authority | **PENDING CONFIRMATION** |
| Leave rules, CSC forms, biometric formats and DTR exceptions              | HRMO / responsible office                   | **PENDING CONFIRMATION** |
| Data classification, retention, privacy notices and incident procedures   | DPO / records authority                     | **PENDING CONFIRMATION** |
| Hosting, backup frequency, RPO/RTO, disaster recovery owner, monitoring   | MIS / project owner                         | **PENDING CONFIRMATION** |
| Actual dashboard/endpoint names and availability                          | Developers / MIS                            | **PROPOSED**             |

### A14. Change Register — MUST be maintained in THIS file

> Add **one row per major change** (not one row per release). **Never delete prior entries.** Links/IDs are placeholders until a real ticket/PR/deployment exists. Keep a dated history so the document and system do not drift apart.

| Change ID | Date (PHT) | Change and reason                                                                                                                                                           | Areas affected                                                                   | Required approval                               | Documented sections                                 | Status / evidence                                                                                                       |
| --------- | ---------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------- | ----------------------------------------------- | --------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| CHG-0001  | 2026-11-17 | Consolidated the two near-identical HRIS overview uploads; introduced mandatory production controls, manual first-HRMO-Head bootstrap process and change-documentation rule | Project governance, auth, DB, workflows, privacy, deployment                     | HRMO/MIS/DPO sign-off to be obtained            | Part A (A1–A15); preserved original scope in Part B | **PROPOSED** — document created; no application code or production deployment claimed                                   |
| CHG-0002  | 2026-12-10 | Redesign employee My attendance for monthly list and calendar review                                                                                                        | Employee portal, read-only attendance JSON, calendar, localization               | HRMO/MIS review and release approval pending    | A7, A14, A15, Part B §2.C                           | **PROPOSED** for release — implemented and tested locally. See [test evidence](#chg-0002--employee-monthly-attendance). |
| CHG-0003  | 2026-12-10 | Correct overnight DTRs and attendance validation, protect finalized payroll records, and update PHP dependencies with advisories                                            | Attendance, payroll, dependencies, CI                                            | HRMO/MIS and payroll release approval pending   | A7, A10, A14, A15                                   | **PROPOSED** for release. See [verification](#chg-0003--attendance-payroll-and-build-fixes).                            |
| CHG-0004  | 2026-12-11 | Redesign Attendance records and Import Attendance Logs to keep month, filters, and import results available across navigation.                                              | HR attendance overview, biometric imports, Form 48 entry point                   | HRMO/MIS review and release approval pending    | A7, A10, A14, A15, Part B §2.C                      | **PROPOSED** for release. See [verification](#chg-0004--hr-attendance-workspace).                                       |
| CHG-0005  | 2026-12-11 | Redesign employee directory, account creation, workbook import, password slips, and profile review. Finish attendance headers and punch timestamps.                         | HR attendance, employee onboarding, profile settings                             | HRMO/MIS review and DPO notice approval pending | A7, A8, A10, A14, A15                               | **PROPOSED** for release. See [verification](#chg-0005--employee-onboarding-and-profile-review).                        |
| CHG-0006  | 2026-12-11 | Move biometric ID controls into employee rows and require an explicit check.                                                                                                | Employee directory and biometric link verification                               | HRMO/MIS review and release approval pending    | A7, A8, A10, A14, A15                               | **PROPOSED** for release. See [verification](#chg-0006--inline-biometric-id-editing).                                   |
| CHG-0007  | 2026-12-13 | Track per-date leave decisions and leave credit movements                                                                                                                   | Leave, employee portal, Form 6, attendance                                       | HRMO/MIS review and release approval pending    | A14, A15                                            | See [scope and verification](#chg-0007--leave-dates-and-credits).                                                       |
| CHG-0008  | 2026-12-13 | Move leave dates, remove the paper upload and add local demo filing                                                                                                         | Leave request, review, Form 6 and demo setup                                     | HRMO/MIS review and release approval pending    | A14, A15                                            | [Leave filing verification](#chg-0008--leave-filing-and-demo-records)                                                   |
| CHG-0009  | 2026-12-14 | Show leave and travel on Form 48 and simplify four Form 6 options                                                                                                           | DTR, biometric import coverage, leave filing and ledger                          | HRMO/MIS review and release approval pending    | A14, A15, Part B §2.C                               | [Scope and verification](#chg-0009--dtr-remarks-and-form-6-options)                                                     |
| CHG-0010  | 2026-12-14 | Enable direct leave decisions by HR Office and HRMO Head                                                                                                                    | Leave applications and role authorization                                        | HRMO/MIS release review pending                 | A5, A14, A15                                        | [Direct leave review](#chg-0010--direct-leave-review)                                                                   |
| CHG-0011  | 2026-12-14 | File and review separate travel requests from the leave workspace                                                                                                           | Travel orders, employee portal, leave applications, DTR                          | HRMO/MIS release review pending                 | A5, A14, A15, Part B §2.C                           | [Travel filing and review](#chg-0011--travel-filing-and-review)                                                         |
| CHG-0012  | 2026-12-16 | Add dates by working-day count                                                                                                                                              | Employee leave, on-behalf leave and travel, leave settings                       | HRMO/MIS release review pending                 | A14, A15                                            | [Working-day date entry](#chg-0012--working-day-date-entry)                                                             |
| CHG-0013  | 2026-12-16 | Group long date additions in the leave and travel forms                                                                                                                     | Employee leave, HR on-behalf leave, travel date entry and totals                 | HRMO/MIS release review pending                 | A14, A15                                            | [Compact grouped leave dates](#chg-0013--compact-grouped-leave-dates)                                                   |
| CHG-0014  | 2026-12-16 | Show credits and eligibility by leave type on filing forms                                                                                                                  | Employee leave and HR on-behalf leave                                            | HRMO/MIS release review pending                 | A14, A15                                            | [Filing form credit summary](#chg-0014--filing-form-credit-summary)                                                     |
| CHG-0015  | 2026-12-17 | Correct leave dashboard totals and make travel approval independent of filing                                                                                               | Employee dashboard, HR dashboard and travel queue                                | HRMO/MIS release review pending                 | A14, A15                                            | [Leave and travel corrections](#chg-0015--leave-and-travel-corrections)                                                 |
| CHG-0016  | 2026-12-17 | Minimize shared employee data and password exposure and tighten release controls                                                                                            | Inertia props, employee onboarding, public help, container and dependency checks | HRMO/MIS release review pending                 | A8–A10, A14, A15                                    | [Privacy and release controls](#chg-0016--privacy-and-release-controls)                                                 |
| CHG-0017  | 2026-12-17 | Approve new HR-filed travel requests on filing and identify the filer in employee notifications                                                                             | HR travel, employee notifications, Form 48                                       | HRMO/MIS release review pending                 | A14, A15                                            | [Approval on travel filing](#chg-0017--approval-on-travel-filing)                                                       |

**Versioning:** `MAJOR.MINOR.PATCH` for this guide. MAJOR = changed business/security/data contract; MINOR = added approved functionality or policy; PATCH = clarification/formatting. Align each deployed release to the corresponding document Git commit and change IDs. The version does not imply the application uses that version.

### A15. Mandatory major-change record template

Copy the section below for each major change, place the completed record under the register or in an explicitly referenced subsection **inside this same Markdown file**, and link it from A14.

```md
#### CHG-XXXX — <clear title>

- Date/time (Asia/Manila):
- Author / owner:
- Business approver(s) / technical reviewer(s):
- Ticket / PR / release / Git commit:
- Status: PROPOSED | APPROVED | IMPLEMENTED | TESTED | DEPLOYED | BLOCKED
- Why change is needed / baseline before:
- Scope / behavior after:
- Affected roles and permitted/denied actions:
- Affected modules and routes/API contracts:
- Affected actual DB tables, root/child relations, FKs, indexes, data migration:
- Personal-data and security impact / risks / mitigations:
- Payroll/attendance/leave impact (or N/A):
- Rollout, backfill, downtime and rollback/backout plan:
- Test cases, negative-path evidence and results:
- Operations/backup/monitoring changes:
- Sections of this guide updated:
- Approvals and deployment verification:
- Known limitations / follow-up owner:
```

#### CHG-0007 — Leave dates and credits

- Date (Asia/Manila) — 2026-12-13. Business owner HRMO, technical owner MIS. Review, ticket assignment, production approval and deployment verification are pending.
- Scope — Employees file and read their own requests and ledger. The HRMO Head files on behalf, manages holidays and makes reasoned credit adjustments. HR Office records the 7.B recommendation. The HRMO Head finalizes per-date decisions after recommendation and cancels dates or entire applications with a reason. Reviewers cannot act on their own requests. By default, the filer cannot recommend or finalize an on-behalf application. Employees and HR cannot edit finalized decisions.
- Contract — Employee filing remains at `POST /hris/portal/my-leave-requests` and HRMO filing at `POST /hris/leave-applications/on-behalf`. Both accept a leave type, applicable details, commutation and dated portions, or a credit quantity for monetization and terminal leave. The quote endpoint returns exclusions and totals. The HR workspace uses scoped recommend, review, cancel and attachment routes. Mutation errors return validation feedback or 403 for denied access.
- Schema — Each `leave_application_dates` row has its own primary key, required application foreign key with restrictive deletion, unique application/date pair, and date/status index. A date defaults to Pending and stores its portion, credit source, paid and held units and decision reasons. `leave_credit_ledger` has restrictive employee, application, date and actor foreign keys, with application, date and actor optional. It indexes employee, source and posting order. A unique operation key guards month/source accrual and opening balances. The header records filing and reviewer identities, credit and decision snapshots and a private attachment path. The existing `attendance_holidays` calendar is shared.
- Accounting — Signed hundredths of a day preserve fractional balances. Holds reduce available credits. Releases offset holds. Deductions charge approved paid portions. Reversals restore cancelled deductions. Vacation and Mandatory/Forced use Vacation credits, Sick uses Sick, and other types default to None. Available credits are allocated in date order. When the employee allows Leave Without Pay, a date can contain both paid and unpaid portions. Credit-only requests use the selected source or Vacation before Sick when the leave type has no source. The 7.A snapshot is saved at submission and refreshed at final review. Later postings and cancellations preserve the finalized certification and decision.
- Default settings — `leave.bridge_nonworking_days`, `leave.on_behalf_unlinked_only` and `leave.on_behalf_independent_review` default to true. Calendar checks skip Saturdays, Sundays and configured holidays, and use Manila dates. `leave.monthly_vacation_rate` and `leave.monthly_sick_rate` default to 1.25 days each. The command processes a completed Manila month and includes Active and On Leave employees hired by month-end, plus employees with unknown hire dates. HRMO must validate accrual eligibility and rates before release.
- Migration and backout — Preview opening balances with fictional data in staging. The migration imports the latest legacy Vacation and Sick balance per employee and type. A separate Forced Leave balance is excluded because it shares Vacation. Historical range requests remain readable. Pending ranges without verified date rows can be cancelled and refiled using confirmed dates. Historical approvals require reconciliation before reversal. Back up the database and encrypted file storage. Stop accrual and restore the matched application, assets, database and file backup if new postings must be undone. Preserve post-release audit evidence before restoring. Migration rollback is guarded once new transactions exist.
- Privacy — Signed forms are encrypted and stored privately. Active HR reviewers can download signed forms and the access is audited. Reasons and decision history are restricted to the employee and authorized HR roles. Audit events store actors, subjects and decisions. Use `LEAVE_DEMO_FORMS=true` for fictional fixtures so printed forms carry the demo watermark.
- Operations — Run `php artisan leave:accrue YYYY-MM` for an approved period. Review opening balances, attachments, attendance and DTR exclusions, recommendation separation and cancellation in staging. Schedule accrual after HRMO approves eligibility and rates.
- Test evidence — 193 Laravel tests and 3,731 assertions passed with PHPStan, Pint, Vite+ and TypeScript checks. The localhost Chrome fixture verified date-based and credit-only filing, independent review, partial decisions, cancellation, credit and holiday administration, paper attachments, print certification, and attendance marking. The A4 test PDF contained all four decision sections and the fictional-data watermark on one page. Release verification is pending.

#### CHG-0008 — Leave filing and demo records

- Business owner HRMO, technical owner MIS. Release approval and production verification are pending.
- Both filing pages display Leave dates or Credits requested after 6.B and before 6.D. Dates remain required for dated requests. Monetization and terminal leave show a credit quantity. The server checks working dates and reports the reference and origin of any conflicting application for the same employee.
- The HRMO dropdown shows employee name, position and office. `LEAVE_HRMO_CAN_FILE_FOR_ANY_EMPLOYEE` defaults to true. The form, quote and submit paths include active employee records with or without login accounts. Set it to false to restrict filing to unlinked employee records.
- The forward migration drops the nullable paper attachment reference. The filing and review routes no longer write, read or serve signed paper files. Existing stored objects are outside this change and remain subject to the municipal retention policy. Back up the attachment reference before production rollout if retaining its mapping is required. Migration rollback recreates the column. Restoring the old references requires a verified backup.
- Run `php artisan db:seed --class=DemoLeaveSeeder --env=leave-demo` against a dedicated local SQLite database with a filename beginning `clarin-leave-demo` and `LEAVE_DEMO_FORMS=true`. The seeder supplies five unlinked and two linked fictional employees with three months of ledger accrual. Form 6 uses the existing stored certification and decision snapshots.
- Local verification — Chrome exercised the dated forms, skipped dates, row removal, the credit ledger, both overlap directions, on-behalf filing with the setting enabled and disabled, and the one-page Form 6 print. The fictional SQLite fixture had five unlinked employees, two linked employees and 42 monthly-accrual entries. `composer ci:check` passed 193 tests and 3,734 assertions. Production verification is pending.

#### CHG-0009 — DTR remarks and Form 6 options

- Form 48 resolves approved dated and historical leave and approved travel orders each time the selected cutoff loads. Holidays display Holiday. Other weekend dates leave Remarks blank and stay out of attendance totals. Overlapping approvals on workdays show both remarks with their source references. Half-day leave checks the working half for lateness and undertime.
- Each completed, included biometric export covers the dates from its first punch through its last. New imports save the calendar bounds in the batch summary. For older imports, coverage uses the earliest and latest surviving linked punches. Exports with no surviving linked punches and no stored coverage have no confirmed range. A covered workday with no attendance or approval counts as absent. Uncovered workdays without attendance or approval stay blank. The date caption shows the latest covered date in the selected period.
- attendance.dtr_flag_leave_with_punches defaults to true. Set its value to false in System settings to disable the whole-day leave overlap flag. Punches remain available. Approval and cancellation changes are recorded per date as attendance.dtr_remark_changed, with the previous and current approved remarks.
- The employee and HRMO filing pages keep the two Study Leave options as radio selections with dates and without details. Monetization and Terminal Leave record the selected option without dates or automatic credit holds or deductions. HR records the amount through a ledger adjustment. This supersedes the credit quantity described in CHG-0007 and CHG-0008.
- The schema migration drops the dedicated undated allocation column. Existing signed ledger entries remain the source of historical balances. Legacy open holds are released at review or cancellation. Cancelling a historical approved undated request reverses its outstanding recorded deduction. Rollback recreates the column. Restoring its previous values requires a matching database backup.
- Localhost browser checks used an isolated fictional database. Both filing pages submitted all four options and ticked their Form 6 boxes. DTR checks covered pending, rejected, approved and cancelled requests, backdated decisions, overlaps, raw punches, leave flags, holidays and weekends, and covered absences versus uncovered blanks. Production verification is pending.

#### CHG-0010 — Direct leave review

- Active HR Office and HRMO Head reviewers can make a final decision on an eligible pending leave application. Either role can also save the optional Form 6 recommendation in section 7.B. The recommendation can stay blank when the reviewer decides directly. This updates the approval sequence in CHG-0007.
- Reviewers cannot act on their own leave. The existing independent-review setting for on-behalf filing still applies. HRMO Head retains cancellation and on-behalf filing. Each final decision records the actor and retains the existing credit and attendance updates.
- Existing pending applications follow the new authorization rules. Historical applications without verified dates still require refiling before a decision. The change needs no schema migration. Local tests use fictional employee records.

#### CHG-0011 — Travel filing and review

- The employee and on-behalf forms have a Request type selector and reuse the same date editor. Travel and Leave drafts are kept separately while switching. Travel requires a location, purpose and working dates. It has its own reference and a per-date record. Travel events bypass the leave credit ledger and Civil Service Form 6.
- Employees file and see their own requests. HR Office and HRMO Head can file travel on behalf of eligible employees. This uses the existing leave employee eligibility and independent-review settings. HR Office and HRMO Head can decide each pending travel date directly or first record an optional recommendation. Each rejection requires a reason. HRMO Head can cancel an approved trip or selected approved dates with a reason. The actor and each decision or cancellation are audited. Travel follows the same direct-approval authorization as leave.
- A pending or approved leave or travel request blocks any other request on the same employee date, including opposite halves. Approved travel uses its confirmed dates and portions for Form 48 and the attendance context. Legacy overlaps show Leave and a review flag. Whole-day travel with punches uses the existing DTR review setting, which defaults to true. Holidays keep their label and ordinary weekends stay blank. Cancellation updates Form 48 from the underlying records.
- The employee portal has its own My travel requests view. The HR Travel requests entry opens the same paginated workspace filtered to Travel. The All view interleaves travel and leave by submission time and keeps source-specific actions and field privacy.
- The forward migration adds travel lifecycle metadata and per-date rows while preserving legacy travel orders. Older orders remain readable and supply the historical approved date range. New decisions require verified dates. Back up the database before deployment. Reverting the schema removes the new travel date records and workflow metadata.

#### CHG-0012 — Working-day date entry

- December 16, 2026 (Asia/Manila). Business owner is HRMO. MIS technical review and release approval are pending.
- Employee leave and authorized on-behalf leave and travel use the existing date card to add a working-day count. It uses the existing holiday and workweek rules. A conflict rejects the whole addition. Each date remains independently editable.
- The existing quote endpoint accepts a start date and working-day count and returns the final date. Submissions can include the origin and working-day position for each generated row. The server recalculates those positions and validates the submitted rows under the existing employee lock. Calendar changes produce a validation message. Existing endpoint authorization and employee scopes apply.
- HRMO Head can set the maximum dates per application under Leave Administration. The default is 90. The setting uses the existing system settings table without a schema change or backfill. Existing applications retain the same per-date records, credit allocation and audit events.
- Rollout and rollback need no data migration. Revert the application change to remove the date entry method and the limit. No new personal data or monitoring stream is introduced. Release approval and production verification are pending.
- Local verification used a dedicated SQLite database with fictional employees. Browser checks covered 1, 30, and 90 dates on the employee, HR Office, and HRMO Head forms. They also covered travel submission, mobile and keyboard input, date conflicts, per-row edits, and range-versus-count credit totals. Automated checks cover date expansion, limit configuration, and submission revalidation.

#### CHG-0013 — Compact grouped leave dates

- Date/time (Asia/Manila): 2026-12-16. HRMO is the business owner; MIS is the technical owner. HRMO/MIS review and release approval are pending.
- Baseline — Every requested date was rendered as a separate row, including long range and working-day-count additions.
- Scope — Rows added by one date range or working-day count are represented by a collapsed group in the employee and HR on-behalf leave forms, and in travel. Single-day additions remain individual rows. Expanding a group shows its latest three dates first, with an option to reveal the full scrollable list. Rows remain individually editable/removable; group removal requires confirmation. Leave groups show the effective day type, edited state and credits, and provide a group-level day-type selector. Travel groups omit leave credits and the group-level day-type selector.
- Data/API — Group membership and expansion are client-only presentation state. The existing quote and submit payloads continue to contain one record per date. No table, schema, credit calculation, hold/deduction, holiday/weekend rule, review, Form 6, or DTR behavior changes.
- Totals and dates — Existing Working days requested and Inclusive dates outputs are retained. The leave card shows Credits requested separately from the available-balance calculation. Group working-day totals count AM and PM as half days. The quote endpoint checks for active overlaps on dates whose day type or portion changed before the form applies the edit. Individual date labels use the existing inclusive-date style with weekday names.
- Security/privacy — No additional employee data is collected or persisted. Existing applicant authorization, employee scoping, server-side date validation and leave/travel submission paths remain in force.
- Rollout/backout — No migration or backfill is required. Reverting the frontend and this guide restores the prior per-date display without changing stored date rows.
- Test evidence — Localhost verification of 1-, 25- and 60-day requests on both employee and HR on-behalf leave forms is pending, as are group interaction, submission-row, build and test results. Release approval and production verification are pending.
- Known limitations — The application-configured holiday calendar was inspected for 2026-12-25 and 2027-01-01. Neither date was present; the calendar had one existing fictional holiday record. No demo holidays were added because the calendar was not empty.

#### CHG-0014 — Filing form credit summary

- December 16, 2026 (Asia/Manila). The employee and on-behalf leave forms reuse the Leave Credits entitlement rows and highlight the filing type. The read-only summary shows credits requested, pending holds and the projected remaining days. Mandatory / Forced uses Vacation for the projection and displays its separate annual quota.
- The existing private quote endpoint returns the applicant's eligibility, balances and pending holds. Vacation and Sick use the running ledger and the net holds across filing years. Yearly rows use the current Manila year and the Leave Credits page's existing calculation. Maternity retains its existing one-time basis.
- The availability list shows net days left. In the selected summary, Balance adds outstanding holds back so the separate On hold line subtracts them once. The filing controls continue to enforce applicant scope and the existing server-side eligibility and credit rules. No credit transactions, tables or backfill are required.
- Roll back by reverting the quote response and form display. Historical records and application decisions use the same stored rows. HRMO/MIS release review is pending.
- Localhost testing switched through all 14 leave types as an employee, HR Office and HRMO Head with fictional SQLite records. Verified ledger balances, pending holds, applicant changes, shortfall guidance and client/server eligibility. No production verification is claimed.

#### CHG-0002 — Employee monthly attendance

- Date (Asia/Manila) — 2026-12-10.
- Owners — HRMO for attendance; MIS for implementation and release. Review, ticket assignment and production approval are pending.
- Baseline — My attendance is a paginated table shared with other portal sections. Punches and correction actions require a separate view.
- Scope — The employee portal shows monthly totals, selectable list and calendar views, and recorded times with correction status. Form 48 and the existing correction request and decision process remain the workflow entry points. No changes to imports, approvals, source records, payroll or leave.
- Access — An active Employee account with mutual links between the user and employee can read its own month. Employee identifiers never select the data to return. Guests and other roles cannot read the monthly data.
- Contract — `GET /hris/portal/my-attendance?month=YYYY-MM` returns the Inertia page for browser visits and private, no-store JSON for requests accepting JSON. The Manila month is the default. Each returned record has the date, classified punches, resolved slots, first/last punch, nullable minutes worked and review reason, status, and nullable correction ID/status. Metadata includes the latest calendar date covered by a completed, included import, holiday labels, and summary totals. Invalid month input returns a validation error.
- Attendance interpretation — Show source punches and any approved slot changes. Respect effective schedules and overnight shift assignment. For display without a schedule, classify clock times against the existing Form 48 daytime reference. Label supplemental evening punches from 18:00 onward. Unrecorded dates past the municipal import watermark display Awaiting import. Dates with no known watermark can display No record. Both labels describe import or record availability. Late and undertime use existing schedule calculations when `ATTENDANCE_SELF_SERVICE_PUNCTUALITY` is enabled. It defaults to off pending confirmation of the grace period.
- Schema and privacy — Read existing attendance records, punches, import batches, effective biometric links and schedules, correction requests, and holiday records. No migrations, backfill or new collection. Return punch times without raw device identifiers, correction evidence, or decision comments. Cache a few months in the open page's memory for faster navigation. Clear them on leaving the page.
- Rollout and backout — Release the matching PHP and built frontend assets together with the punctuality flag off. Verify on staging with synthetic data. Revert the application change and rebuild assets to roll back. No data reversal or backup change is required.
- Test evidence — The 178-test Laravel suite and four Vite+ frontend tests passed. Coverage includes cross-account and role denials, overnight boundaries, import exclusion, correction status and time calculations, duration format, URL state, and calendar import labels. Chrome smoke tests used synthetic data at 360, 390, 768, and 1280 px and exercised correction prefill, Form 48, keyboard selection, Back/Forward, refresh, and retry. Offline navigation used the prefetched adjacent month. Staging and release verification are pending.
- Existing correction approval routing — The linked correction screen allows HRMO Head decisions on pending requests. HRMO should verify the existing routing against the supervisor-review stage in A7 separately from this read-only redesign.

#### CHG-0003 — Attendance, payroll and build fixes

- Date (Asia/Manila) — 2026-12-10.
- Owners — HRMO for attendance, payroll authorities for finalized data, MIS for verification and release. Production approval is pending.
- Attendance — My attendance and Form 48 group punches using the effective shift's work date. Correction filing uses the attendance timezone for the current date and proposed time. The import summary retains counts for unlinked device user ID zero.
- Payroll — Generic CRUD rejects create, move, update, and delete operations affecting a closed or already-released payroll period. Employee deletion also checks associated payroll periods before a cascade. Draft periods remain editable. The same roles retain their existing resource access.
- Dependencies and CI — Refresh the five Composer packages flagged by the advisory scan. Include Vite+ unit tests in CI and restore formatting, lint, and static typing checks.
- Data and rollback — Existing tables and APIs are reused. No migrations or backfill are required. Rebuild the application with matching lockfile and frontend assets for deployment or reversal. Coordinate the release with MIS and payroll owners.
- Verification — On 2026-12-11, 181 Laravel tests, four Vite+ tests, PHPStan, TypeScript, frontend checks, the production asset build, and both dependency audits passed locally. Chrome checks used synthetic data for employee attendance navigation and Form 48, ID zero counts and link visibility, and the released payroll deletion message and record preservation. Docker and MySQL staging verification remains pending.

#### CHG-0004 — HR attendance workspace

- Date (Asia/Manila) — 2026-12-11.
- Owners — HRMO for attendance and MIS for implementation and release. Ticket assignment, review, and production approval are pending.
- Overview — `GET /hris/attendance` accepts `month`, `q`, `workplace`, `status`, and pagination. Status totals cover the search and workplace results across pages. Present counts days with recorded presence, including days that require review. Missing punches counts incomplete and absent workdays. Existing schedule calculations supply late and undertime in minutes when determined. The selected month is passed to Civil Service Form 48. The demo route and assets are removed.
- Imports — `GET /hris/attendance/logs` opens the most recent import and its punch month when available. The month, assignment filter, and search use URL parameters. File history retains every completed import, including excluded files. Exclusion and restoration use the existing audit reason, original source rows, and recalculation. Effective biometric links determine monthly ownership. Device ID zero stays visible in unlinked counts. The existing link endpoint accepts positive IDs.
- Month input — Both pages let users type a month and year or use the browser’s month picker. A valid month applies in place and is saved in the URL.
- Access, data, and privacy — The attendance permissions and existing routes govern HR Office and HRMO Head access. Corrections and OB shows pending corrections and a read-only aggregate of pending travel orders overlapping the month. Employee names and numbers come from the existing directory. The change uses existing attendance, biometric, correction, travel order, workplace, and employee tables. No migrations, backfill, or new data collection are required.
- Existing approval routing — A7 specifies supervisor review followed by HRMO validation and an authorized decision. The existing correction queue still permits HRMO Head decisions on pending requests. HRMO owns the separate alignment of revalidation and routing.
- Rollout and backout — Release matching PHP and frontend assets together after HRMO/MIS review. Smoke-test monthly filters and import actions in staging. To roll back, revert the change and rebuild the frontend assets. Existing import and biometric actions retain their recorded audit trail.
- Verification — The Laravel suite, Vite+ unit tests, PHPStan, Pint, TypeScript, lint, and production asset build passed locally. Chrome checks with synthetic data covered partial month changes, shared URLs, status filters, Form 48, upload validation, exclusion, restoration, biometric linking, and keyboard focus. Local light and dark contrast samples met 4.5:1. Staging and release verification are pending.

#### CHG-0005 — Employee onboarding and profile review

- Owners — HRMO owns employee onboarding and review. MIS owns rollout and rollback. The DPO approves the privacy notice before release.
- Employees and bulk import — Directory filters use the existing employee fields and server pagination. Account creation and workbook import retain authorization, password confirmation, workbook validation, and biometric verification and locking. The preview distinguishes skipped employee numbers from held-back rows. Existing employees are never updated by the importer.
- Password slips — The result uses the existing no-store response and one-time Inertia flash. HR can reveal a slip on screen or print it. The separate distribution copy contains employee numbers, names, and signatures only. The browser asks HR to confirm that the slips printed.
- Profile drafts — Cancelling a requested field change removes that field and its dependent detail from the draft. The approved profile and other draft fields are retained.
- Account notifications — The bell shows new profile, leave, travel, and attendance correction activity for the linked employee account. It refreshes while the workspace is open. Sensitive details and reasons stay on the authorized record.
- Profile review — Notice versions and audit entries use the existing version creation workflow. The review page retains account and identifier audit events and adds privacy event filters. Field rules retain configured employment statuses. Eligibility choices keep None and Other at the ends of the list. Development placeholders remain restricted to local and test environments.
- Attendance — Localized headers and timestamps use the existing attendance queries. Device-local punch times retain their original clock values. Attendance computation and approval routing remain unchanged.
- Rollout and backout — Deploy matching PHP and frontend assets. No schema migration or backfill is required. Verify role access and onboarding with synthetic test data in staging. To back out, revert the change and rebuild assets. Existing employee accounts and audit events remain recorded. Staging verification and release approval are pending.
- Verification — Local checks passed 184 Laravel tests, five frontend tests, Pint, PHPStan, TypeScript, frontend lint, and the production asset build. Chrome smoke tests covered the six screens with synthetic records in a disposable database, including fresh attendance imports, biometric linking, workbook preview and creation, account validation and autofill attributes, and profile settings. The printed PDF contained separate slip and distribution pages. Sampled mobile header text met 4.5:1 in both themes.

#### CHG-0006 — Inline biometric ID editing

- Owners — HRMO owns biometric ID assignment and checking. MIS owns rollout and rollback. Staging verification and release approval are pending.
- Employees — HR can save, check, lock, and unlock an ID in the directory. A new or changed ID starts pending. Only Check verifies it, including after account creation or an attendance import. Check uses the existing effective punch ownership and hire-date rules. The directory refreshes its rows and missing-ID count in place.
- Assignment after removal — A blank start date uses the end of that employee's most recent closed biometric link. HR can enter a different start date. Overlapping links are rejected and historical punches keep their original owner.
- Effective dates — Links include the start timestamp and exclude the end timestamp, in Asia/Manila. Removal asks HR to confirm the end timestamp and keeps the closed link and source punches. A first assignment with no prior cutoff defaults to the start of the current day. The Employees and import workspaces let HR choose a different start. Overlap errors identify the holder and dates, and authorized HR roles can review link history from the directory. The change uses the existing tables and authorization rules. Staging verification and release approval are pending.
- Controls and audit — Existing role checks, password confirmation, effective dates, uniqueness, and locking apply. Audit records distinguish assignment, change, removal, check, lock, and unlock. Attendance records and DTR computation remain unchanged.
- Rollout and backout — Deploy matching PHP and frontend assets. No migration or backfill is required. Smoke-test the workflow with synthetic IDs. To back out, revert the change and rebuild the assets.
- Verification — 185 Laravel tests, five frontend tests, Pint, PHPStan, TypeScript, frontend lint, and the production asset build passed locally. Chrome verified inline validation, save and check, lock and unlock, cutoff removal, status contrast in both themes, and missing-ID banner updates without a full reload.

#### CHG-0015 — Leave and travel corrections

- Dashboards use the same pending leave statuses as the review queue and display leave credits to the ledger's precision.
- HRMO Head can grant travel approval separately from filing. Approval-only users can open the travel queue. The filer and the employee named in a request still cannot approve it.
- The changes require matching PHP and frontend assets. No migration or backfill is required. Staging verification and release approval are pending.

#### CHG-0016 — Privacy and release controls

- Shared page data contains only the current user's display and account fields. Detailed employee records stay on their authorized pages.
- The public assistant uses local help replies. The password slip puts plaintext in the page only on reveal or during explicit printing.
- Release builds take source from a clean checkout and use the Docker context allowlist. Start Mailpit locally with `docker compose --profile development up mailpit`. Its web UI binds to loopback.
- The lockfiles target PHP 8.4.1 or later and the CI workflow audits Composer, npm and the production pnpm tree. Browser smoke tests use a disposable database and synthetic accounts.
- Roll out matching PHP and frontend assets. Verify the updated image and host settings in staging before release. Roll back by rebuilding the last approved commit if needed.

#### CHG-0017 — Approval on travel filing

- Filing permission authorizes active HR Office and HRMO Head accounts to file and approve new travel requests on behalf of other eligible employees. The system approves each date in the filing transaction, records the filing actor in the audit trail, and updates Form 48. The employee's notification identifies the filer by name and role.
- Existing pending requests remain under the independent review workflow. HRMO Head retains the cancellation workflow. The travel change requires no data migration or backfill. Verify the updated workflow in staging before release.

### A16. External references (for validation, not a substitute for municipal sign-off)

- [Laravel deployment (current version)](https://laravel.com/docs/deployment) — production configuration, health checks, optimization and safe deployment approach.
- [Laravel authorization](https://laravel.com/docs/authorization) — policies, gates, and controller/route authorization.
- [Laravel authentication](https://laravel.com/docs/authentication) — session authentication and login protections.
- [OWASP ASVS](https://asvs.owasp.org/) — security verification requirements (stable version shown by OWASP as 5.0.0 when this guide was created).
- [Philippine Data Privacy Act of 2012, RA 10173](https://privacy.gov.ph/data-privacy-act/) — statutory privacy/security baseline.
- [Implementing Rules and Regulations of RA 10173](https://privacy.gov.ph/implementing-rules-regulations-data-privacy-act-%202012/) — implementation requirements including personal-data security.

---

## Part B — Functional HRIS overview (preserved project scope)

> The following functional overview is derived from the uploaded HRIS planning Markdown documents. It documents **planned** modules and suggested routes only. The production policies in Part A govern design, changes and deployment. Formatting/headings have been normalized; the functional intent is retained.

The Clarin Municipal HRIS is a system that helps the Municipal Government manage employee information, attendance, leave, payroll, recruitment, and employee performance in one place.

Instead of keeping information in separate spreadsheets, folders, and paper documents, the HRIS provides one organized system where authorized employees can access the information and functions needed for their work.

This overview is based on the Clarin Municipal HRIS Strategic Plan. It explains the proposed system in simple terms, including its modules, user roles, dashboard contents, and how the different offices work together.

Important: The dashboard links below are suggested page addresses for planning. They are not confirmed working links in the application yet. Each user's access must be limited according to their assigned role.

### 1. Main purpose of the system

Keep employee records in one central database.

The employee directory retains personnel records and their attendance, leave, and payroll history. Update the employment status when an employee leaves. HRMO Head can deactivate the linked account to block sign-in.

Make employee information easier to find and update.

Reduce manual encoding of attendance and payroll.

Allow employees to submit leave and other requests online.

Make approval processes easier to track.

Help HRMO monitor employees and personnel records.

Help payroll staff prepare accurate payroll information.

Generate reports for authorized municipal offices.

Keep a record of who changed or approved information.

Protect private employee information.

### 2. Main system modules

Each module handles one important part of employee management.

#### A. Employee Management / 201 Files

Purpose: Stores the complete employment record of every employee.

Register new employees.

Store personal information and contact details.

Store employment information and appointment details.

Record department, position, and plantilla item number.

Store educational background and qualifications.

Record work experience and employment history.

Store dependents and other relevant employee information.

Upload and manage employee documents.

Track Personal Data Sheet (PDS) and Statement of Assets, Liabilities and Net Worth (SALN) records.

Record training, seminars, and certificates.

Track salary history and appointment changes.

Maintain restricted disciplinary records.

View an employee's complete 201 file.

#### B. Organization and Plantilla Management

Purpose: Manages the municipality's offices, positions, and approved plantilla information.

Add and manage municipal departments.

Register offices and organizational units.

Add position titles and job descriptions.

Record plantilla item numbers.

Record salary grades and approved salary schedules.

Identify occupied and vacant positions.

Assign employees to their respective offices and positions.

Track changes in organizational structure.

View the municipality's staffing structure.

#### C. Attendance and Daily Time Record (DTR)

Purpose: Records and monitors employee attendance.

Import attendance records from supported biometric devices or other approved sources.

Record time-in and time-out.

Generate Daily Time Records.

Monitor late arrivals and undertime.

Identify absences and missing time logs.

Review attendance exceptions.

Allow employees to request attendance corrections.

Employee My attendance supports monthly list and calendar views with a link to the selected month's Form 48 and date-prefilled correction requests. See [CHG-0002](#chg-0002--employee-monthly-attendance).

Allow authorized officers to review and approve corrections.

Generate monthly attendance summaries.

Provide attendance data for payroll preparation.

#### D. Leave Management

Purpose: Handles employee leave applications and leave balances.

View available leave credits.

Submit leave applications.

Select the type of leave.

Enter the requested leave dates.

Upload supporting documents when required.

Track the status of leave requests.

Allow department heads to review requests.

Allow HRMO to validate leave information.

Record approved and rejected requests.

Update leave balances after approval.

Generate leave reports and leave history.

#### E. Payroll Management

Purpose: Helps authorized payroll staff calculate and prepare employee salaries.

Set up payroll periods.

Maintain approved salary information.

Get attendance and leave information from the system.

Calculate salary based on approved payroll rules.

Compute applicable deductions and contributions.

Prepare payroll summaries.

Identify missing or incorrect payroll information.

Review payroll calculations before approval.

Prepare payslips.

Generate payroll reports.

Prepare statutory contribution and remittance outputs.

Keep payroll processing and approval history.

Payroll must follow the approved salary schedule, applicable government rules, and authorized municipal procedures. The system should not automatically release payroll without the required review and approval.

#### F. Recruitment and Applicant Management

Purpose: Helps HRMO manage applications for vacant positions.

Create and publish job vacancies.

Record applicant information.

Upload applicant documents.

Track application status.

Review applicant qualifications.

Record examination and interview results.

Compare applicants based on approved criteria.

Record evaluation results.

Track selected applicants.

Prepare recruitment reports.

#### G. Performance Management

Purpose: Helps the municipality monitor employee performance and development.

Create performance evaluation periods.

Record employee performance commitments.

Allow authorized supervisors to review performance.

Record performance ratings.

Monitor evaluation status.

Keep previous performance records.

Identify employee training needs.

Record training and development activities.

Generate performance reports.

#### H. Reports and Analytics

Purpose: Turns system information into useful reports for management.

Employee headcount reports.

Employee lists by department.

Employment status reports.

Plantilla and vacancy reports.

Attendance and DTR reports.

Late and absence reports.

Leave utilization reports.

Leave balance reports.

Payroll summaries.

Salary and deduction reports.

Recruitment reports.

Performance reports.

Audit and system activity reports.

Access to reports must depend on the user's role. Sensitive information, especially salary and personal records, must not be visible to everyone.

#### I. User and System Administration

Purpose: Controls who can access the system and what they can do.

Create user accounts.

Assign user roles.

Assign department access.

Activate or deactivate accounts.

Reset accounts using an approved identity-verification process.

Configure system settings.

Manage access permissions.

Review login and security activity.

View audit logs.

Monitor backups and system health.

#### J. Security and Privacy

Purpose: Protects employee information and system activities.

Require two-factor authentication (2FA) for every account.

Apply stronger protection to privileged accounts.

Restrict access based on user roles.

Keep records of important changes.

Record who performed an action and when.

Protect sensitive employee documents.

Monitor suspicious login activity.

Support privacy requests and incident handling.

Follow applicable Data Privacy Act requirements.

### 3. User roles and their functions

The system should show different dashboards and menus depending on the user's job. For example, an employee should not see payroll administration tools, and a system administrator should not automatically have permission to approve payroll.

#### 1. Employee

Main responsibility: View personal information and submit requests.

View personal profile.

View permitted employment information.

View attendance and DTR.

View available leave credits.

Submit leave applications.

Submit attendance correction requests.

View request status.

View personal payslips.

View personal performance records, when available.

Receive system announcements and notifications.

Update permitted personal information, subject to HRMO verification.

Suggested dashboard:

My Profile

My Attendance

My Leave Credits

My Leave Requests

My Payslips

My Performance

Notifications

#### 2. Department Head / Office Head

Main responsibility: Monitor employees in their own department and review requests.

View employees assigned to their department.

Monitor department attendance.

Review employee leave requests.

Review attendance correction requests.

Review department attendance summaries.

Monitor employee performance evaluations.

Submit or review required department information.

View approval history.

Receive notifications for pending approvals.

Suggested dashboard:

Department Overview

Department Employees

Attendance Monitoring

Leave Approvals

Attendance Correction Approvals

Performance Reviews

Approval History

#### 3. HR Officer

Main responsibility: Manage employee records and daily HR transactions.

Register and update employee records.

Maintain employee 201 files.

Upload and organize employee documents.

Manage employment and appointment information.

Maintain employee work history.

Manage department and position assignments.

Review employee information submitted for correction.

Process leave records.

Review attendance records and exceptions.

Maintain training and performance information.

Prepare HR reports.

Monitor incomplete employee records.

Suggested dashboard:

HR Overview

Employee Records

201 File Management

Employee Documents

Organization and Positions

Attendance Management

Leave Management

Performance Records

HR Reports

#### 4. HRMO Head

Main responsibility: Supervise HR operations and approve authorized HR transactions.

Monitor the overall employee population.

Review employee record changes.

Oversee 201 file completeness.

Supervise attendance and leave administration.

Review and approve assigned HR requests.

Monitor recruitment activities.

Monitor performance evaluation activities.

Review HR reports.

Monitor pending transactions.

Check HR staff activities and approval history.

Ensure that HR processes follow approved municipal policies.

Suggested dashboard:

HRMO Dashboard

Employee Statistics

Employee Records

Pending HR Approvals

Attendance Summary

Leave Summary

Recruitment Monitoring

Performance Monitoring

HR Reports

Audit History

#### 5. Payroll Officer

Main responsibility: Prepare and check payroll computations.

Manage payroll periods.

Review employee salary information.

Retrieve approved attendance information.

Retrieve approved leave information.

Prepare payroll calculations.

Compute approved deductions and contributions.

Identify payroll errors and missing information.

Generate draft payroll summaries.

Prepare payslips.

Prepare payroll reports and required outputs.

Submit payroll for review and approval.

Maintain payroll processing history.

Suggested dashboard:

Payroll Overview

Payroll Periods

Payroll Preparation

Attendance and Leave Inputs

Payroll Computation

Payroll Exceptions

Payroll Review

Payslips

Payroll Reports

Processing History

#### 6. Municipal Accountant

Main responsibility: Review payroll information and accounting-related outputs.

View approved payroll summaries.

Review payroll totals and deductions.

Check accounting-related payroll information.

Review payroll reports and supporting records.

Assist in payroll reconciliation.

Prepare or review accounting outputs according to assigned duties.

Access authorized payroll history.

Report inconsistencies for correction.

Suggested dashboard:

Accounting Dashboard

Approved Payroll Summaries

Payroll Review

Deductions and Contributions

Payroll Reconciliation

Accounting Reports

Payroll History

#### 7. Municipal Treasurer

Main responsibility: Handle authorized payroll disbursement-related activities.

View approved payroll summaries.

Review authorized disbursement information.

Access payroll outputs needed for payment processing.

Monitor payroll disbursement status.

Review authorized payroll reports.

Maintain records related to disbursement.

Coordinate with the Accountant and Payroll Officer.

Suggested dashboard:

Treasury Dashboard

Approved Payroll

Disbursement Summary

Payroll Payment Status

Payroll Reports

Disbursement History

#### 8. Municipal Mayor / Authorized Management

Main responsibility: Monitor the overall municipal workforce through summary information.

View total employee count.

View employee distribution by department.

Monitor occupied and vacant plantilla positions.

View staffing summaries.

Monitor general attendance trends.

View leave and overtime summaries, where authorized.

Review high-level HR reports.

Monitor overall HR performance and activities.

Access approved management reports.

Suggested dashboard:

Executive Dashboard

Total Employees

Employees by Department

Plantilla Overview

Vacant Positions

Attendance Summary

Leave Summary

HR Reports

Management access should generally show summary information. Access to individual employee records or detailed payroll information requires separate authorization.

#### 9. System Administrator / MIS

Main responsibility: Maintain the technical operation and security of the system.

Create accounts based on approved requests.

Assign approved system roles and permissions.

Activate and deactivate accounts.

Manage system configurations.

Maintain technical settings.

Monitor system availability.

Monitor backup status.

Review technical errors.

Manage deployment and updates.

Maintain system logs.

Support users with technical problems.

Suggested dashboard:

System Overview

User Accounts

Roles and Permissions

System Settings

Login Activity

Technical Logs

Backup Monitoring

System Health

Important: The System Administrator should not automatically have permission to view private HR records or approve HR and payroll transactions.

#### 10. Data Protection Officer (DPO)

Main responsibility: Help protect employee information and monitor privacy-related activities.

Review privacy-related system activities.

Monitor access logs within the authorized scope.

Manage or monitor privacy requests.

Maintain privacy incident records.

Review reported data privacy concerns.

Support privacy compliance activities.

Coordinate with HRMO and MIS when necessary.

Suggested dashboard:

Privacy Overview

Privacy Requests

Access Logs

Privacy Incidents

Data Protection Reports

#### 11. Auditor / Authorized Audit User

Main responsibility: Review records and transaction history for audit purposes.

View authorized employee and transaction records.

Review payroll evidence within the approved scope.

Check approval history.

Review changes made to records.

View audit logs.

Generate authorized audit reports.

Verify who performed a particular transaction.

Use read-only access unless additional permission is formally approved.

Suggested dashboard:

Audit Overview

Audit Logs

Payroll Audit Records

HR Transaction History

Approval History

Audit Reports

### 4. Suggested dashboard and sidebar structure

The sidebar is the main navigation menu. It should only display modules that the logged-in user is allowed to access.

Here is a suggested structure for the system:

CLARIN MUNICIPAL HRIS

MAIN SIDEBAR MENU

Dashboard — /dashboard

Employee Management

Employee List — /employees

Add Employee — /employees/create

201 Files — /employees/201-files

Employee Documents — /employees/documents

Organization

Departments — /organization/departments

Positions — /organization/positions

Plantilla — /organization/plantilla

Attendance

Attendance Overview — /attendance

Import Attendance — /attendance/imports

Daily Time Records — /attendance/dtr

Attendance Corrections — /attendance/corrections

Overtime and CTO — /attendance/overtime

Travel Orders — /attendance/travel

Leave Management

Leave Overview — /leave

Leave Applications — /leave/requests

Leave Credits — /leave/credits

Leave Reports — /leave/reports

Payroll

Payroll Overview — /payroll

Payroll Periods — /payroll/periods

Prepare Payroll — /payroll/prepare

Payroll Review — /payroll/review

Payslips — /payroll/payslips

Payroll Reports — /payroll/reports

Contributions and Deductions — /payroll/deductions

Recruitment

Vacancies — /recruitment/vacancies

Applicants — /recruitment/applicants

Applicant Evaluation — /recruitment/evaluations

Selection Process — /recruitment/selections

Performance

Evaluation Periods — /performance/cycles

Employee Performance — /performance/reviews

Training Records — /performance/training

Reports

Employee Reports — /reports/employees

Attendance Reports — /reports/attendance

Leave Reports — /reports/leave

Payroll Reports — /reports/payroll

Audit Reports — /reports/audit

Administration

User Accounts — /admin/users

Roles and Permissions — /admin/roles

Audit Logs — /admin/audit-logs

System Settings — /admin/settings

Backup Monitoring — /admin/backups

These are proposed route names for planning. Actual routes may change during development.

### 5. What should appear on each dashboard?

A dashboard should show the most important information for the user's work. It should not display every system feature at once.

| User              | Important dashboard information                                           |
| ----------------- | ------------------------------------------------------------------------- |
| Employee          | Personal profile, attendance, leave credits, payslips, requests           |
| Department Head   | Department employees, attendance, pending approvals, performance          |
| HR Officer        | Employee records, incomplete 201 files, attendance issues, leave requests |
| HRMO Head         | Total employees, department statistics, pending HR transactions, reports  |
| Payroll Officer   | Payroll period, payroll preparation, errors, deductions, payslips         |
| Accountant        | Approved payroll, payroll totals, deductions, reconciliation              |
| Treasurer         | Approved payroll, disbursement information, payment status                |
| Mayor             | Employee totals, department staffing, vacancies, HR summaries             |
| MIS Administrator | User accounts, permissions, system health, backups, technical logs        |
| DPO               | Privacy requests, access logs, privacy incidents                          |
| Auditor           | Audit records, transaction history, payroll evidence                      |

#### Example: HRMO dashboard

HRMO Dashboard

Sample layout

Total Employees

—

Active Employees

—

Pending Leave Requests

—

Incomplete 201 Files

—

Quick Actions

Register New Employee

Review Employee Records

Review Leave Requests

Check Attendance Issues

Generate HR Reports

Recent Activities

New employee registered

Employee information updated

Leave application submitted

Attendance correction requested

Illustrative dashboard only. Actual statistics will come from the database.

### 6. How the modules work together

This is one of the most important parts of the HRIS. The modules should not work independently. They must share the correct information with each other.

EMPLOYEE MANAGEMENT / 201 FILE

Employee profile, position, salary information, documents

ATTENDANCE

DTR, time-in, time-out, overtime

LEAVE

Applications, credits, approvals

PAYROLL MANAGEMENT

Uses approved employee, attendance, leave, and salary information

ACCOUNTING AND TREASURY OUTPUTS

Payroll summaries, supporting documents, disbursement information

REPORTS AND MANAGEMENT DASHBOARDS

HR statistics, payroll summaries, attendance and management reports

RECRUITMENT AND PERFORMANCE

Connects recruitment, employment history, evaluations and training to employee records

Simplified view of the proposed information flow.

Simple example: How payroll works

HRMO registers an employee and records the approved employment information.

The Attendance Module records the employee's time-in and time-out.

The Leave Module records approved leave applications.

The Payroll Module collects the necessary attendance, leave, and salary information.

The Payroll Officer prepares the payroll.

The authorized reviewer checks the calculations.

The Accountant and Treasurer access the approved outputs for their assigned responsibilities.

The system generates payslips and payroll reports.

The system keeps a history of the transactions and approvals.

### 7. Common workflows in the system

These are examples of how users will complete their tasks.

#### A. Registering a new employee

HR Officer opens Employee Management.

Clicks Add Employee.

Enters employee information.

Uploads required documents.

Saves the employee record.

HRMO reviews and verifies the information.

The employee record becomes active after the required approval.

#### B. Filing a leave application

Employee opens the Leave Module.

Selects the leave type.

Enters the requested dates.

Submits the application.

Department Head reviews the request.

HRMO checks the leave information and credits.

The authorized approver makes the final decision.

The system updates the leave record and status.

#### C. Correcting attendance

Employee reports an incorrect or missing time log.

Employee submits a correction request with a reason.

Department Head or authorized supervisor reviews it.

HRMO validates the correction.

The approved correction updates the attendance record.

The system saves the approval history.

#### D. Preparing payroll

Payroll Officer opens the payroll period.

The system collects approved attendance and leave records.

The system calculates salary and applicable deductions.

Payroll Officer checks errors and missing information.

Authorized reviewers examine the payroll.

Accountant and Treasurer receive the required approved outputs.

Payroll reports and payslips are generated.

The payroll period is finalized and protected from unauthorized changes.

#### E. Recruitment

HRMO creates a vacancy.

Applicants submit their information and documents.

HRMO checks applicant qualifications.

Authorized evaluators record interview and assessment results.

HRMPSB processes the selection workflow.

The selected applicant proceeds through the appropriate appointment process.

### 8. Important system features

Aside from the main modules, the HRIS should include these supporting functions:

Search: Find employees, documents, applications, and records quickly.

Notifications: Inform users about pending approvals and important updates.

Approval tracking: Show who needs to review or approve a request.

File upload: Store employee documents and supporting files securely.

Export and printing: Generate PDF, Excel, and CSV reports where appropriate.

Audit trail: Record who created, updated, approved, or changed a record.

Role permissions: Restrict pages and actions based on assigned responsibilities.

Two-factor authentication: Require a second verification step when signing in.

Mobile-friendly pages: Allow employees to use the system on their phones.

Backup and recovery: Protect system records against data loss.

System configuration: Allow authorized staff to update rules and settings without changing application code.

### 9. Recommended development order

The system should be built in stages rather than developing all modules at the same time.

| Phase | Modules                               | Main goal                                                |
| ----- | ------------------------------------- | -------------------------------------------------------- |
| 0     | Planning and requirements             | Confirm rules, offices, forms, responsibilities and data |
| 1     | Login, roles, organization, 201 files | Establish the system foundation                          |
| 2     | Attendance and leave                  | Make attendance and leave processing digital             |
| 3     | Payroll                               | Prepare and validate payroll processing                  |
| 4     | Recruitment and performance           | Complete the wider HR functions                          |
| 5     | Testing and deployment                | Train users, test security and launch the system         |

The strategic plan estimates a pilot after the foundation phase and a complete rollout over approximately 12–14 months. The actual timeline depends on approval, available resources, data preparation, and testing.

### 10. Important rules before development

Confirm the actual municipal departments, employee categories, and authorized positions.

Obtain the current employee list and existing 201 file requirements.

Confirm the official salary schedule and approving ordinance.

Confirm current leave rules and approval responsibilities.

Confirm the biometric device and attendance data format.

Verify current contribution rates and statutory requirements with the responsible offices.

Confirm the current CSC forms and document retention rules.

Decide who can view, edit, approve, and export sensitive information.

Require two-factor authentication for every user.

Do not allow one person to prepare and independently release payroll.

Do not allow MIS administrators to approve HR transactions.

Test payroll against the existing manual process before using it for actual payroll.

### 11. The complete system in one simple view

| Office / User     | What they mainly do in the HRIS                                        |
| ----------------- | ---------------------------------------------------------------------- |
| Employee          | View personal records, attendance, leave, payslips and submit requests |
| Department Head   | Monitor department employees and approve assigned requests             |
| HR Officer        | Manage employee records, attendance and leave                          |
| HRMO Head         | Supervise HR operations and approve authorized HR transactions         |
| Payroll Officer   | Prepare and check payroll                                              |
| Accountant        | Review payroll and accounting outputs                                  |
| Treasurer         | Handle authorized payroll disbursement information                     |
| Mayor             | Monitor overall workforce and management reports                       |
| MIS Administrator | Maintain accounts, security, backups and technical operations          |
| DPO               | Monitor privacy-related matters                                        |
| Auditor           | Review authorized records and audit trails                             |

The main idea: The HRIS serves as the central employee-management system of the municipality. HRMO manages personnel information, employees access their own permitted records, department heads supervise their staff, payroll processes approved information, management views summaries, and authorized offices review transactions.

This creates one organized process instead of separate, disconnected manual records.
