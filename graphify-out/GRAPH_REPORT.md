# Graph Report - LGU_Clarin_HRIS_SYSTEM  (2026-12-01)

## Corpus Check
- 347 files · ~126,022 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 47 file(s) not represented in the graph (top: (none) 30, .css 10, .conf 2)

## Summary
- 2504 nodes · 5874 edges · 139 communities (95 shown, 44 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 62 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `e1624abb`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Button
- lucide-react
- dependencies
- EmployeeDirectory
- Illuminate\Http\Request
- Inertia\Testing\AssertableInertia
- breadcrumbs.tsx
- package.json
- Illuminate\Database\Eloquent\Factories\Factory
- two-factor-setup-modal.tsx
- react
- HrisResourceController.php
- use-appearance.tsx
- App\Http\Controllers\Hris\AttendanceCorrectionController
- DashboardInsights.php
- AttendanceLogImportController.php
- TestCase
- Tests\TestCase
- User
- AttendanceLogImportController.php
- Illuminate\Database\Schema\Blueprint
- EmployeeImportTemplate
- AnnouncementTest.php
- AttendanceRecomputer
- two-factor-recovery-codes.tsx
- MonthlyAttendanceReportController.php
- devDependencies
- dashboard.tsx
- manage-passkeys.tsx
- HrisResourceController
- index.ts
- HrisResourceTest
- components.json
- with
- Illuminate\Support\Facades\DB
- monthly-attendance-report.tsx
- Illuminate\Database\Migrations\Migration
- two-factor-setup-modal.tsx
- AppServiceProvider.php
- toggle-group.tsx
- Part A — Mandatory production engineering rules
- compilerOptions
- Illuminate\Foundation\Http\FormRequest
- optionalDependencies
- HandleInertiaRequests.php
- settings.php
- App\Http\Controllers\Hris\LeaveApplicationController
- Laravel\Fortify\Features
- Part B — Functional HRIS overview (preserved project scope)
- ProfileUpdateTest
- import-employees.tsx
- scripts
- Architecture Decision Log
- DashboardController.php
- PunchClassifier
- PasswordResetTest.php
- import-attendance-logs.tsx
- EmployeeSpreadsheetImportTest.php
- ProfileUpdateRequest
- composer.json
- updates
- 3. User roles and their functions
- EmailVerificationTest
- index.tsx
- DailyPunchController.php
- services
- require-dev
- 2025_01_01_000004_create_hris_recruitment_performance_tables.php
- 2. Main system modules
- ProfileCard.jsx
- UserFactory.php
- app-sidebar-header.tsx
- utils.ts
- 2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php
- .store
- 2026_11_18_000002_allow_missing_attendance_records_in_corrections.php
- auth.ts
- 2026_11_24_000004_create_attendance_schedule_and_daily_tables.php
- volumes
- db
- rustfs
- sidebar.tsx
- HrisEmployeeDirectory.php
- require
- 2026_11_18_000005_add_biometric_attendance_imports.php
- DailyTimeRecordController.php
- config
- 2025_01_01_000001_create_hris_organization_tables.php
- 2026_11_24_000005_finalize_attendance_schedule_indexes.php
- scripts
- healthcheck
- nginx
- 0001_01_01_000000_create_users_table.php
- 0001_01_01_000002_create_jobs_table.php
- 7. Common workflows in the system
- collapsible.tsx
- A14. Change Register — MUST be maintained in THIS file
- depends_on
- redis
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- 2026_11_19_000001_add_biometric_lock_to_employees.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_11_23_000001_expand_attendance_punches_for_zkteco.php
- Illuminate\Http\RedirectResponse
- 2026_11_24_000006_add_attendance_import_recompute_summary.php
- 2026_11_18_000004_add_custom_fields_to_employees.php
- 2026_11_20_000001_add_avatar_to_users.php
- 2026_11_24_000008_add_published_at_to_announcements.php
- bootstrap/app.php
- DailyPunchController
- AGENTS.md
- 2026_11_24_000003_add_reviewed_slots_to_attendance_records.php
- pnpm-workspace.yaml
- 2026_11_18_000006_add_work_calendar.php
- 2026_11_18_000003_allow_optional_email_and_password_setup.php
- 2026_11_23_000001_add_commutation_to_leave_applications.php
- attendance-log-import.md
- 2026_11_24_000001_add_profile_details_to_users.php
- 2026_11_24_000002_add_attendance_import_error_status.php
- 2026_11_24_000007_allow_daily_attendance_without_schedule_source.php
- @radix-ui/react-checkbox
- Clarin Municipal HRIS — Production Implementation & Governance Guide

## God Nodes (most connected - your core abstractions)
1. `cn()` - 152 edges
2. `Button()` - 90 edges
3. `react` - 87 edges
4. `User` - 68 edges
5. `@inertiajs/react` - 62 edges
6. `Employee` - 57 edges
7. `lucide-react` - 55 edges
8. `Input()` - 41 edges
9. `Dashboard()` - 41 edges
10. `TestCase` - 36 edges

## Surprising Connections (you probably didn't know these)
- `A3. Architecture and Laravel code quality` --references--> `Employee`  [INFERRED]
  HRIS_PROJECT_SCAN.md → app/Models/Employee.php
- `CHG-0002 - Fixed offices and account setup` --references--> `DatabaseSeeder`  [INFERRED]
  HRIS_PROJECT_SCAN.md → database/seeders/DatabaseSeeder.php
- `{closure#5}()` --calls--> `PunchClassifier`  [EXTRACTED]
  tests/Unit/PunchClassifierTest.php → app/Attendance/Services/PunchClassifier.php
- `{closure#1}()` --calls--> `PrivacyIncident`  [EXTRACTED]
  database/seeders/DemoDashboardSeeder.php → app/Models/PrivacyIncident.php
- `{closure#1}()` --calls--> `PrivacyRequest`  [EXTRACTED]
  database/seeders/DemoDashboardSeeder.php → app/Models/PrivacyRequest.php

## Import Cycles
- None detected.

## Communities (139 total, 44 thin omitted)

### Community 0 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.05
Nodes (24): {closure#30}(), {closure#3}(), ApplicantDocument, ApplicantEvaluation, AttendanceClockInRule, DisciplinaryRecord, EmployeeAppointmentChange, EmployeeDependent (+16 more)

### Community 1 - "Button"
Cohesion: 0.09
Nodes (26): @laravel/passkeys, InputError(), PasskeyRegistration(), Props, PasskeyVerify(), Props, PasswordInput(), Props (+18 more)

### Community 2 - "lucide-react"
Cohesion: 0.11
Nodes (38): DirectoryLayout, directoryLayouts, DirectoryOverview(), Field, HrisRow, HrisValue, ResourceDirectory(), Sheet() (+30 more)

### Community 3 - "dependencies"
Cohesion: 0.06
Nodes (34): dependencies, clsx@^2.1.1, cmdk@^1.1.1, concurrently@^10.0.3, gsap@^3.15.1, @inertiajs/react@^3.0.0, input-otp@^1.4.2, @laravel/passkeys@^0.2.0 (+26 more)

### Community 4 - "EmployeeDirectory"
Cohesion: 0.11
Nodes (4): EmployeeDirectory, DepartmentSchedule, EmployeeScheduleOverride, ScheduleResolver

### Community 5 - "Illuminate\Http\Request"
Cohesion: 0.13
Nodes (10): ScheduleController, AttendanceLogImportController, {closure#1}(), {closure#10}(), {closure#11}(), {closure#3}(), {closure#4}(), {closure#5}() (+2 more)

### Community 6 - "Inertia\Testing\AssertableInertia"
Cohesion: 0.05
Nodes (27): {closure#10}(), {closure#12}(), {closure#16}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#8}(), {closure#11}() (+19 more)

### Community 7 - "breadcrumbs.tsx"
Cohesion: 0.44
Nodes (8): Breadcrumbs(), Breadcrumb(), BreadcrumbEllipsis(), BreadcrumbItem(), BreadcrumbLink(), BreadcrumbList(), BreadcrumbPage(), BreadcrumbSeparator()

### Community 8 - "package.json"
Cohesion: 0.08
Nodes (25): aos@^2.3.4, motion@^14.14.0, @radix-ui/react-navigation-menu@^1.2.5, @radix-ui/react-separator@^1.1.2, @radix-ui/react-slot@^1.2.3, @radix-ui/react-tooltip@^1.1.8, recharts@3.8.0, tailwind-merge@^3.0.1 (+17 more)

### Community 9 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (16): {closure#6}(), Applicant, Department, EvaluationPeriod, PayrollPeriod, Position, Vacancy, ApplicantFactory (+8 more)

### Community 10 - "two-factor-setup-modal.tsx"
Cohesion: 0.18
Nodes (25): DeleteUser(), Confirm, Context, CredentialsAcknowledgment(), FeedbackProvider(), GridScanIcon(), TwoFactorSetupModal(), Command() (+17 more)

### Community 11 - "react"
Cohesion: 0.09
Nodes (13): react, Checkbox(), DotPattern(), DotPatternProps, PlaceholderPatternProps, autocomplete, Details, Field (+5 more)

### Community 12 - "HrisResourceController.php"
Cohesion: 0.05
Nodes (7): {closure#22}(), {closure#15}(), {closure#29}(), {closure#36}(), {closure#38}(), {closure#39}(), {closure#43}()

### Community 13 - "use-appearance.tsx"
Cohesion: 0.11
Nodes (27): sonner@^2.0.0, sonner, withApp(), AppearanceToggleTab(), Toaster(), TooltipProvider(), Appearance, applyTheme() (+19 more)

### Community 14 - "App\Http\Controllers\Hris\AttendanceCorrectionController"
Cohesion: 0.27
Nodes (3): {closure#3}(), {closure#5}(), AttendanceCorrection

### Community 15 - "DashboardInsights.php"
Cohesion: 0.07
Nodes (18): {closure#1}(), {closure#1}(), {closure#1}(), LeaveApplication, LoginActivity, Payroll, PrivacyIncident, PrivacyRequest (+10 more)

### Community 17 - "TestCase"
Cohesion: 0.08
Nodes (9): AccountInvitationTest, {closure#1}(), PasswordConfirmationTest, RegistrationTest, VerificationNotificationTest, DashboardTest, ExampleTest, TestCase (+1 more)

### Community 19 - "Tests\TestCase"
Cohesion: 0.15
Nodes (4): DemoEmployeeImportDirectorySeeder, AttendanceScheduleSchemaTest, DemoEmployeeImportDirectorySeederTest, TrustedProxyHttpsTest

### Community 20 - "User"
Cohesion: 0.06
Nodes (6): BiometricLinkController, {closure#1}(), {closure#2}(), Employee, User, BiometricLinkVerifier

### Community 21 - "AttendanceLogImportController.php"
Cohesion: 0.10
Nodes (6): {closure#1}(), {closure#1}(), AttendanceImport, AttendanceLogParser, {closure#2}(), {closure#3}()

### Community 22 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.09
Nodes (28): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+20 more)

### Community 23 - "EmployeeImportTemplate"
Cohesion: 0.16
Nodes (3): EmployeeImportController, EmployeeSpreadsheetImport, EmployeeImportTemplate

### Community 25 - "AttendanceRecomputer"
Cohesion: 0.12
Nodes (6): EmployeeDayController, {closure#1}(), AttendanceDaily, AttendanceRecomputer, AttendanceRecomputeCommand, {closure#13}()

### Community 26 - "two-factor-recovery-codes.tsx"
Cohesion: 0.06
Nodes (55): AlertError(), AppLogoIcon(), buildAtlas(), clamp(), CLICK_EFFECTS, compile(), createTarget(), DEFAULT_COLORS (+47 more)

### Community 27 - "MonthlyAttendanceReportController.php"
Cohesion: 0.15
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), MonthlyAttendanceReportController, DashboardInsights

### Community 28 - "devDependencies"
Cohesion: 0.09
Nodes (23): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @tailwindcss/vite@^4.1.11, @vitejs/plugin-react@^6.1.1, devDependencies, @babel/core@^8.1.2, babel-plugin-react-compiler@^1.0.0, @laravel/vite-plugin-wayfinder@^0.1.3 (+15 more)

### Community 29 - "dashboard.tsx"
Cohesion: 0.07
Nodes (44): AnnouncementSlides(), DashboardAnnouncement, DashboardAnnouncements(), format(), Badge(), badgeVariants, ChartConfig, ChartContainer() (+36 more)

### Community 30 - "manage-passkeys.tsx"
Cohesion: 0.18
Nodes (9): useFeedback(), Heading(), EmptyState(), ManagePasskeys(), Props, PasskeyItem(), Props, Appearance() (+1 more)

### Community 31 - "HrisResourceController"
Cohesion: 0.10
Nodes (9): {closure#24}(), {closure#32}(), {closure#35}(), {closure#37}(), {closure#6}(), {closure#7}(), HrisResourceController, Announcement (+1 more)

### Community 32 - "index.ts"
Cohesion: 0.14
Nodes (15): AppContent(), Props, AppShell(), Props, SidebarInset(), SidebarProvider(), getServerSnapshot(), isSmallerThanBreakpoint() (+7 more)

### Community 34 - "components.json"
Cohesion: 0.10
Nodes (20): aliases, components, hooks, lib, ui, utils, iconLibrary, registries (+12 more)

### Community 35 - "with"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 36 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (11): {closure#1}(), {closure#1}(), {closure#5}(), {closure#7}(), AuditLog, Role, {closure#1}(), HrisAccountSetup (+3 more)

### Community 37 - "monthly-attendance-report.tsx"
Cohesion: 0.11
Nodes (29): @inertiajs/react, DailyTimeRecordDialog(), PreviewContent(), columns, DailyTimeRecordData, DailyTimeRecordPreview(), Choice(), creditRows (+21 more)

### Community 38 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (10): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}() (+2 more)

### Community 39 - "two-factor-setup-modal.tsx"
Cohesion: 0.09
Nodes (20): input-otp, lucide-react, ManageTwoFactor(), Props, Props, TwoFactorSetupStep(), TwoFactorVerificationStep(), IconProps (+12 more)

### Community 40 - "AppServiceProvider.php"
Cohesion: 0.14
Nodes (7): AppServiceProvider, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), FortifyServiceProvider

### Community 41 - "toggle-group.tsx"
Cohesion: 0.21
Nodes (11): class-variance-authority@^0.7.1, @radix-ui/react-toggle@^1.1.2, @radix-ui/react-toggle-group@^1.1.2, class-variance-authority, @radix-ui/react-toggle, @radix-ui/react-toggle-group, ToggleGroup(), ToggleGroupContext (+3 more)

### Community 42 - "Part A — Mandatory production engineering rules"
Cohesion: 0.12
Nodes (16): A10. Minimum test and verification matrix, A11. Deployment checklist (copy and complete per release), A12. CI and reviewer guardrail for documentation changes, A13. Open decisions / production blockers — do not guess, A15. Mandatory major-change record template, A16. External references (for validation, not a substitute for municipal sign-off), A1. Document authority, roles, and status, A2. Major-change definition and mandatory Markdown update (+8 more)

### Community 43 - "compilerOptions"
Cohesion: 0.12
Nodes (15): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, module, moduleResolution (+7 more)

### Community 44 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.10
Nodes (7): ResetUserPassword, PasswordValidationRules, ImportAttendanceLogRequest, UpdateBiometricLinkRequest, PasswordUpdateRequest, ProfileDeleteRequest, TwoFactorAuthenticationRequest

### Community 45 - "optionalDependencies"
Cohesion: 0.13
Nodes (15): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+7 more)

### Community 46 - "HandleInertiaRequests.php"
Cohesion: 0.16
Nodes (3): PortalController, {closure#4}(), HandleInertiaRequests

### Community 47 - "settings.php"
Cohesion: 0.12
Nodes (3): DashboardController, EnsureHrisAccountReady, HandleAppearance

### Community 48 - "App\Http\Controllers\Hris\LeaveApplicationController"
Cohesion: 0.14
Nodes (6): {closure#1}(), {closure#2}(), LeaveApplicationController, LeaveType, LeaveApplicationFactory, LeaveTypeFactory

### Community 49 - "Laravel\Fortify\Features"
Cohesion: 0.12
Nodes (4): {closure#1}(), TwoFactorChallengeTest, {closure#1}(), {closure#2}()

### Community 50 - "Part B — Functional HRIS overview (preserved project scope)"
Cohesion: 0.18
Nodes (11): 10. Important rules before development, 11. The complete system in one simple view, 1. Main purpose of the system, 4. Suggested dashboard and sidebar structure, 5. What should appear on each dashboard?, 6. How the modules work together, 8. Important system features, 9. Recommended development order (+3 more)

### Community 52 - "import-employees.tsx"
Cohesion: 0.19
Nodes (8): WorkspaceHeader(), Credential, PreviewRow, Result, TemplateColumn, EmployeeProfile, MyProfile(), sections

### Community 53 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 54 - "Architecture Decision Log"
Cohesion: 0.15
Nodes (12): Architecture Decision Log, D-001: Application stack (Laravel + React + Inertia), D-002: PHP 8.4 is the minimum version, D-003: MySQL 8.4 instead of PostgreSQL 16, D-004: RustFS replaces MinIO for local file storage, D-005: The app container does not use `env_file`, D-006: Tests run on in-memory SQLite with forced settings, D-007: Frontend is built on the host, not in Docker (+4 more)

### Community 55 - "DashboardController.php"
Cohesion: 0.09
Nodes (5): {closure#6}(), {closure#19}(), {closure#3}(), {closure#6}(), {closure#7}()

### Community 56 - "PunchClassifier"
Cohesion: 0.23
Nodes (8): PunchClassifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), schedule()

### Community 58 - "import-attendance-logs.tsx"
Cohesion: 0.07
Nodes (29): AttendanceWorkspaceHeader(), viewLink(), views, BiometricIdField(), PersonAvatar(), DailyPunches(), exportHref(), Props (+21 more)

### Community 61 - "composer.json"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 62 - "updates"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 63 - "3. User roles and their functions"
Cohesion: 0.17
Nodes (12): 10. Data Protection Officer (DPO), 11. Auditor / Authorized Audit User, 1. Employee, 2. Department Head / Office Head, 3. HR Officer, 3. User roles and their functions, 4. HRMO Head, 5. Payroll Officer (+4 more)

### Community 64 - "EmailVerificationTest"
Cohesion: 0.09
Nodes (3): AuthenticationTest, EmailVerificationTest, SecurityTest

### Community 65 - "index.tsx"
Cohesion: 0.09
Nodes (29): AttendanceDirectory(), AttendanceDirectoryProps, EmployeeAttendance, statuses, statusFor(), EventCountdown(), RecordPageLink, RecordPagination() (+21 more)

### Community 66 - "DailyPunchController.php"
Cohesion: 0.06
Nodes (20): {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), {closure#14}(), {closure#18}(), {closure#2}() (+12 more)

### Community 67 - "services"
Cohesion: 0.18
Nodes (11): build, networks, volumes, context, dockerfile, image, networks, ports (+3 more)

### Community 68 - "require-dev"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, laravel/sail, mockery/mockery (+3 more)

### Community 69 - "2025_01_01_000004_create_hris_recruitment_performance_tables.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 70 - "2. Main system modules"
Cohesion: 0.18
Nodes (11): 2. Main system modules, A. Employee Management / 201 Files, B. Organization and Plantilla Management, C. Attendance and Daily Time Record (DTR), D. Leave Management, E. Payroll Management, F. Recruitment and Applicant Management, G. Performance Management (+3 more)

### Community 71 - "ProfileCard.jsx"
Cohesion: 0.22
Nodes (9): @hugeicons/core-free-icons@^4.4.0, @hugeicons/react@^1.1.10, @hugeicons/core-free-icons, @hugeicons/react, clamp(), FOILS, isDark(), ProfileCard() (+1 more)

### Community 73 - "app-sidebar-header.tsx"
Cohesion: 0.09
Nodes (43): AnnouncementFeedCard(), AppHeader(), Props, AppLogo(), AppSidebarHeader(), Destination, AppearanceToggle(), options (+35 more)

### Community 74 - "utils.ts"
Cohesion: 0.18
Nodes (10): Separator(), IsCurrentOrParentUrlFn, IsCurrentUrlFn, useCurrentUrl(), UseCurrentUrlReturn, WhenCurrentUrlFn, SettingsLayout(), sidebarNavItems (+2 more)

### Community 75 - "2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php"
Cohesion: 0.20
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}()

### Community 78 - "auth.ts"
Cohesion: 0.25
Nodes (7): Auth, TwoFactorSecretKey, TwoFactorSetupData, @inertiajs/core, InertiaConfig, react, InputHTMLAttributes

### Community 79 - "2026_11_24_000004_create_attendance_schedule_and_daily_tables.php"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 81 - "volumes"
Cohesion: 0.22
Nodes (8): driver, networks, hris, volumes, mysql_data, redis_data, rustfs_data, vendor_data

### Community 82 - "db"
Cohesion: 0.22
Nodes (9): environment, image, networks, volumes, MYSQL_DATABASE, MYSQL_PASSWORD, MYSQL_ROOT_PASSWORD, MYSQL_USER (+1 more)

### Community 83 - "rustfs"
Cohesion: 0.22
Nodes (9): RUSTFS_ACCESS_KEY, RUSTFS_CONSOLE_ENABLE, RUSTFS_SECRET_KEY, environment, image, networks, ports, volumes (+1 more)

### Community 84 - "sidebar.tsx"
Cohesion: 0.09
Nodes (47): AppSidebar(), mainNavItems, DirectoryResults(), NavFooter(), NavMain(), CommandShortcut(), NavigationMenu(), NavigationMenuContent() (+39 more)

### Community 87 - "require"
Cohesion: 0.25
Nodes (8): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, laravel/wayfinder, php

### Community 88 - "2026_11_18_000005_add_biometric_attendance_imports.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 90 - "DailyTimeRecordController.php"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), DailyTimeRecordController, AttendanceRecord, AttendanceRecordFactory

### Community 91 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 92 - "2025_01_01_000001_create_hris_organization_tables.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 93 - "2026_11_24_000005_finalize_attendance_schedule_indexes.php"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 94 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 98 - "healthcheck"
Cohesion: 0.53
Nodes (6): healthcheck, interval, retries, test, timeout, healthcheck

### Community 99 - "nginx"
Cohesion: 0.33
Nodes (6): depends_on, image, networks, ports, volumes, nginx

### Community 100 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 101 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 102 - "7. Common workflows in the system"
Cohesion: 0.33
Nodes (6): 7. Common workflows in the system, A. Registering a new employee, B. Filing a leave application, C. Correcting attendance, D. Preparing payroll, E. Recruitment

### Community 104 - "A14. Change Register — MUST be maintained in THIS file"
Cohesion: 0.40
Nodes (5): A14. Change Register — MUST be maintained in THIS file, CHG-0002 - Fixed offices and account setup, CHG-0003 - Employee spreadsheet import and department directory, CHG-0004 - Employee import workbook columns, CHG-0005 - Employee account creation workflow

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

### Community 113 - "2026_11_23_000001_expand_attendance_punches_for_zkteco.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 114 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.10
Nodes (7): GoogleLoginController, Controller, AttendanceCorrectionController, LeaveReviewController, NotificationController, ProfileController, SecurityController

### Community 119 - "bootstrap/app.php"
Cohesion: 0.28
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 120 - "DailyPunchController"
Cohesion: 0.31
Nodes (3): {closure#10}(), {closure#24}(), DailyPunchController

### Community 138 - "2026_11_18_000006_add_work_calendar.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

## Knowledge Gaps
- **44 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Employee` connect `User` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Support\Facades\DB`, `Inertia\Testing\AssertableInertia`, `Illuminate\Database\Eloquent\Factories\Factory`, `Part A — Mandatory production engineering rules`, `EmployeeSpreadsheetImportTest.php`, `HrisResourceController.php`, `App\Http\Controllers\Hris\AttendanceCorrectionController`, `DashboardInsights.php`, `App\Http\Controllers\Hris\LeaveApplicationController`, `TestCase`, `EmployeeImportTemplate`, `DailyTimeRecordController.php`, `MonthlyAttendanceReportController.php`, `HrisResourceController`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.045167118337850046 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Illuminate\Support\Facades\DB`, `Illuminate\Http\Request`, `Inertia\Testing\AssertableInertia`, `UserFactory.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `EmployeeSpreadsheetImportTest.php`, `Illuminate\Foundation\Http\FormRequest`, `HrisResourceController.php`, `App\Http\Controllers\Hris\AttendanceCorrectionController`, `DashboardInsights.php`, `.store`, `TestCase`, `Illuminate\Http\RedirectResponse`, `Laravel\Fortify\Features`, `ProfileUpdateTest`, `PasswordResetTest.php`, `MonthlyAttendanceReportController.php`?**
  _High betweenness centrality (0.037) - this node is a cross-community bridge._
- **Should `Button` be split into smaller, more focused modules?**
  _Cohesion score 0.09435028248587571 - nodes in this community are weakly interconnected._
- **Why does `react` connect `react` to `Button`, `lucide-react`, `dependencies`, `breadcrumbs.tsx`, `package.json`, `two-factor-setup-modal.tsx`, `use-appearance.tsx`, `two-factor-recovery-codes.tsx`, `dashboard.tsx`, `manage-passkeys.tsx`, `index.ts`, `monthly-attendance-report.tsx`, `two-factor-setup-modal.tsx`, `toggle-group.tsx`, `import-employees.tsx`, `import-attendance-logs.tsx`, `index.tsx`, `ProfileCard.jsx`, `app-sidebar-header.tsx`, `utils.ts`, `sidebar.tsx`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `lucide-react` be split into smaller, more focused modules?**
  _Cohesion score 0.1111111111111111 - nodes in this community are weakly interconnected._
- **Should `dependencies` be split into smaller, more focused modules?**
  _Cohesion score 0.058823529411764705 - nodes in this community are weakly interconnected._