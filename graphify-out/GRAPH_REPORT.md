# Graph Report - LGU_Clarin_HRIS_SYSTEM  (2026-12-02)

## Corpus Check
- 395 files · ~488,256 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 47 file(s) not represented in the graph (top: (none) 30, .css 10, .conf 2)

## Summary
- 2904 nodes · 6959 edges · 158 communities (102 shown, 56 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 94 edges (avg confidence: 0.86)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ab62fe3c`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- manage-passkeys.tsx
- profile.tsx
- Employee
- PasswordResetTest.php
- cn
- plantilla-items.tsx
- Inertia\Testing\AssertableInertia
- app-sidebar.tsx
- Applicant
- EmployeeImportTemplate
- WorkspaceHeader
- Illuminate\Database\Eloquent\Factories\Factory
- Button
- Illuminate\Database\Eloquent\Model
- leave-form-preview-dialog.tsx
- AttendancePunch
- @inertiajs/react
- TestCase
- AuditLog
- breadcrumbs.tsx
- index.tsx
- Illuminate\Database\Eloquent\Model
- Illuminate\Database\Schema\Blueprint
- Button
- leave-form-preview-dialog.tsx
- ProfileController.php
- Illuminate\Database\Seeder
- MonthlyAttendanceReportController.php
- 3. User roles and their functions
- welcome.tsx
- lucide-react
- EmployeeIdentifier
- BiometricAttendanceTest.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Illuminate\Http\RedirectResponse
- Department
- DailyPunchController.php
- DashboardInsights.php
- 2026_11_19_000001_add_biometric_lock_to_employees.php
- require-dev
- button.tsx
- Employee
- HrisResourceTest.php
- HrisResourceController
- Employee.php
- HandleInertiaRequests.php
- AttendanceDailyPunchTest.php
- ScheduleController.php
- devDependencies
- optionalDependencies
- ProfileUpdateTest
- AttendancePunch
- config
- DashboardInsights
- react
- chart.tsx
- Illuminate\Http\RedirectResponse
- monthly-attendance-report.tsx
- Laravel\Fortify\Features
- Illuminate\Support\Facades\Schema
- Part B — Functional HRIS overview (preserved project scope)
- app-header.tsx
- 3. User roles and their functions
- AnnouncementTest.php
- EmailVerificationTest
- toggle-group.tsx
- logging.php
- 7. Common workflows in the system
- web.php
- console.php
- HrisResourceController
- EmployeeOnboardingSchemaTest.php
- 2026_11_23_000001_expand_attendance_punches_for_zkteco.php
- Illuminate\Support\Facades\Gate
- Illuminate\Support\Facades\DB
- User
- EmployeeProfileReviewTest.php
- AttendanceRecomputer
- BiometricLinkController.php
- Illuminate\Http\Request
- app.blade.php
- Pest.php
- sidebar.tsx
- Illuminate\Foundation\Http\FormRequest
- dashboard.tsx
- AttendanceRecomputer.php
- Applicant
- settings.php
- 2026_11_24_000005_finalize_attendance_schedule_indexes.php
- FortifyServiceProvider
- dialog.tsx
- Role
- EmployeeAccountDeactivationTest.php
- MonthlyAttendanceReportTest.php
- EmployeeDirectory
- SecurityTest.php
- AccountInvitationController.php
- 2025_01_01_000004_create_hris_recruitment_performance_tables.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- .validatedPlantillaData
- 2026_11_20_000001_add_avatar_to_users.php
- auth.ts
- 2025_01_01_000005_create_hris_system_tables.php
- daily-time-record-preview.tsx
- react
- Architecture Decision Log
- AuthenticationTest
- Payslip
- AttendanceScheduleSchemaTest
- 2026_11_18_000001_add_workflow_to_attendance_corrections.php
- .store
- 0001_01_01_000002_create_jobs_table.php
- 2026_11_18_000004_add_custom_fields_to_employees.php
- Illuminate\Database\Migrations\Migration
- Department
- 2026_12_02_000001_add_excluded_at_to_attendance_imports.php
- ProfileCard.jsx
- 2026_12_02_000002_create_attendance_schedule_drafts.php
- Illuminate\Support\Facades\Schema
- 2026_11_18_000002_allow_missing_attendance_records_in_corrections.php
- 2026_11_24_000006_add_attendance_import_recompute_summary.php
- 2026_11_20_000001_add_avatar_to_users.php
- 2026_11_24_000007_allow_daily_attendance_without_schedule_source.php
- 2026_11_25_000003_widen_employee_identifiers_for_encryption.php
- AuditLog
- DemoEmployeeImportDirectorySeederTest.php
- A14. Change Register — MUST be maintained in THIS file
- 2026_11_24_000008_add_published_at_to_announcements.php
- 2025_01_01_000006_alter_users_for_hris_relationships.php
- EmployeeSpreadsheetImportTest.php
- 2026_11_24_000001_add_attendance_punch_machine_user_index.php
- 2026_11_24_000002_add_attendance_import_error_status.php
- 2026_11_25_000004_create_employee_profile_revisions_table.php
- 2026_11_24_000006_add_attendance_import_recompute_summary.php
- 2026_12_02_000003_add_acknowledgement_to_attendance_imports.php
- useIsMobile
- attendance-log-import.md
- employee-identifier-encryption.md
- 2026_11_18_000006_add_work_calendar.php
- 2026_11_24_000009_create_attendance_biometric_links_table.php
- overrides

## God Nodes (most connected - your core abstractions)
1. `cn()` - 152 edges
2. `User` - 124 edges
3. `Employee` - 113 edges
4. `Button()` - 111 edges
5. `react` - 87 edges
6. `@inertiajs/react` - 68 edges
7. `Input()` - 57 edges
8. `TestCase` - 56 edges
9. `lucide-react` - 50 edges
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
- `{closure#25}()` --references--> `AuditLog`  [EXTRACTED]
  tests/Feature/BiometricAttendanceTest.php → app/Models/AuditLog.php

## Import Cycles
- None detected.

## Communities (158 total, 56 thin omitted)

### Community 0 - "manage-passkeys.tsx"
Cohesion: 0.17
Nodes (12): useFeedback(), Heading(), EmptyState(), ManagePasskeys(), Props, PasskeyItem(), Props, Appearance() (+4 more)

### Community 1 - "profile.tsx"
Cohesion: 0.11
Nodes (14): autocomplete, Details, Field, labels, lengths, Profile(), ProfileValues, Section (+6 more)

### Community 2 - "Employee"
Cohesion: 0.08
Nodes (7): {closure#4}(), {closure#1}(), {closure#12}(), {closure#28}(), {closure#40}(), Employee, {closure#1}()

### Community 3 - "PasswordResetTest.php"
Cohesion: 0.05
Nodes (42): dependencies, aos, class-variance-authority, clsx, cmdk, concurrently, gsap, @hugeicons/core-free-icons (+34 more)

### Community 4 - "cn"
Cohesion: 0.07
Nodes (56): @radix-ui/react-navigation-menu, DirectoryResults(), NavFooter(), NavMain(), CardFooter(), DotPattern(), DotPatternProps, DropdownMenuShortcut() (+48 more)

### Community 5 - "plantilla-items.tsx"
Cohesion: 0.12
Nodes (34): @radix-ui/react-slot, DirectoryLayout, DirectoryOverview(), ResourceDirectory(), Badge(), badgeVariants, Sheet(), SheetContent() (+26 more)

### Community 6 - "Inertia\Testing\AssertableInertia"
Cohesion: 0.05
Nodes (34): {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#5}(), {closure#7}(), {closure#9}(), {closure#2}() (+26 more)

### Community 7 - "app-sidebar.tsx"
Cohesion: 0.18
Nodes (14): AppContent(), Props, AppShell(), Props, SidebarInset(), SidebarProvider(), AppHeaderLayout(), AppSidebarLayout() (+6 more)

### Community 9 - "EmployeeImportTemplate"
Cohesion: 0.18
Nodes (4): EmployeeImportController, EmployeeActivationSlips, EmployeeSpreadsheetImport, EmployeeImportTemplate

### Community 10 - "WorkspaceHeader"
Cohesion: 0.12
Nodes (40): DailyTimeRecordDialog(), PreviewContent(), DeleteUser(), EmployeeAccountStatusAction(), EmployeeCodeReissue(), EmployeeIdentifierReveal(), Confirm, Context (+32 more)

### Community 11 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (18): {closure#7}(), EvaluationPeriod, LeaveApplication, LeaveType, PayrollPeriod, Position, Vacancy, {closure#2}() (+10 more)

### Community 12 - "Button"
Cohesion: 0.05
Nodes (5): {closure#34}(), {closure#35}(), {closure#6}(), {closure#7}(), PlantillaItem

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.11
Nodes (26): sonner, withApp(), Toaster(), TooltipProvider(), Appearance, applyTheme(), getStoredAppearance(), handleSystemThemeChange() (+18 more)

### Community 14 - "leave-form-preview-dialog.tsx"
Cohesion: 0.17
Nodes (18): Choice(), creditRows, FormLine(), LeaveApplicant, LeaveDraft, LeaveFormPreview(), LeaveFormPreviewDialog(), leaveReasons (+10 more)

### Community 15 - "AttendancePunch"
Cohesion: 0.13
Nodes (12): {closure#1}(), {closure#2}(), {closure#15}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}() (+4 more)

### Community 16 - "@inertiajs/react"
Cohesion: 0.16
Nodes (12): @inertiajs/react, columns, DailyTimeRecordData, DailyTimeRecordPreview(), EmployeeProfileDraft(), fields, PrivacyNotice, ReviewFields (+4 more)

### Community 17 - "TestCase"
Cohesion: 0.06
Nodes (13): AccountInvitationTest, {closure#1}(), PasswordConfirmationTest, RegistrationTest, {closure#1}(), TwoFactorChallengeTest, VerificationNotificationTest, DashboardTest (+5 more)

### Community 18 - "AuditLog"
Cohesion: 0.09
Nodes (8): {closure#12}(), {closure#15}(), {closure#17}(), {closure#5}(), {closure#6}(), {closure#7}(), EmployeeProfileReviewController, EmployeeProfileRevision

### Community 19 - "breadcrumbs.tsx"
Cohesion: 0.47
Nodes (8): Breadcrumbs(), Breadcrumb(), BreadcrumbEllipsis(), BreadcrumbItem(), BreadcrumbLink(), BreadcrumbList(), BreadcrumbPage(), BreadcrumbSeparator()

### Community 20 - "index.tsx"
Cohesion: 0.10
Nodes (25): AttendanceDirectory(), AttendanceDirectoryProps, EmployeeAttendance, statuses, statusFor(), RecordPageLink, RecordPagination(), directoryLayouts (+17 more)

### Community 21 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.04
Nodes (26): DepartmentAssignment, {closure#27}(), {closure#29}(), ApplicantDocument, ApplicantEvaluation, AttendanceClockInRule, DisciplinaryRecord, EmployeeAppointmentChange (+18 more)

### Community 22 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.06
Nodes (40): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+32 more)

### Community 23 - "Button"
Cohesion: 0.07
Nodes (31): views, TableAction(), Button(), buttonVariants, WorkspaceHeader(), SettingsLayout(), sidebarNavItems, downloadEmployeeImportErrors() (+23 more)

### Community 24 - "leave-form-preview-dialog.tsx"
Cohesion: 0.13
Nodes (35): AppHeader(), Props, AppSidebarHeader(), Destination, AppearanceToggle(), options, NavUser(), PersonAvatar() (+27 more)

### Community 25 - "ProfileController.php"
Cohesion: 0.09
Nodes (7): EnsureHrisAccountReady, ExpireIdleHrisSession, HandleAppearance, HrisEnrollmentPolicy, {closure#1}(), {closure#2}(), {closure#3}()

### Community 26 - "Illuminate\Database\Seeder"
Cohesion: 0.18
Nodes (5): DatabaseSeeder, DemoDashboardSeeder, DemoPortalAccountSeeder, PlantillaDepartmentSeeder, CHG-0002 - Fixed offices and account setup

### Community 27 - "MonthlyAttendanceReportController.php"
Cohesion: 0.15
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), MonthlyAttendanceReportController, DashboardInsights

### Community 28 - "3. User roles and their functions"
Cohesion: 0.25
Nodes (8): devDependencies, @babel/core, babel-plugin-react-compiler, @laravel/vite-plugin-wayfinder, @rolldown/plugin-babel, @types/aos, @types/node, vite-plus

### Community 29 - "welcome.tsx"
Cohesion: 0.09
Nodes (32): aos, gsap, buildAtlas(), clamp(), CLICK_EFFECTS, compile(), createTarget(), DEFAULT_COLORS (+24 more)

### Community 30 - "lucide-react"
Cohesion: 0.10
Nodes (24): @laravel/passkeys, InputError(), PasskeyRegistration(), Props, PasskeyVerify(), Props, PasswordInput(), Props (+16 more)

### Community 31 - "EmployeeIdentifier"
Cohesion: 0.18
Nodes (6): EmployeeIdentifier, {closure#1}(), {closure#2}(), EncryptEmployeeIdentifiers, {closure#2}(), {closure#5}()

### Community 32 - "BiometricAttendanceTest.php"
Cohesion: 0.06
Nodes (16): {closure#11}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#17}(), {closure#18}(), {closure#21}(), {closure#22}() (+8 more)

### Community 34 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.10
Nodes (20): aliases, components, hooks, lib, ui, utils, iconLibrary, registries (+12 more)

### Community 35 - "Department"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 36 - "DailyPunchController.php"
Cohesion: 0.09
Nodes (5): {closure#10}(), {closure#16}(), {closure#18}(), {closure#6}(), DailyPunchController

### Community 37 - "DashboardInsights.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), AttendanceRecord, Payroll, PrivacyIncident, PrivacyRequest, {closure#1}(), {closure#3}(), {closure#5}() (+4 more)

### Community 39 - "require-dev"
Cohesion: 0.11
Nodes (20): input-otp, ManageTwoFactor(), Props, GridScanIcon(), Props, TwoFactorSetupModal(), TwoFactorSetupStep(), TwoFactorVerificationStep() (+12 more)

### Community 41 - "button.tsx"
Cohesion: 0.05
Nodes (43): private, $schema, type, @babel/core, babel-plugin-react-compiler, clsx, cmdk, concurrently (+35 more)

### Community 42 - "Employee"
Cohesion: 0.12
Nodes (15): A10. Minimum test and verification matrix, A11. Deployment checklist (copy and complete per release), A12. CI and reviewer guardrail for documentation changes, A13. Open decisions / production blockers — do not guess, A15. Mandatory major-change record template, A16. External references (for validation, not a substitute for municipal sign-off), A1. Document authority, roles, and status, A2. Major-change definition and mandatory Markdown update (+7 more)

### Community 43 - "HrisResourceTest.php"
Cohesion: 0.12
Nodes (15): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, module, moduleResolution (+7 more)

### Community 44 - "HrisResourceController"
Cohesion: 0.25
Nodes (3): {closure#36}(), HrisResourceController, {closure#4}()

### Community 45 - "Employee.php"
Cohesion: 0.25
Nodes (8): optionalDependencies, @laravel/multiplex, lightningcss-linux-x64-gnu, lightningcss-win32-x64-msvc, @rollup/rollup-linux-x64-gnu, @rollup/rollup-win32-x64-msvc, @tailwindcss/oxide-linux-x64-gnu, @tailwindcss/oxide-win32-x64-msvc

### Community 46 - "HandleInertiaRequests.php"
Cohesion: 0.10
Nodes (9): {closure#31}(), {closure#10}(), {closure#3}(), {closure#7}(), {closure#8}(), {closure#9}(), HandleInertiaRequests, Announcement (+1 more)

### Community 47 - "AttendanceDailyPunchTest.php"
Cohesion: 0.07
Nodes (8): AttendanceLogParser, {closure#3}(), {closure#4}(), {closure#1}(), {closure#1}(), ImportAttendanceLogJob, AttendanceImport, BiometricLinkVerifier

### Community 48 - "ScheduleController.php"
Cohesion: 0.14
Nodes (5): {closure#1}(), {closure#2}(), ScheduleController, AttendanceScheduleDraft, EmployeeIdentifierRevealController

### Community 49 - "devDependencies"
Cohesion: 0.20
Nodes (8): PunchClassifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), schedule()

### Community 50 - "optionalDependencies"
Cohesion: 0.14
Nodes (13): 10. Important rules before development, 11. The complete system in one simple view, 1. Main purpose of the system, 4. Suggested dashboard and sidebar structure, 5. What should appear on each dashboard?, 6. How the modules work together, 8. Important system features, 9. Recommended development order (+5 more)

### Community 52 - "AttendancePunch"
Cohesion: 0.24
Nodes (5): {closure#17}(), {closure#19}(), {closure#4}(), {closure#5}(), AttendancePunch

### Community 53 - "config"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 54 - "DashboardInsights"
Cohesion: 0.13
Nodes (14): Architecture Decision Log, D-001: Application stack (Laravel + React + Inertia), D-002: PHP 8.4 is the minimum version, D-003: MySQL 8.4 instead of PostgreSQL 16, D-004: RustFS replaces MinIO for local file storage, D-005: The app container does not use `env_file`, D-006: Tests run on in-memory SQLite with forced settings, D-007: Compose uses the production image (+6 more)

### Community 55 - "react"
Cohesion: 0.11
Nodes (15): lucide-react, react, AppLogo(), AppLogoIcon(), AppSidebar(), mainNavItems, AppearanceToggleTab(), navigation (+7 more)

### Community 56 - "chart.tsx"
Cohesion: 0.20
Nodes (13): recharts, ChartConfig, ChartContainer(), ChartContext, ChartContextProps, ChartLegendContent(), ChartStyle(), ChartTooltipContent() (+5 more)

### Community 57 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.10
Nodes (5): GoogleLoginController, AttendanceLogImportController, NotificationController, ProfileController, ImportAttendanceLogRequest

### Community 58 - "monthly-attendance-report.tsx"
Cohesion: 0.07
Nodes (30): AttendanceWorkspaceHeader(), viewLink(), BiometricIdField(), useTableSearch(), attendanceStatusLabel(), DailyPunches(), exportHref(), Props (+22 more)

### Community 60 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.07
Nodes (8): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 61 - "Part B — Functional HRIS overview (preserved project scope)"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 62 - "app-header.tsx"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 63 - "3. User roles and their functions"
Cohesion: 0.17
Nodes (12): 10. Data Protection Officer (DPO), 11. Auditor / Authorized Audit User, 1. Employee, 2. Department Head / Office Head, 3. HR Officer, 3. User roles and their functions, 4. HRMO Head, 5. Payroll Officer (+4 more)

### Community 66 - "toggle-group.tsx"
Cohesion: 0.24
Nodes (11): class-variance-authority, AlertError(), Alert(), AlertDescription(), AlertTitle(), alertVariants, ToggleGroup(), ToggleGroupContext (+3 more)

### Community 67 - "logging.php"
Cohesion: 0.18
Nodes (11): build, networks, volumes, context, dockerfile, image, networks, ports (+3 more)

### Community 68 - "7. Common workflows in the system"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, laravel/sail, mockery/mockery (+3 more)

### Community 69 - "web.php"
Cohesion: 0.08
Nodes (10): Controller, {closure#1}(), {closure#2}(), {closure#7}(), DailyTimeRecordController, EmployeeProfileDraftController, {closure#1}(), {closure#2}() (+2 more)

### Community 70 - "console.php"
Cohesion: 0.18
Nodes (11): 2. Main system modules, A. Employee Management / 201 Files, B. Organization and Plantilla Management, C. Attendance and Daily Time Record (DTR), D. Leave Management, E. Payroll Management, F. Recruitment and Applicant Management, G. Performance Management (+3 more)

### Community 71 - "HrisResourceController"
Cohesion: 0.28
Nodes (7): @hugeicons/core-free-icons, @hugeicons/react, clamp(), FOILS, isDark(), ProfileCard(), THEMES

### Community 73 - "2026_11_23_000001_expand_attendance_punches_for_zkteco.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 75 - "Illuminate\Support\Facades\DB"
Cohesion: 0.07
Nodes (11): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#1}() (+3 more)

### Community 76 - "User"
Cohesion: 0.05
Nodes (16): {closure#1}(), {closure#1}(), EmployeeCredentialController, User, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+8 more)

### Community 77 - "EmployeeProfileReviewTest.php"
Cohesion: 0.18
Nodes (4): {closure#3}(), {closure#4}(), {closure#6}(), {closure#9}()

### Community 78 - "AttendanceRecomputer"
Cohesion: 0.11
Nodes (11): AttendanceRecomputer, AttendanceCorrectionController, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#2}() (+3 more)

### Community 79 - "BiometricLinkController.php"
Cohesion: 0.13
Nodes (3): BiometricLinkController, {closure#7}(), UpdateBiometricLinkRequest

### Community 80 - "Illuminate\Http\Request"
Cohesion: 0.10
Nodes (13): AccountInvitationController, PortalController, {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}() (+5 more)

### Community 81 - "app.blade.php"
Cohesion: 0.22
Nodes (8): driver, networks, hris, volumes, mysql_data, redis_data, rustfs_data, vendor_data

### Community 82 - "Pest.php"
Cohesion: 0.22
Nodes (9): environment, image, networks, volumes, MYSQL_DATABASE, MYSQL_PASSWORD, MYSQL_ROOT_PASSWORD, MYSQL_USER (+1 more)

### Community 83 - "sidebar.tsx"
Cohesion: 0.22
Nodes (9): RUSTFS_ACCESS_KEY, RUSTFS_CONSOLE_ENABLE, RUSTFS_SECRET_KEY, environment, image, networks, ports, volumes (+1 more)

### Community 84 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (9): ResetUserPassword, PasswordValidationRules, ProfileValidationRules, SecurityController, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest, TwoFactorAuthenticationRequest (+1 more)

### Community 85 - "dashboard.tsx"
Cohesion: 0.08
Nodes (48): AnnouncementEntry(), DashboardAnnouncement, DashboardAnnouncements(), manilaClock, manilaDateTime, manilaDateTimeOptions, clamp(), falloff() (+40 more)

### Community 86 - "AttendanceRecomputer.php"
Cohesion: 0.14
Nodes (9): {closure#4}(), AttendanceDaily, {closure#10}(), {closure#11}(), {closure#12}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 87 - "Applicant"
Cohesion: 0.25
Nodes (8): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, laravel/wayfinder, php

### Community 88 - "settings.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 89 - "2026_11_24_000005_finalize_attendance_schedule_indexes.php"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 91 - "dialog.tsx"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 92 - "Role"
Cohesion: 0.07
Nodes (4): Role, RoleFactory, {closure#5}(), {closure#2}()

### Community 94 - "MonthlyAttendanceReportTest.php"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 95 - "EmployeeDirectory"
Cohesion: 0.11
Nodes (5): EmployeeDirectory, DepartmentSchedule, EmployeeScheduleOverride, ScheduleResolver, HrisEmployeeDirectory

### Community 96 - "SecurityTest.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), SecurityTest

### Community 98 - "2025_01_01_000004_create_hris_recruitment_performance_tables.php"
Cohesion: 0.53
Nodes (6): healthcheck, interval, retries, test, timeout, healthcheck

### Community 99 - "2025_08_14_170933_add_two_factor_columns_to_users_table.php"
Cohesion: 0.33
Nodes (6): depends_on, image, networks, ports, volumes, nginx

### Community 100 - ".validatedPlantillaData"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 102 - "2026_11_20_000001_add_avatar_to_users.php"
Cohesion: 0.33
Nodes (6): 7. Common workflows in the system, A. Registering a new employee, B. Filing a leave application, C. Correcting attendance, D. Preparing payroll, E. Recruitment

### Community 104 - "2025_01_01_000005_create_hris_system_tables.php"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 105 - "daily-time-record-preview.tsx"
Cohesion: 0.40
Nodes (5): depends_on, condition, db, redis, condition

### Community 106 - "react"
Cohesion: 0.40
Nodes (5): command, image, networks, volumes, redis

### Community 107 - "Architecture Decision Log"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 108 - "AuthenticationTest"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 113 - ".store"
Cohesion: 0.22
Nodes (3): {closure#1}(), EmployeeActivationController, EmployeeActivationCode

### Community 114 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 116 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (7): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 117 - "Department"
Cohesion: 0.08
Nodes (7): {closure#14}(), {closure#17}(), {closure#3}(), {closure#6}(), {closure#7}(), Department, Payslip

### Community 142 - "AuditLog"
Cohesion: 0.05
Nodes (13): AttendanceRecomputeCommand, BootstrapHrmoHead, {closure#1}(), {closure#1}(), {closure#2}(), {closure#4}(), DashboardController, {closure#3}() (+5 more)

### Community 146 - "A14. Change Register — MUST be maintained in THIS file"
Cohesion: 0.50
Nodes (4): A14. Change Register — MUST be maintained in THIS file, CHG-0003 - Employee spreadsheet import and department directory, CHG-0004 - Employee import workbook columns, CHG-0005 - Employee account creation workflow

### Community 157 - "useIsMobile"
Cohesion: 0.70
Nodes (4): getServerSnapshot(), isSmallerThanBreakpoint(), mediaQueryListener(), useIsMobile()

### Community 165 - "2026_11_18_000006_add_work_calendar.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

## Knowledge Gaps
- **20 isolated node(s):** `@types/react`, `@types/react-dom`, `concurrently`, `motion`, `react-dom` (+15 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 1088 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **56 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Employee` connect `Employee` to `Inertia\Testing\AssertableInertia`, `Applicant`, `EmployeeImportTemplate`, `Illuminate\Database\Eloquent\Factories\Factory`, `Button`, `AuditLog`, `TestCase`, `AuditLog`, `Illuminate\Database\Eloquent\Model`, `EmployeeSpreadsheetImportTest.php`, `ProfileController.php`, `MonthlyAttendanceReportController.php`, `BiometricAttendanceTest.php`, `DailyPunchController.php`, `DashboardInsights.php`, `HrisResourceTest.php`, `HrisResourceController`, `AttendanceDailyPunchTest.php`, `ScheduleController.php`, `AttendancePunch`, `DashboardInsights`, `web.php`, `EmployeeOnboardingSchemaTest.php`, `User`, `EmployeeProfileReviewTest.php`, `AttendanceRecomputer`, `BiometricLinkController.php`, `AttendanceRecomputer.php`, `Role`, `EmployeeAccountDeactivationTest.php`, `EmployeeDirectory`, `AccountInvitationController.php`, `AttendanceScheduleApiTest.php`, `Department`?**
  _High betweenness centrality (0.088) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `Employee` (e.g. with `D-011: Supported application roles` and `A3. Architecture and Laravel code quality`) actually correct?**
  _`Employee` has 2 INFERRED edges - model-reasoned connections that need verification._
- **What connects `@types/react`, `@types/react-dom`, `concurrently` to the rest of the system?**
  _20 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `profile.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1111111111111111 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Employee`, `Inertia\Testing\AssertableInertia`, `Illuminate\Database\Eloquent\Factories\Factory`, `Button`, `AuditLog`, `DemoEmployeeImportDirectorySeederTest.php`, `TestCase`, `AuditLog`, `EmployeeSpreadsheetImportTest.php`, `ProfileController.php`, `Illuminate\Database\Seeder`, `MonthlyAttendanceReportController.php`, `BiometricAttendanceTest.php`, `DashboardInsights.php`, `HrisResourceTest.php`, `HrisResourceController`, `HandleInertiaRequests.php`, `AttendanceDailyPunchTest.php`, `ProfileUpdateTest`, `Illuminate\Http\RedirectResponse`, `Laravel\Fortify\Features`, `AnnouncementTest.php`, `EmailVerificationTest`, `web.php`, `EmployeeOnboardingSchemaTest.php`, `EmployeeProfileReviewTest.php`, `AttendanceRecomputer`, `Illuminate\Http\Request`, `Illuminate\Foundation\Http\FormRequest`, `Role`, `EmployeeAccountDeactivationTest.php`, `SecurityTest.php`, `AccountInvitationController.php`, `AttendanceScheduleApiTest.php`, `.store`, `Department`?**
  _High betweenness centrality (0.077) - this node is a cross-community bridge._
- **Should `Employee` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._
- **Why does `Part A — Mandatory production engineering rules` connect `Employee` to `optionalDependencies`, `User`, `A14. Change Register — MUST be maintained in THIS file`?**
  _High betweenness centrality (0.043) - this node is a cross-community bridge._