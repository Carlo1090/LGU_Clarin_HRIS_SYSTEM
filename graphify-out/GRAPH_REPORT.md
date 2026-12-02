# Graph Report - LGU_Clarin_HRIS_SYSTEM  (2026-12-02)

## Corpus Check
- 408 files · ~146,094 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 37 file(s) not represented in the graph (top: (none) 30, .conf 2, .example 1)

## Summary
- 2938 nodes · 7035 edges · 173 communities (105 shown, 68 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 91 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `97a8fa95`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- index.tsx
- lucide-react
- Employee
- dependencies
- @radix-ui/react-toggle-group
- Illuminate\Database\Eloquent\Model
- Inertia\Testing\AssertableInertia
- index.ts
- layout.tsx
- sidebar.tsx
- react
- Illuminate\Database\Eloquent\Factories\Factory
- HrisResourceController.php
- use-appearance.tsx
- DashboardInsights.php
- Illuminate\Database\Eloquent\Builder
- Role
- TestCase
- EmployeeProfileReviewController.php
- cn
- BiometricAttendanceTest.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Illuminate\Database\Schema\Blueprint
- HrisResourceController
- app-sidebar-header.tsx
- EmployeeAccountCreator
- LeaveApplication
- DashboardInsights.php
- devDependencies
- welcome.tsx
- Button
- HrisResourceController
- DashboardAnalyticsTest.php
- HrisResourceTest
- components.json
- with
- DailyPunchController.php
- LeaveApplication
- Illuminate\Database\Migrations\Migration
- two-factor-setup-modal.tsx
- package.json
- Part A — Mandatory production engineering rules
- compilerOptions
- AttendanceLogImportController.php
- optionalDependencies
- HandleInertiaRequests.php
- import-employees.tsx
- ScheduleController.php
- PunchClassifier
- Part B — Functional HRIS overview (preserved project scope)
- ProfileUpdateTest
- scripts
- Architecture Decision Log
- @inertiajs/react
- 2026_11_24_000004_create_attendance_schedule_and_daily_tables.php
- Illuminate\Http\Request
- dashboard-announcements.tsx
- BootstrapHrmoHead.php
- Illuminate\Support\Facades\Schema
- composer.json
- updates
- 3. User roles and their functions
- AccountInvitationController.php
- @inertiajs/react
- web.php
- app
- require-dev
- Illuminate\Http\RedirectResponse
- 2. Main system modules
- ProfileCard.jsx
- 2026_11_23_000001_expand_attendance_punches_for_zkteco.php
- auth.ts
- 2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php
- User
- BiometricLinkController.php
- AttendanceCorrectionController.php
- App\Models\Applicant
- settings.php
- volumes
- db
- rustfs
- Illuminate\Foundation\Http\FormRequest
- dashboard.tsx
- AttendanceRecomputer.php
- require
- 2026_11_18_000005_add_biometric_attendance_imports.php
- vite.config.ts
- FortifyServiceProvider
- config
- AttendanceRecord
- bootstrap/app.php
- scripts
- AttendanceScheduleSchemaTest.php
- AttendanceRecomputer
- EmployeeProfileReviewTest.php
- healthcheck
- nginx
- 0001_01_01_000000_create_users_table.php
- Payslip
- 7. Common workflows in the system
- collapsible.tsx
- 2025_01_01_000005_create_hris_system_tables.php
- MonthlyAttendanceReportTest.php
- services
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- 2026_11_20_000001_add_avatar_to_users.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- EmployeeActivationController.php
- 2026_11_18_000002_allow_missing_attendance_records_in_corrections.php
- 2026_11_18_000003_allow_optional_email_and_password_setup.php
- 2026_11_23_000001_add_commutation_to_leave_applications.php
- UseTwoFactorAuthReturn
- Payslip
- 2026_11_24_000001_add_profile_details_to_users.php
- A14. Change Register — MUST be maintained in THIS file
- AGENTS.md
- App\Models\Vacancy
- pnpm-workspace.yaml
- Props
- environment
- AttendanceImport
- EmployeeSpreadsheetImportTest
- 2026_11_18_000001_add_workflow_to_attendance_corrections.php
- 2026_11_26_000001_add_slot_requests_to_attendance_corrections.php
- Illuminate\Support\Facades\DB
- 2026_11_24_000011_allow_pending_employee_passwords.php
- Role
- ImportAttendanceLogJob.php
- HrisSessionSecurityTest.php
- AttendanceLogImportController.php
- 2025_01_01_000006_alter_users_for_hris_relationships.php
- Department
- auth.ts
- 2026_11_24_000001_add_attendance_punch_machine_user_index.php
- 2026_11_24_000002_add_attendance_import_error_status.php
- 2026_11_24_000003_add_reviewed_slots_to_attendance_records.php
- 2026_11_24_000006_add_attendance_import_recompute_summary.php
- 2026_11_24_000007_allow_daily_attendance_without_schedule_source.php
- 2026_12_01_000002_create_employee_privacy_notice_tables.php
- useIsMobile
- EmployeeIdentifierRevealController
- attendance-log-import.md
- employee-identifier-encryption.md
- 2025_01_01_000001_create_hris_organization_tables.php
- 2026_11_18_000006_add_work_calendar.php
- placeholder-pattern.tsx
- Button
- 2026_11_18_000001_add_required_mfa_to_users.php
- @radix-ui/react-checkbox
- cmdk
- @radix-ui/react-dialog
- @radix-ui/react-dropdown-menu

## God Nodes (most connected - your core abstractions)
1. `cn()` - 152 edges
2. `User` - 123 edges
3. `Button()` - 109 edges
4. `Employee` - 94 edges
5. `react` - 89 edges
6. `@inertiajs/react` - 68 edges
7. `Input()` - 59 edges
8. `TestCase` - 56 edges
9. `lucide-react` - 51 edges
10. `Dashboard()` - 42 edges

## Surprising Connections (you probably didn't know these)
- `A3. Architecture and Laravel code quality` --references--> `Employee`  [INFERRED]
  HRIS_PROJECT_SCAN.md → app/Models/Employee.php
- `D-011: Supported application roles` --references--> `Employee`  [INFERRED]
  docs/DECISIONS.md → app/Models/Employee.php
- `CHG-0002 - Fixed offices and account setup` --references--> `DatabaseSeeder`  [INFERRED]
  HRIS_PROJECT_SCAN.md → database/seeders/DatabaseSeeder.php
- `{closure#1}()` --calls--> `PunchClassifier`  [INFERRED]
  app/Providers/AppServiceProvider.php → app/Attendance/Services/PunchClassifier.php
- `{closure#5}()` --calls--> `PunchClassifier`  [EXTRACTED]
  tests/Unit/PunchClassifierTest.php → app/Attendance/Services/PunchClassifier.php

## Import Cycles
- None detected.

## Communities (173 total, 68 thin omitted)

### Community 0 - "index.tsx"
Cohesion: 0.10
Nodes (28): AttendanceDirectory(), AttendanceDirectoryProps, EmployeeAttendance, statuses, statusFor(), RecordPageLink, RecordPagination(), DirectorySearch() (+20 more)

### Community 1 - "lucide-react"
Cohesion: 0.16
Nodes (9): useFeedback(), Heading(), EmptyState(), ManagePasskeys(), Props, PasskeyItem(), Props, Appearance() (+1 more)

### Community 2 - "Employee"
Cohesion: 0.08
Nodes (4): {closure#3}(), {closure#1}(), {closure#1}(), Employee

### Community 3 - "dependencies"
Cohesion: 0.07
Nodes (30): dependencies, aos@^2.3.4, clsx@^2.1.1, concurrently@^10.0.3, gsap@^3.15.1, @inertiajs/react@^3.0.0, input-otp@^1.4.2, @laravel/passkeys@^0.2.0 (+22 more)

### Community 5 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.12
Nodes (35): DirectoryLayout, directoryLayouts, DirectoryOverview(), Field, HrisRow, HrisValue, ResourceDirectory(), Sheet() (+27 more)

### Community 6 - "Inertia\Testing\AssertableInertia"
Cohesion: 0.09
Nodes (23): {closure#1}(), {closure#1}(), {closure#2}(), {closure#11}(), {closure#12}(), {closure#14}(), {closure#16}(), {closure#19}() (+15 more)

### Community 7 - "index.ts"
Cohesion: 0.22
Nodes (11): AppContent(), Props, AppShell(), Props, SidebarInset(), SidebarProvider(), AppHeaderLayout(), AppSidebarLayout() (+3 more)

### Community 8 - "layout.tsx"
Cohesion: 0.16
Nodes (11): IsCurrentOrParentUrlFn, IsCurrentUrlFn, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl(), UseCurrentUrlReturn, WhenCurrentUrlFn (+3 more)

### Community 9 - "sidebar.tsx"
Cohesion: 0.10
Nodes (36): AppSidebar(), mainNavItems, NavFooter(), NavMain(), NavUser(), SidebarContent(), SidebarContext, SidebarFooter() (+28 more)

### Community 10 - "react"
Cohesion: 0.13
Nodes (39): react, DailyTimeRecordDialog(), PreviewContent(), DeleteUser(), EmployeeAccountStatusAction(), EmployeeCodeReissue(), EmployeeIdentifierReveal(), Confirm (+31 more)

### Community 11 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.07
Nodes (12): EvaluationPeriod, LeaveType, PayrollPeriod, DepartmentFactory, EmployeeFactory, EvaluationPeriodFactory, LeaveApplicationFactory, LeaveTypeFactory (+4 more)

### Community 12 - "HrisResourceController.php"
Cohesion: 0.05
Nodes (5): {closure#16}(), {closure#12}(), {closure#17}(), {closure#28}(), {closure#40}()

### Community 13 - "use-appearance.tsx"
Cohesion: 0.10
Nodes (29): sonner@^2.0.0, sonner, withApp(), AppearanceToggleTab(), Toaster(), TooltipProvider(), Appearance, applyTheme() (+21 more)

### Community 14 - "DashboardInsights.php"
Cohesion: 0.12
Nodes (9): {closure#1}(), {closure#2}(), {closure#4}(), {closure#14}(), {closure#9}(), {closure#2}(), {closure#3}(), {closure#6}() (+1 more)

### Community 15 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.08
Nodes (19): {closure#1}(), {closure#2}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#13}(), {closure#31}(), {closure#8}() (+11 more)

### Community 17 - "TestCase"
Cohesion: 0.04
Nodes (14): AnnouncementTest, AuthenticationTest, EmailVerificationTest, PasswordConfirmationTest, PasswordResetTest, RegistrationTest, TwoFactorChallengeTest, VerificationNotificationTest (+6 more)

### Community 18 - "EmployeeProfileReviewController.php"
Cohesion: 0.09
Nodes (8): {closure#15}(), {closure#5}(), {closure#6}(), {closure#7}(), EmployeeProfileReviewController, EmployeeProfileRevision, HrisPasswordConfirmation, {closure#5}()

### Community 19 - "cn"
Cohesion: 0.10
Nodes (34): class-variance-authority@^0.7.1, class-variance-authority, Breadcrumbs(), DirectoryResults(), Breadcrumb(), BreadcrumbEllipsis(), BreadcrumbItem(), BreadcrumbLink() (+26 more)

### Community 20 - "BiometricAttendanceTest.php"
Cohesion: 0.08
Nodes (11): {closure#11}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#20}(), {closure#21}(), {closure#3}() (+3 more)

### Community 21 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (29): DepartmentAssignment, {closure#27}(), {closure#29}(), {closure#10}(), ApplicantDocument, ApplicantEvaluation, AttendanceClockInRule, DisciplinaryRecord (+21 more)

### Community 22 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (30): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#2}() (+22 more)

### Community 23 - "HrisResourceController"
Cohesion: 0.26
Nodes (3): EmployeeImportController, EmployeeSpreadsheetImport, EmployeeImportTemplate

### Community 24 - "app-sidebar-header.tsx"
Cohesion: 0.10
Nodes (40): AppHeader(), Props, AppSidebarHeader(), Destination, AppearanceToggle(), options, PersonAvatar(), Avatar() (+32 more)

### Community 25 - "EmployeeAccountCreator"
Cohesion: 0.11
Nodes (8): BiometricLinkVerifier, {closure#1}(), EmployeeAccountCreator, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), EmployeeAccountDeactivation

### Community 26 - "LeaveApplication"
Cohesion: 0.24
Nodes (4): DatabaseSeeder, DemoPortalAccountSeeder, PlantillaDepartmentSeeder, CHG-0002 - Fixed offices and account setup

### Community 27 - "DashboardInsights.php"
Cohesion: 0.15
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), MonthlyAttendanceReportController, DashboardInsights

### Community 28 - "devDependencies"
Cohesion: 0.15
Nodes (13): devDependencies, @babel/core@^8.1.2, babel-plugin-react-compiler@^1.0.0, @rolldown/plugin-babel@^0.2.3, @types/aos@^3.0.8, @types/node@^22.13.5, vite-plus@1.5.1, @babel/core (+5 more)

### Community 29 - "welcome.tsx"
Cohesion: 0.06
Nodes (51): AlertError(), AppLogo(), AppLogoIcon(), buildAtlas(), clamp(), CLICK_EFFECTS, compile(), createTarget() (+43 more)

### Community 30 - "Button"
Cohesion: 0.09
Nodes (22): @laravel/passkeys, InputError(), PasskeyRegistration(), Props, PasskeyVerify(), Props, PasswordInput(), Input() (+14 more)

### Community 31 - "HrisResourceController"
Cohesion: 0.17
Nodes (6): {closure#34}(), {closure#35}(), {closure#36}(), {closure#6}(), {closure#7}(), HrisResourceController

### Community 32 - "DashboardAnalyticsTest.php"
Cohesion: 0.13
Nodes (7): {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#5}(), {closure#7}(), {closure#9}()

### Community 34 - "components.json"
Cohesion: 0.10
Nodes (20): aliases, components, hooks, lib, ui, utils, iconLibrary, registries (+12 more)

### Community 35 - "with"
Cohesion: 0.09
Nodes (25): runs-on, steps, runs-on, steps, timeout-minutes, jobs, ci, container-smoke (+17 more)

### Community 36 - "DailyPunchController.php"
Cohesion: 0.08
Nodes (9): {closure#10}(), {closure#15}(), {closure#17}(), {closure#18}(), {closure#19}(), {closure#4}(), {closure#5}(), {closure#6}() (+1 more)

### Community 37 - "LeaveApplication"
Cohesion: 0.12
Nodes (8): {closure#1}(), LeaveApplication, Payroll, PrivacyIncident, PrivacyRequest, {closure#1}(), DemoDashboardSeeder, {closure#2}()

### Community 38 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (7): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 39 - "two-factor-setup-modal.tsx"
Cohesion: 0.09
Nodes (20): input-otp, lucide-react, ManageTwoFactor(), Props, GridScanIcon(), TwoFactorSetupStep(), TwoFactorVerificationStep(), IconProps (+12 more)

### Community 41 - "package.json"
Cohesion: 0.09
Nodes (21): @radix-ui/react-label@^2.1.2, @radix-ui/react-navigation-menu@^1.2.5, @radix-ui/react-select@^2.1.6, @radix-ui/react-separator@^1.1.2, react-dom@^19.2.0, tailwind-merge@^3.0.1, tailwindcss@^4.0.0, @types/react@^19.2.0 (+13 more)

### Community 42 - "Part A — Mandatory production engineering rules"
Cohesion: 0.12
Nodes (16): A10. Minimum test and verification matrix, A11. Deployment checklist (copy and complete per release), A12. CI and reviewer guardrail for documentation changes, A13. Open decisions / production blockers — do not guess, A15. Mandatory major-change record template, A16. External references (for validation, not a substitute for municipal sign-off), A1. Document authority, roles, and status, A2. Major-change definition and mandatory Markdown update (+8 more)

### Community 43 - "compilerOptions"
Cohesion: 0.12
Nodes (15): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, module, moduleResolution (+7 more)

### Community 45 - "optionalDependencies"
Cohesion: 0.13
Nodes (15): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+7 more)

### Community 46 - "HandleInertiaRequests.php"
Cohesion: 0.13
Nodes (6): PortalController, {closure#2}(), {closure#3}(), {closure#4}(), {closure#7}(), HandleInertiaRequests

### Community 47 - "import-employees.tsx"
Cohesion: 0.09
Nodes (23): EmployeeProfileDraft(), fields, PrivacyNotice, ReviewFields, WorkspaceHeader(), downloadEmployeeImportErrors(), EmployeeOnboardingResult(), RejectedRow (+15 more)

### Community 48 - "ScheduleController.php"
Cohesion: 0.13
Nodes (5): EmployeeDayController, {closure#1}(), {closure#2}(), ScheduleController, AttendanceScheduleDraft

### Community 49 - "PunchClassifier"
Cohesion: 0.20
Nodes (8): PunchClassifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), schedule()

### Community 50 - "Part B — Functional HRIS overview (preserved project scope)"
Cohesion: 0.14
Nodes (13): 10. Important rules before development, 11. The complete system in one simple view, 1. Main purpose of the system, 4. Suggested dashboard and sidebar structure, 5. What should appear on each dashboard?, 6. How the modules work together, 8. Important system features, 9. Recommended development order (+5 more)

### Community 53 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 54 - "Architecture Decision Log"
Cohesion: 0.13
Nodes (14): Architecture Decision Log, D-001: Application stack (Laravel + React + Inertia), D-002: PHP 8.4 is the minimum version, D-003: MySQL 8.4 instead of PostgreSQL 16, D-004: RustFS replaces MinIO for local file storage, D-005: The app container does not use `env_file`, D-006: Tests run on in-memory SQLite with forced settings, D-007: Compose uses the production image (+6 more)

### Community 55 - "@inertiajs/react"
Cohesion: 0.12
Nodes (14): @inertiajs/react, Props, TextLink(), VerifyEmail(), autocomplete, Details, Field, labels (+6 more)

### Community 56 - "2026_11_24_000004_create_attendance_schedule_and_daily_tables.php"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 57 - "Illuminate\Http\Request"
Cohesion: 0.11
Nodes (12): AccountInvitationController, AttendanceLogImportController, {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}() (+4 more)

### Community 58 - "dashboard-announcements.tsx"
Cohesion: 0.32
Nodes (7): AnnouncementEntry(), DashboardAnnouncement, DashboardAnnouncements(), manilaClock, ManilaClock(), manilaDateTime, manilaDateTimeOptions

### Community 59 - "BootstrapHrmoHead.php"
Cohesion: 0.21
Nodes (3): {closure#1}(), {closure#1}(), HrisAccountSetup

### Community 60 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.08
Nodes (7): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 61 - "composer.json"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 62 - "updates"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 63 - "3. User roles and their functions"
Cohesion: 0.17
Nodes (12): 10. Data Protection Officer (DPO), 11. Auditor / Authorized Audit User, 1. Employee, 2. Department Head / Office Head, 3. HR Officer, 3. User roles and their functions, 4. HRMO Head, 5. Payroll Officer (+4 more)

### Community 64 - "AccountInvitationController.php"
Cohesion: 0.11
Nodes (9): EmployeeIdentifier, AttendanceRecomputeCommand, BootstrapHrmoHead, {closure#1}(), {closure#2}(), EncryptEmployeeIdentifiers, {closure#2}(), AccountInvitationTest (+1 more)

### Community 65 - "@inertiajs/react"
Cohesion: 0.16
Nodes (18): Choice(), creditRows, FormLine(), LeaveApplicant, LeaveDraft, LeaveFormPreview(), LeaveFormPreviewDialog(), leaveReasons (+10 more)

### Community 66 - "web.php"
Cohesion: 0.10
Nodes (6): DashboardController, DailyTimeRecordController, EmployeeProfileDraftController, {closure#2}(), LeaveApplicationController, LeaveReviewController

### Community 67 - "app"
Cohesion: 0.17
Nodes (12): build, depends_on, env_file, networks, volumes, context, dockerfile, condition (+4 more)

### Community 68 - "require-dev"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, laravel/sail, mockery/mockery (+3 more)

### Community 70 - "2. Main system modules"
Cohesion: 0.18
Nodes (11): 2. Main system modules, A. Employee Management / 201 Files, B. Organization and Plantilla Management, C. Attendance and Daily Time Record (DTR), D. Leave Management, E. Payroll Management, F. Recruitment and Applicant Management, G. Performance Management (+3 more)

### Community 71 - "ProfileCard.jsx"
Cohesion: 0.22
Nodes (9): @hugeicons/core-free-icons@^4.4.0, @hugeicons/react@^1.1.10, @hugeicons/core-free-icons, @hugeicons/react, clamp(), FOILS, isDark(), ProfileCard() (+1 more)

### Community 73 - "2026_11_23_000001_expand_attendance_punches_for_zkteco.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 74 - "auth.ts"
Cohesion: 0.25
Nodes (7): Auth, TwoFactorSecretKey, TwoFactorSetupData, @inertiajs/core, InertiaConfig, react, InputHTMLAttributes

### Community 75 - "2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php"
Cohesion: 0.20
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}()

### Community 76 - "User"
Cohesion: 0.07
Nodes (8): {closure#1}(), ProfileController, ExpireIdleHrisSession, User, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 77 - "BiometricLinkController.php"
Cohesion: 0.14
Nodes (3): BiometricLinkController, {closure#7}(), UpdateBiometricLinkRequest

### Community 78 - "AttendanceCorrectionController.php"
Cohesion: 0.13
Nodes (6): AttendanceCorrectionController, {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), AttendanceCorrection

### Community 81 - "volumes"
Cohesion: 0.22
Nodes (8): driver, networks, hris, volumes, app_storage, mysql_data, redis_data, rustfs_data

### Community 82 - "db"
Cohesion: 0.22
Nodes (9): environment, image, networks, volumes, MYSQL_DATABASE, MYSQL_PASSWORD, MYSQL_ROOT_PASSWORD, MYSQL_USER (+1 more)

### Community 83 - "rustfs"
Cohesion: 0.22
Nodes (9): RUSTFS_ACCESS_KEY, RUSTFS_CONSOLE_ENABLE, RUSTFS_SECRET_KEY, environment, image, networks, ports, volumes (+1 more)

### Community 84 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (10): ResetUserPassword, PasswordValidationRules, ProfileValidationRules, SecurityController, ImportAttendanceLogRequest, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest (+2 more)

### Community 85 - "dashboard.tsx"
Cohesion: 0.06
Nodes (48): @radix-ui/react-slot@^1.2.3, recharts@3.8.0, @radix-ui/react-slot, recharts, clamp(), falloff(), SHAPES, SpotlightCard() (+40 more)

### Community 86 - "AttendanceRecomputer.php"
Cohesion: 0.09
Nodes (12): {closure#4}(), AttendanceDaily, BiometricLink, {closure#10}(), {closure#11}(), {closure#12}(), {closure#5}(), {closure#6}() (+4 more)

### Community 87 - "require"
Cohesion: 0.25
Nodes (8): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, laravel/wayfinder, php

### Community 88 - "2026_11_18_000005_add_biometric_attendance_imports.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 89 - "vite.config.ts"
Cohesion: 0.18
Nodes (10): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @tailwindcss/vite@^4.1.11, @vitejs/plugin-react@^6.1.1, @laravel/vite-plugin-wayfinder@^0.1.3, @inertiajs/vite, laravel-vite-plugin, @laravel/vite-plugin-wayfinder (+2 more)

### Community 91 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 92 - "AttendanceRecord"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), AttendanceRecord, AttendanceRecordFactory

### Community 93 - "bootstrap/app.php"
Cohesion: 0.28
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 94 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 95 - "AttendanceScheduleSchemaTest.php"
Cohesion: 0.08
Nodes (6): EmployeeDirectory, DepartmentSchedule, EmployeeScheduleOverride, ScheduleResolver, HrisEmployeeDirectory, AttendanceScheduleSchemaTest

### Community 97 - "EmployeeProfileReviewTest.php"
Cohesion: 0.22
Nodes (3): {closure#3}(), {closure#4}(), {closure#6}()

### Community 98 - "healthcheck"
Cohesion: 0.53
Nodes (6): healthcheck, interval, retries, test, timeout, healthcheck

### Community 99 - "nginx"
Cohesion: 0.33
Nodes (6): depends_on, image, networks, ports, volumes, nginx

### Community 100 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 101 - "Payslip"
Cohesion: 0.17
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 102 - "7. Common workflows in the system"
Cohesion: 0.33
Nodes (6): 7. Common workflows in the system, A. Registering a new employee, B. Filing a leave application, C. Correcting attendance, D. Preparing payroll, E. Recruitment

### Community 104 - "2025_01_01_000005_create_hris_system_tables.php"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 105 - "MonthlyAttendanceReportTest.php"
Cohesion: 0.22
Nodes (5): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#8}()

### Community 106 - "services"
Cohesion: 0.20
Nodes (10): image, networks, ports, command, image, networks, volumes, services (+2 more)

### Community 107 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 108 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 113 - "EmployeeActivationController.php"
Cohesion: 0.24
Nodes (3): {closure#1}(), EmployeeActivationController, EmployeeActivationCode

### Community 120 - "A14. Change Register — MUST be maintained in THIS file"
Cohesion: 0.50
Nodes (4): A14. Change Register — MUST be maintained in THIS file, CHG-0003 - Employee spreadsheet import and department directory, CHG-0004 - Employee import workbook columns, CHG-0005 - Employee account creation workflow

### Community 137 - "environment"
Cohesion: 0.25
Nodes (8): environment, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME, REDIS_HOST

### Community 138 - "AttendanceImport"
Cohesion: 0.17
Nodes (5): AttendanceLogParser, {closure#3}(), {closure#4}(), {closure#1}(), AttendanceImport

### Community 142 - "Illuminate\Support\Facades\DB"
Cohesion: 0.08
Nodes (9): Controller, {closure#1}(), EmployeeCredentialController, {closure#3}(), {closure#6}(), EmployeeActivationSlips, AuditLog, {closure#2}() (+1 more)

### Community 146 - "HrisSessionSecurityTest.php"
Cohesion: 0.29
Nodes (4): {closure#2}(), {closure#4}(), {closure#6}(), {closure#7}()

### Community 149 - "Department"
Cohesion: 0.05
Nodes (6): {closure#4}(), {closure#6}(), {closure#7}(), Department, Position, PositionFactory

### Community 162 - "2025_01_01_000001_create_hris_organization_tables.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 165 - "2026_11_18_000006_add_work_calendar.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 167 - "Button"
Cohesion: 0.06
Nodes (46): AttendanceWorkspaceHeader(), viewLink(), views, BiometricIdField(), columns, DailyTimeRecordData, DailyTimeRecordPreview(), TableAction() (+38 more)

## Knowledge Gaps
- **68 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Employee` connect `Employee` to `Inertia\Testing\AssertableInertia`, `Illuminate\Database\Eloquent\Factories\Factory`, `HrisResourceController.php`, `Illuminate\Support\Facades\DB`, `Illuminate\Database\Eloquent\Builder`, `Role`, `TestCase`, `EmployeeProfileReviewController.php`, `HrisSessionSecurityTest.php`, `BiometricAttendanceTest.php`, `Department`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `EmployeeAccountCreator`, `DashboardInsights.php`, `HrisResourceController`, `EmployeeIdentifierRevealController`, `DashboardAnalyticsTest.php`, `LeaveApplication`, `HrisResourceTest.php`, `Part A — Mandatory production engineering rules`, `AttendanceLogImportController.php`, `AttendanceDailyPunchTest.php`, `Architecture Decision Log`, `Illuminate\Http\RedirectResponse`, `EmployeeActivationTest.php`, `BiometricLinkController.php`, `AttendanceCorrectionController.php`, `App\Models\Applicant`, `AttendanceRecomputer.php`, `AttendanceRecord`, `AttendanceScheduleSchemaTest.php`, `AttendanceRecomputer`, `EmployeeProfileReviewTest.php`, `MonthlyAttendanceReportTest.php`?**
  _High betweenness centrality (0.096) - this node is a cross-community bridge._
- **Should `index.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.10420168067226891 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Employee`, `Inertia\Testing\AssertableInertia`, `AttendanceImport`, `Illuminate\Database\Eloquent\Factories\Factory`, `HrisResourceController.php`, `Illuminate\Support\Facades\DB`, `DashboardInsights.php`, `Role`, `ImportAttendanceLogJob.php`, `EmployeeProfileReviewController.php`, `TestCase`, `BiometricAttendanceTest.php`, `Department`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Role`, `HrisSessionSecurityTest.php`, `EmployeeAccountCreator`, `DashboardInsights.php`, `DashboardAnalyticsTest.php`, `LeaveApplication`, `HrisResourceTest.php`, `AttendanceLogImportController.php`, `HandleInertiaRequests.php`, `ProfileUpdateTest`, `AttendanceDailyPunchTest.php`, `Illuminate\Http\Request`, `BootstrapHrmoHead.php`, `web.php`, `EmployeeActivationTest.php`, `AttendanceCorrectionController.php`, `Illuminate\Foundation\Http\FormRequest`, `EmployeeProfileReviewTest.php`, `MonthlyAttendanceReportTest.php`, `EmployeeActivationController.php`?**
  _High betweenness centrality (0.072) - this node is a cross-community bridge._
- **Should `Employee` be split into smaller, more focused modules?**
  _Cohesion score 0.07948717948717948 - nodes in this community are weakly interconnected._
- **Why does `Part A — Mandatory production engineering rules` connect `Part A — Mandatory production engineering rules` to `A14. Change Register — MUST be maintained in THIS file`, `Part B — Functional HRIS overview (preserved project scope)`?**
  _High betweenness centrality (0.049) - this node is a cross-community bridge._
- **Should `dependencies` be split into smaller, more focused modules?**
  _Cohesion score 0.06666666666666667 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Database\Eloquent\Model` be split into smaller, more focused modules?**
  _Cohesion score 0.11585365853658537 - nodes in this community are weakly interconnected._