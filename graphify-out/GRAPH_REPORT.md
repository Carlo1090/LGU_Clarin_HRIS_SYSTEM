# Graph Report - LGU_Clarin_HRIS_SYSTEM  (2026-12-02)

## Corpus Check
- 408 files · ~145,994 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 37 file(s) not represented in the graph (top: (none) 30, .conf 2, .example 1)

## Summary
- 2924 nodes · 7017 edges · 170 communities (104 shown, 66 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 90 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a0464129`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- index.tsx
- lucide-react
- Employee
- dependencies
- toggle-group.tsx
- Illuminate\Database\Eloquent\Model
- Inertia\Testing\AssertableInertia
- index.ts
- layout.tsx
- layout.tsx
- react
- Illuminate\Database\Eloquent\Factories\Factory
- HrisResourceController.php
- use-appearance.tsx
- LeaveApplication
- Illuminate\Database\Eloquent\Builder
- AuditLog
- TestCase
- EmployeeProfileReviewController.php
- breadcrumbs.tsx
- @inertiajs/react
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Illuminate\Database\Schema\Blueprint
- HrisResourceController
- app-sidebar-header.tsx
- Inertia\Inertia
- LeaveApplication
- DashboardInsights.php
- devDependencies
- welcome.tsx
- Button
- EmailVerificationTest
- DashboardAnalyticsTest.php
- HrisResourceTest
- components.json
- with
- DailyPunchController.php
- DashboardAnalyticsTest.php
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
- AttendanceDailyPunchTest.php
- scripts
- Architecture Decision Log
- chart.tsx
- 2026_11_24_000004_create_attendance_schedule_and_daily_tables.php
- Illuminate\Http\Request
- dashboard-announcements.tsx
- Illuminate\Http\RedirectResponse
- Illuminate\Support\Facades\Schema
- composer.json
- updates
- 3. User roles and their functions
- AccountInvitationController.php
- @inertiajs/react
- web.php
- services
- require-dev
- Inertia\Response
- 2. Main system modules
- ProfileCard.jsx
- 2026_11_23_000001_expand_attendance_punches_for_zkteco.php
- auth.ts
- 2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php
- User
- Role
- AttendanceCorrectionController.php
- UserFactory.php
- ProfileController.php
- volumes
- db
- rustfs
- Illuminate\Foundation\Http\FormRequest
- dashboard.tsx
- AttendanceRecomputer.php
- require
- 2026_11_18_000005_add_biometric_attendance_imports.php
- AttendancePunch
- FortifyServiceProvider
- config
- employee-profile-draft.tsx
- AnnouncementTest.php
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
- depends_on
- redis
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
- alert.tsx
- 2026_11_24_000001_add_profile_details_to_users.php
- A14. Change Register — MUST be maintained in THIS file
- AGENTS.md
- pnpm-workspace.yaml
- Props
- SidebarContext
- AttendanceImport
- EmployeeSpreadsheetImportTest
- 2026_11_18_000001_add_workflow_to_attendance_corrections.php
- 2026_11_26_000001_add_slot_requests_to_attendance_corrections.php
- Illuminate\Support\Facades\DB
- 2026_11_24_000011_allow_pending_employee_passwords.php
- Role
- ImportAttendanceLogJob.php
- DailyPunchController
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
- icon.tsx
- attendance-log-import.md
- employee-identifier-encryption.md
- 2025_01_01_000001_create_hris_organization_tables.php
- 2026_11_18_000006_add_work_calendar.php
- placeholder-pattern.tsx
- import-attendance-logs.tsx
- 2026_11_18_000001_add_required_mfa_to_users.php
- @radix-ui/react-checkbox

## God Nodes (most connected - your core abstractions)
1. `cn()` - 152 edges
2. `User` - 124 edges
3. `Employee` - 113 edges
4. `Button()` - 109 edges
5. `react` - 89 edges
6. `@inertiajs/react` - 68 edges
7. `Input()` - 59 edges
8. `TestCase` - 56 edges
9. `lucide-react` - 51 edges
10. `Department` - 43 edges

## Surprising Connections (you probably didn't know these)
- `D-011: Supported application roles` --references--> `Employee`  [INFERRED]
  docs/DECISIONS.md → app/Models/Employee.php
- `A3. Architecture and Laravel code quality` --references--> `Employee`  [INFERRED]
  HRIS_PROJECT_SCAN.md → app/Models/Employee.php
- `CHG-0002 - Fixed offices and account setup` --references--> `DatabaseSeeder`  [INFERRED]
  HRIS_PROJECT_SCAN.md → database/seeders/DatabaseSeeder.php
- `{closure#5}()` --calls--> `PunchClassifier`  [EXTRACTED]
  tests/Unit/PunchClassifierTest.php → app/Attendance/Services/PunchClassifier.php
- `{closure#7}()` --references--> `AttendancePunch`  [EXTRACTED]
  app/Attendance/Services/AttendanceRecomputer.php → app/Models/AttendancePunch.php

## Import Cycles
- None detected.

## Communities (170 total, 66 thin omitted)

### Community 0 - "index.tsx"
Cohesion: 0.09
Nodes (35): AttendanceDirectory(), AttendanceDirectoryProps, EmployeeAttendance, statuses, statusFor(), PersonAvatar(), RecordPageLink, RecordPagination() (+27 more)

### Community 1 - "lucide-react"
Cohesion: 0.11
Nodes (15): useFeedback(), Heading(), EmptyState(), ManagePasskeys(), Props, ManageTwoFactor(), Props, PasskeyItem() (+7 more)

### Community 2 - "Employee"
Cohesion: 0.07
Nodes (10): {closure#4}(), {closure#3}(), {closure#1}(), {closure#12}(), {closure#27}(), {closure#39}(), {closure#1}(), Employee (+2 more)

### Community 3 - "dependencies"
Cohesion: 0.06
Nodes (34): dependencies, clsx@^2.1.1, cmdk@^1.1.1, concurrently@^10.0.3, gsap@^3.15.1, @inertiajs/react@^3.0.0, input-otp@^1.4.2, @laravel/passkeys@^0.2.0 (+26 more)

### Community 4 - "toggle-group.tsx"
Cohesion: 0.21
Nodes (11): class-variance-authority@^0.7.1, @radix-ui/react-toggle@^1.1.2, @radix-ui/react-toggle-group@^1.1.2, class-variance-authority, @radix-ui/react-toggle, @radix-ui/react-toggle-group, ToggleGroup(), ToggleGroupContext (+3 more)

### Community 5 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.11
Nodes (32): DirectoryLayout, directoryLayouts, DirectoryOverview(), Field, HrisRow, HrisValue, ResourceDirectory(), clamp() (+24 more)

### Community 6 - "Inertia\Testing\AssertableInertia"
Cohesion: 0.04
Nodes (38): {closure#11}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#20}(), {closure#21}(), {closure#3}() (+30 more)

### Community 7 - "index.ts"
Cohesion: 0.15
Nodes (16): AppContent(), Props, AppShell(), Props, SidebarProvider(), getServerSnapshot(), isSmallerThanBreakpoint(), mediaQueryListener() (+8 more)

### Community 8 - "layout.tsx"
Cohesion: 0.14
Nodes (13): withApp(), TooltipProvider(), IsCurrentOrParentUrlFn, IsCurrentUrlFn, useCurrentUrl(), isCurrentOrParentUrl(), isCurrentUrl(), whenCurrentUrl() (+5 more)

### Community 9 - "layout.tsx"
Cohesion: 0.08
Nodes (59): AppLogo(), AppSidebar(), mainNavItems, DirectoryResults(), NavFooter(), NavMain(), CommandShortcut(), DotPattern() (+51 more)

### Community 10 - "react"
Cohesion: 0.15
Nodes (34): DeleteUser(), EmployeeAccountStatusAction(), EmployeeCodeReissue(), EmployeeIdentifierReveal(), Confirm, Context, CredentialsAcknowledgment(), FeedbackProvider() (+26 more)

### Community 11 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.06
Nodes (13): Applicant, EvaluationPeriod, Payroll, PayrollPeriod, Vacancy, {closure#6}(), ApplicantFactory, DepartmentFactory (+5 more)

### Community 12 - "HrisResourceController.php"
Cohesion: 0.05
Nodes (8): {closure#17}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#6}(), {closure#7}(), HrisResourceController, PlantillaItem

### Community 13 - "use-appearance.tsx"
Cohesion: 0.11
Nodes (25): sonner@^2.0.0, sonner, AppearanceToggleTab(), Toaster(), Appearance, applyTheme(), getStoredAppearance(), handleSystemThemeChange() (+17 more)

### Community 14 - "LeaveApplication"
Cohesion: 0.13
Nodes (6): {closure#1}(), LeaveApplication, LeaveType, {closure#2}(), LeaveApplicationFactory, LeaveTypeFactory

### Community 15 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.15
Nodes (12): {closure#1}(), {closure#2}(), {closure#15}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}() (+4 more)

### Community 17 - "TestCase"
Cohesion: 0.05
Nodes (15): AuthenticationTest, {closure#1}(), PasswordConfirmationTest, RegistrationTest, {closure#1}(), TwoFactorChallengeTest, VerificationNotificationTest, DashboardTest (+7 more)

### Community 18 - "EmployeeProfileReviewController.php"
Cohesion: 0.11
Nodes (7): {closure#14}(), {closure#5}(), {closure#6}(), {closure#7}(), EmployeeProfileReviewController, EmployeeProfileRevision, {closure#5}()

### Community 19 - "breadcrumbs.tsx"
Cohesion: 0.44
Nodes (8): Breadcrumbs(), Breadcrumb(), BreadcrumbEllipsis(), BreadcrumbItem(), BreadcrumbLink(), BreadcrumbList(), BreadcrumbPage(), BreadcrumbSeparator()

### Community 20 - "@inertiajs/react"
Cohesion: 0.17
Nodes (12): Badge(), badgeVariants, ClockInRule, DailyRecords(), Day, Direction, EmployeeDetail, EmployeeSummary (+4 more)

### Community 21 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (26): DepartmentAssignment, {closure#28}(), {closure#7}(), ApplicantDocument, ApplicantEvaluation, AttendanceClockInRule, DisciplinaryRecord, EmployeeAppointmentChange (+18 more)

### Community 22 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (30): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#2}() (+22 more)

### Community 23 - "HrisResourceController"
Cohesion: 0.26
Nodes (3): EmployeeImportController, EmployeeSpreadsheetImport, EmployeeImportTemplate

### Community 24 - "app-sidebar-header.tsx"
Cohesion: 0.10
Nodes (40): AppHeader(), Props, AppSidebarHeader(), Destination, AppearanceToggle(), options, NavUser(), Avatar() (+32 more)

### Community 25 - "Inertia\Inertia"
Cohesion: 0.09
Nodes (11): {closure#1}(), EmployeeCredentialController, EmployeeActivationSlips, BiometricLinkVerifier, EmployeeAccountCreator, {closure#1}(), {closure#2}(), {closure#3}() (+3 more)

### Community 26 - "LeaveApplication"
Cohesion: 0.21
Nodes (4): DatabaseSeeder, DemoPortalAccountSeeder, PlantillaDepartmentSeeder, CHG-0002 - Fixed offices and account setup

### Community 27 - "DashboardInsights.php"
Cohesion: 0.18
Nodes (7): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), MonthlyAttendanceReportController

### Community 28 - "devDependencies"
Cohesion: 0.09
Nodes (23): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @tailwindcss/vite@^4.1.11, @vitejs/plugin-react@^6.1.1, devDependencies, @babel/core@^8.1.2, babel-plugin-react-compiler@^1.0.0, @laravel/vite-plugin-wayfinder@^0.1.3 (+15 more)

### Community 29 - "welcome.tsx"
Cohesion: 0.09
Nodes (31): buildAtlas(), clamp(), CLICK_EFFECTS, compile(), createTarget(), DEFAULT_COLORS, GradientASCII(), link() (+23 more)

### Community 30 - "Button"
Cohesion: 0.06
Nodes (44): @laravel/passkeys, lucide-react, react, BiometricIdField(), fields, PrivacyNotice, InputError(), PasskeyRegistration() (+36 more)

### Community 32 - "DashboardAnalyticsTest.php"
Cohesion: 0.13
Nodes (7): {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#5}(), {closure#7}(), {closure#9}()

### Community 34 - "components.json"
Cohesion: 0.10
Nodes (20): aliases, components, hooks, lib, ui, utils, iconLibrary, registries (+12 more)

### Community 35 - "with"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 37 - "DashboardAnalyticsTest.php"
Cohesion: 0.07
Nodes (15): {closure#2}(), {closure#1}(), AttendanceRecord, LoginActivity, PrivacyIncident, PrivacyRequest, {closure#1}(), {closure#3}() (+7 more)

### Community 38 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (7): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 39 - "two-factor-setup-modal.tsx"
Cohesion: 0.13
Nodes (15): input-otp, GridScanIcon(), TwoFactorSetupModal(), TwoFactorSetupStep(), TwoFactorVerificationStep(), InputOTP, InputOTPGroup, InputOTPSeparator (+7 more)

### Community 41 - "package.json"
Cohesion: 0.08
Nodes (25): aos@^2.3.4, motion@^14.14.0, @radix-ui/react-navigation-menu@^1.2.5, @radix-ui/react-separator@^1.1.2, @radix-ui/react-slot@^1.2.3, @radix-ui/react-tooltip@^1.1.8, recharts@3.8.0, tailwind-merge@^3.0.1 (+17 more)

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
Cohesion: 0.08
Nodes (11): {closure#30}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#9}() (+3 more)

### Community 47 - "import-employees.tsx"
Cohesion: 0.07
Nodes (35): AttendanceWorkspaceHeader(), viewLink(), views, DailyTimeRecordDialog(), EmployeeProfileDraft(), ReviewFields, WorkspaceHeader(), attendanceStatusLabel() (+27 more)

### Community 48 - "ScheduleController.php"
Cohesion: 0.11
Nodes (6): EmployeeDayController, {closure#1}(), {closure#2}(), ScheduleController, AttendanceScheduleDraft, EmployeeIdentifierRevealController

### Community 49 - "PunchClassifier"
Cohesion: 0.19
Nodes (8): PunchClassifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), schedule()

### Community 50 - "Part B — Functional HRIS overview (preserved project scope)"
Cohesion: 0.14
Nodes (13): 10. Important rules before development, 11. The complete system in one simple view, 1. Main purpose of the system, 4. Suggested dashboard and sidebar structure, 5. What should appear on each dashboard?, 6. How the modules work together, 8. Important system features, 9. Recommended development order (+5 more)

### Community 53 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 54 - "Architecture Decision Log"
Cohesion: 0.13
Nodes (14): Architecture Decision Log, D-001: Application stack (Laravel + React + Inertia), D-002: PHP 8.4 is the minimum version, D-003: MySQL 8.4 instead of PostgreSQL 16, D-004: RustFS replaces MinIO for local file storage, D-005: The app container does not use `env_file`, D-006: Tests run on in-memory SQLite with forced settings, D-007: Frontend is built on the host, not in Docker (+6 more)

### Community 55 - "chart.tsx"
Cohesion: 0.22
Nodes (12): ChartConfig, ChartContainer(), ChartContext, ChartContextProps, ChartLegendContent(), ChartStyle(), ChartTooltipContent(), getPayloadConfigFromPayload() (+4 more)

### Community 56 - "2026_11_24_000004_create_attendance_schedule_and_daily_tables.php"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 57 - "Illuminate\Http\Request"
Cohesion: 0.12
Nodes (12): AccountInvitationController, AttendanceLogImportController, {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}() (+4 more)

### Community 58 - "dashboard-announcements.tsx"
Cohesion: 0.32
Nodes (7): AnnouncementEntry(), DashboardAnnouncement, DashboardAnnouncements(), manilaClock, ManilaClock(), manilaDateTime, manilaDateTimeOptions

### Community 59 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.10
Nodes (6): AttendanceRecomputeCommand, BootstrapHrmoHead, {closure#1}(), {closure#1}(), HrisAccountSetup, PasswordResetTest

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
Cohesion: 0.10
Nodes (6): EmployeeIdentifier, {closure#1}(), {closure#2}(), EncryptEmployeeIdentifiers, AccountInvitationTest, {closure#5}()

### Community 65 - "@inertiajs/react"
Cohesion: 0.10
Nodes (28): @inertiajs/react, PreviewContent(), columns, DailyTimeRecordData, DailyTimeRecordPreview(), Choice(), creditRows, FormLine() (+20 more)

### Community 67 - "services"
Cohesion: 0.18
Nodes (11): build, networks, volumes, context, dockerfile, image, networks, ports (+3 more)

### Community 68 - "require-dev"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, laravel/sail, mockery/mockery (+3 more)

### Community 69 - "Inertia\Response"
Cohesion: 0.09
Nodes (5): GoogleLoginController, BiometricLinkController, {closure#7}(), NotificationController, ProfileController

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
Cohesion: 0.22
Nodes (8): Auth, TwoFactorSecretKey, TwoFactorSetupData, User, @inertiajs/core, InertiaConfig, react, InputHTMLAttributes

### Community 75 - "2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php"
Cohesion: 0.20
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}()

### Community 76 - "User"
Cohesion: 0.07
Nodes (7): {closure#1}(), User, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 77 - "Role"
Cohesion: 0.09
Nodes (3): Role, RoleFactory, {closure#2}()

### Community 78 - "AttendanceCorrectionController.php"
Cohesion: 0.18
Nodes (6): AttendanceCorrectionController, {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), AttendanceCorrection

### Community 80 - "ProfileController.php"
Cohesion: 0.07
Nodes (8): SecurityController, EnsureHrisAccountReady, ExpireIdleHrisSession, HandleAppearance, HrisEnrollmentPolicy, {closure#1}(), {closure#2}(), {closure#3}()

### Community 81 - "volumes"
Cohesion: 0.22
Nodes (8): driver, networks, hris, volumes, mysql_data, redis_data, rustfs_data, vendor_data

### Community 82 - "db"
Cohesion: 0.22
Nodes (9): environment, image, networks, volumes, MYSQL_DATABASE, MYSQL_PASSWORD, MYSQL_ROOT_PASSWORD, MYSQL_USER (+1 more)

### Community 83 - "rustfs"
Cohesion: 0.22
Nodes (9): RUSTFS_ACCESS_KEY, RUSTFS_CONSOLE_ENABLE, RUSTFS_SECRET_KEY, environment, image, networks, ports, volumes (+1 more)

### Community 84 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.09
Nodes (9): ResetUserPassword, PasswordValidationRules, ProfileValidationRules, ImportAttendanceLogRequest, UpdateBiometricLinkRequest, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest (+1 more)

### Community 85 - "dashboard.tsx"
Cohesion: 0.11
Nodes (30): AppLogoIcon(), Props, TwoFactorRecoveryCodes(), Card(), CardContent(), CardDescription(), CardFooter(), CardHeader() (+22 more)

### Community 86 - "AttendanceRecomputer.php"
Cohesion: 0.11
Nodes (11): {closure#4}(), AttendanceDaily, BiometricLink, {closure#10}(), {closure#11}(), {closure#12}(), {closure#5}(), {closure#6}() (+3 more)

### Community 87 - "require"
Cohesion: 0.25
Nodes (8): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, laravel/wayfinder, php

### Community 88 - "2026_11_18_000005_add_biometric_attendance_imports.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 89 - "AttendancePunch"
Cohesion: 0.22
Nodes (5): {closure#17}(), {closure#19}(), {closure#4}(), {closure#5}(), AttendancePunch

### Community 91 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 94 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 95 - "AttendanceScheduleSchemaTest.php"
Cohesion: 0.12
Nodes (3): EmployeeScheduleOverride, HrisEmployeeDirectory, AttendanceScheduleSchemaTest

### Community 96 - "AttendanceRecomputer"
Cohesion: 0.16
Nodes (4): EmployeeDirectory, AttendanceRecomputer, ScheduleResolver, {closure#3}()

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

### Community 105 - "depends_on"
Cohesion: 0.40
Nodes (5): depends_on, condition, db, redis, condition

### Community 106 - "redis"
Cohesion: 0.40
Nodes (5): command, image, networks, volumes, redis

### Community 107 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 108 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 113 - "EmployeeActivationController.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), EmployeeActivationController, EmployeeActivationCode

### Community 118 - "alert.tsx"
Cohesion: 0.62
Nodes (5): AlertError(), Alert(), AlertDescription(), AlertTitle(), alertVariants

### Community 120 - "A14. Change Register — MUST be maintained in THIS file"
Cohesion: 0.50
Nodes (4): A14. Change Register — MUST be maintained in THIS file, CHG-0003 - Employee spreadsheet import and department directory, CHG-0004 - Employee import workbook columns, CHG-0005 - Employee account creation workflow

### Community 138 - "AttendanceImport"
Cohesion: 0.15
Nodes (5): AttendanceLogParser, {closure#3}(), {closure#4}(), {closure#1}(), AttendanceImport

### Community 142 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (15): Controller, {closure#1}(), {closure#2}(), {closure#4}(), {closure#1}(), {closure#7}(), DailyTimeRecordController, {closure#9}() (+7 more)

### Community 146 - "DailyPunchController"
Cohesion: 0.27
Nodes (4): {closure#10}(), {closure#18}(), {closure#6}(), DailyPunchController

### Community 149 - "Department"
Cohesion: 0.05
Nodes (5): {closure#6}(), {closure#7}(), Department, Position, PositionFactory

### Community 162 - "2025_01_01_000001_create_hris_organization_tables.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 165 - "2026_11_18_000006_add_work_calendar.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 167 - "import-attendance-logs.tsx"
Cohesion: 0.15
Nodes (11): ImportAttendanceLogs(), importSelectedFile(), Page, Paging(), AttendanceImportPreview, BiometricPunchGroup, DailyPunch, DailyPunchRow (+3 more)

## Knowledge Gaps
- **66 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Employee` connect `Employee` to `Inertia\Testing\AssertableInertia`, `Illuminate\Database\Eloquent\Factories\Factory`, `HrisResourceController.php`, `Illuminate\Support\Facades\DB`, `LeaveApplication`, `AuditLog`, `TestCase`, `EmployeeProfileReviewController.php`, `Department`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Inertia\Inertia`, `DashboardInsights.php`, `DashboardAnalyticsTest.php`, `DailyPunchController.php`, `DashboardAnalyticsTest.php`, `HrisResourceTest.php`, `Part A — Mandatory production engineering rules`, `AttendanceLogImportController.php`, `ScheduleController.php`, `PunchClassifier`, `AttendanceDailyPunchTest.php`, `Architecture Decision Log`, `AccountInvitationController.php`, `Inertia\Response`, `EmployeeActivationTest.php`, `Role`, `AttendanceCorrectionController.php`, `ProfileController.php`, `AttendanceRecomputer.php`, `AttendancePunch`, `AttendanceScheduleSchemaTest.php`, `AttendanceRecomputer`, `EmployeeProfileReviewTest.php`, `BiometricLinkVerifier.php`?**
  _High betweenness centrality (0.088) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `Employee` (e.g. with `D-011: Supported application roles` and `A3. Architecture and Laravel code quality`) actually correct?**
  _`Employee` has 2 INFERRED edges - model-reasoned connections that need verification._
- **Should `index.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.09302325581395349 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Employee`, `Inertia\Testing\AssertableInertia`, `AttendanceImport`, `Illuminate\Database\Eloquent\Factories\Factory`, `HrisResourceController.php`, `Illuminate\Support\Facades\DB`, `Role`, `ImportAttendanceLogJob.php`, `EmployeeProfileReviewController.php`, `TestCase`, `AuditLog`, `Department`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Inertia\Inertia`, `LeaveApplication`, `EmailVerificationTest`, `DashboardAnalyticsTest.php`, `DashboardAnalyticsTest.php`, `HrisResourceTest.php`, `HandleInertiaRequests.php`, `ProfileUpdateTest`, `AttendanceDailyPunchTest.php`, `Illuminate\Http\Request`, `Illuminate\Http\RedirectResponse`, `AccountInvitationController.php`, `Inertia\Response`, `EmployeeActivationTest.php`, `Role`, `AttendanceCorrectionController.php`, `UserFactory.php`, `ProfileController.php`, `Illuminate\Foundation\Http\FormRequest`, `employee-profile-draft.tsx`, `AnnouncementTest.php`, `EmployeeProfileReviewTest.php`, `EmployeeActivationController.php`, `BiometricLinkVerifier.php`?**
  _High betweenness centrality (0.071) - this node is a cross-community bridge._
- **Should `lucide-react` be split into smaller, more focused modules?**
  _Cohesion score 0.10887096774193548 - nodes in this community are weakly interconnected._
- **Why does `A3. Architecture and Laravel code quality` connect `Part A — Mandatory production engineering rules` to `Employee`?**
  _High betweenness centrality (0.020) - this node is a cross-community bridge._
- **Should `Employee` be split into smaller, more focused modules?**
  _Cohesion score 0.07053140096618357 - nodes in this community are weakly interconnected._