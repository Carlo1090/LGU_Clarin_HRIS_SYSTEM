# Graph Report - LGU_Clarin_HRIS_SYSTEM  (2026-12-01)

## Corpus Check
- 390 files · ~483,936 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 47 file(s) not represented in the graph (top: (none) 30, .css 10, .conf 2)

## Summary
- 2833 nodes · 6783 edges · 160 communities (99 shown, 61 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 93 edges (avg confidence: 0.86)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `bdfbcf8b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- web.php
- security.tsx
- Employee
- PasswordResetTest.php
- app-sidebar.tsx
- Illuminate\Http\JsonResponse
- AttendanceRecomputer
- app-sidebar.tsx
- HrisResourceController
- Illuminate\Database\Eloquent\Builder
- WorkspaceHeader
- Illuminate\Database\Eloquent\Factories\Factory
- Button
- Illuminate\Database\Eloquent\Model
- Inertia\Response
- AttendanceScheduleApiTest.php
- breadcrumbs.tsx
- TestCase
- AuditLog
- cn
- import-attendance-logs.tsx
- Illuminate\Database\Eloquent\Model
- EmployeeOnboardingSchemaTest.php
- EmployeeImportTemplate
- leave-form-preview-dialog.tsx
- @inertiajs/react
- Illuminate\Database\Seeder
- MonthlyAttendanceReportController.php
- 3. User roles and their functions
- dashboard.tsx
- lucide-react
- Symfony\Component\HttpFoundation\Response
- BiometricAttendanceTest.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Illuminate\Http\RedirectResponse
- Department
- DailyPunchController.php
- AuthenticationTest
- Illuminate\Database\Migrations\Migration
- require-dev
- button.tsx
- Employee
- HrisResourceTest.php
- DashboardAnalyticsTest.php
- Employee.php
- HandleInertiaRequests.php
- react
- Department
- devDependencies
- optionalDependencies
- DashboardInsights.php
- index.tsx
- config
- DashboardInsights
- AttendancePunch
- AttendanceLogImportController.php
- Illuminate\Http\Request
- AttendanceRecomputer
- EmployeeSpreadsheetImportTest.php
- Illuminate\Support\Facades\Schema
- Part B — Functional HRIS overview (preserved project scope)
- app-header.tsx
- 3. User roles and their functions
- toggle-group.tsx
- 2025_01_01_000004_create_hris_recruitment_performance_tables.php
- Laravel\Fortify\Features
- logging.php
- 7. Common workflows in the system
- Illuminate\Http\RedirectResponse
- console.php
- HrisResourceController
- welcome.tsx
- 2026_11_23_000001_expand_attendance_punches_for_zkteco.php
- config/app.php
- filesystems.php
- User
- EmployeeProfileReviewTest.php
- AttendanceCorrection
- PasswordResetTest
- 0001_01_01_000002_create_jobs_table.php
- app.blade.php
- Pest.php
- sidebar.tsx
- Illuminate\Foundation\Http\FormRequest
- plantilla-items.tsx
- AttendanceRecomputer.php
- Applicant
- settings.php
- 2026_11_25_000003_widen_employee_identifiers_for_encryption.php
- FortifyServiceProvider
- dialog.tsx
- 2026_11_18_000001_add_workflow_to_attendance_corrections.php
- SecurityTest.php
- MonthlyAttendanceReportTest.php
- AttendanceScheduleSchemaTest.php
- chart.tsx
- DailyPunchController
- 2025_01_01_000004_create_hris_recruitment_performance_tables.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- .validatedPlantillaData
- 2026_11_24_000004_create_attendance_schedule_and_daily_tables.php
- 2026_11_20_000001_add_avatar_to_users.php
- auth.ts
- 2025_01_01_000005_create_hris_system_tables.php
- daily-time-record-preview.tsx
- react
- Architecture Decision Log
- AuthenticationTest
- Payslip
- 2026_11_20_000001_add_avatar_to_users.php
- 2026_11_18_000001_add_workflow_to_attendance_corrections.php
- bootstrap/app.php
- 2026_11_18_000001_add_required_mfa_to_users.php
- 2026_11_18_000003_allow_optional_email_and_password_setup.php
- 2026_11_23_000001_add_commutation_to_leave_applications.php
- employee-profile-review.tsx
- 2026_11_24_000011_allow_pending_employee_passwords.php
- ProfileCard.jsx
- 2026_11_18_000002_allow_missing_attendance_records_in_corrections.php
- Illuminate\Support\Facades\Schema
- HrisEmployeeDirectory.php
- 2026_11_24_000006_add_attendance_import_recompute_summary.php
- SecurityTest.php
- AttendanceLogParser
- 2026_11_18_000004_add_custom_fields_to_employees.php
- 2026_11_19_000001_add_biometric_lock_to_employees.php
- 2026_11_26_000001_add_slot_requests_to_attendance_corrections.php
- 2026_11_25_000003_widen_employee_identifiers_for_encryption.php
- Illuminate\Support\Facades\DB
- 2025_01_01_000006_alter_users_for_hris_relationships.php
- Laravel\Fortify\Features
- my-profile.tsx
- 2026_11_24_000001_add_attendance_punch_machine_user_index.php
- 2026_11_24_000002_add_attendance_import_error_status.php
- 2026_11_25_000004_create_employee_profile_revisions_table.php
- 2026_11_24_000006_add_attendance_import_recompute_summary.php
- 2026_11_24_000007_allow_daily_attendance_without_schedule_source.php
- 2026_12_01_000002_create_employee_privacy_notice_tables.php
- useIsMobile
- attendance-log-import.md
- employee-identifier-encryption.md
- placeholder-pattern.tsx

## God Nodes (most connected - your core abstractions)
1. `cn()` - 152 edges
2. `User` - 124 edges
3. `Employee` - 113 edges
4. `Button()` - 109 edges
5. `react` - 87 edges
6. `@inertiajs/react` - 67 edges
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
- `{closure#7}()` --references--> `AttendancePunch`  [EXTRACTED]
  app/Attendance/Services/AttendanceRecomputer.php → app/Models/AttendancePunch.php

## Import Cycles
- None detected.

## Communities (160 total, 61 thin omitted)

### Community 0 - "web.php"
Cohesion: 0.11
Nodes (5): DashboardController, BiometricLinkController, EmployeeProfileDraftController, LeaveApplicationController, LeaveReviewController

### Community 1 - "security.tsx"
Cohesion: 0.11
Nodes (20): useFeedback(), Heading(), EmptyState(), ManagePasskeys(), Props, ManageTwoFactor(), Props, PasskeyItem() (+12 more)

### Community 2 - "Employee"
Cohesion: 0.08
Nodes (5): {closure#27}(), {closure#39}(), {closure#2}(), Employee, A4. Proposed root/child data model and integrity rules

### Community 3 - "PasswordResetTest.php"
Cohesion: 0.05
Nodes (42): dependencies, aos, class-variance-authority, clsx, cmdk, concurrently, gsap, @hugeicons/core-free-icons (+34 more)

### Community 4 - "app-sidebar.tsx"
Cohesion: 0.16
Nodes (20): AppLogo(), AppSidebar(), mainNavItems, NavFooter(), NavMain(), SidebarContent(), SidebarGroup(), SidebarGroupContent() (+12 more)

### Community 6 - "AttendanceRecomputer"
Cohesion: 0.06
Nodes (30): {closure#2}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+22 more)

### Community 7 - "app-sidebar.tsx"
Cohesion: 0.14
Nodes (18): sonner, AppContent(), Props, AppShell(), Props, SidebarInset(), SidebarProvider(), AppHeaderLayout() (+10 more)

### Community 8 - "HrisResourceController"
Cohesion: 0.17
Nodes (6): {closure#17}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#7}(), HrisResourceController

### Community 9 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.10
Nodes (12): {closure#1}(), {closure#2}(), {closure#15}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}() (+4 more)

### Community 10 - "WorkspaceHeader"
Cohesion: 0.17
Nodes (32): DailyTimeRecordDialog(), PreviewContent(), DeleteUser(), EmployeeAccountStatusAction(), EmployeeCodeReissue(), EmployeeIdentifierReveal(), Confirm, Context (+24 more)

### Community 11 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (15): Applicant, AttendanceRecord, EvaluationPeriod, LeaveType, PayrollPeriod, Vacancy, ApplicantFactory, AttendanceRecordFactory (+7 more)

### Community 12 - "Button"
Cohesion: 0.04
Nodes (13): {closure#1}(), {closure#12}(), LoginActivity, Payroll, PrivacyIncident, PrivacyRequest, {closure#1}(), {closure#3}() (+5 more)

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.14
Nodes (20): AppearanceToggleTab(), Toaster(), Appearance, applyTheme(), getStoredAppearance(), handleSystemThemeChange(), initializeTheme(), isDarkMode() (+12 more)

### Community 14 - "Inertia\Response"
Cohesion: 0.07
Nodes (11): Controller, {closure#3}(), {closure#1}(), {closure#2}(), DailyTimeRecordController, {closure#1}(), ProfileController, SecurityController (+3 more)

### Community 16 - "breadcrumbs.tsx"
Cohesion: 0.47
Nodes (8): Breadcrumbs(), Breadcrumb(), BreadcrumbEllipsis(), BreadcrumbItem(), BreadcrumbLink(), BreadcrumbList(), BreadcrumbPage(), BreadcrumbSeparator()

### Community 17 - "TestCase"
Cohesion: 0.06
Nodes (12): {closure#1}(), PasswordConfirmationTest, RegistrationTest, {closure#1}(), TwoFactorChallengeTest, VerificationNotificationTest, DashboardTest, {closure#2}() (+4 more)

### Community 18 - "AuditLog"
Cohesion: 0.09
Nodes (8): {closure#14}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}(), EmployeeProfileReviewController, EmployeeProfileRevision, {closure#5}()

### Community 19 - "cn"
Cohesion: 0.08
Nodes (42): @radix-ui/react-navigation-menu, DirectoryResults(), CardFooter(), CommandShortcut(), DotPattern(), DotPatternProps, DropdownMenuShortcut(), DropdownMenuSubContent() (+34 more)

### Community 20 - "import-attendance-logs.tsx"
Cohesion: 0.16
Nodes (11): ImportAttendanceLogs(), importSelectedFile(), Page, Paging(), AttendanceImportPreview, BiometricPunchGroup, DailyPunch, DailyPunchRow (+3 more)

### Community 21 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.04
Nodes (25): DepartmentAssignment, {closure#28}(), {closure#6}(), ApplicantDocument, ApplicantEvaluation, DisciplinaryRecord, EmployeeAppointmentChange, EmployeeDependent (+17 more)

### Community 22 - "EmployeeOnboardingSchemaTest.php"
Cohesion: 0.07
Nodes (36): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+28 more)

### Community 23 - "EmployeeImportTemplate"
Cohesion: 0.21
Nodes (3): EmployeeImportController, EmployeeSpreadsheetImport, EmployeeImportTemplate

### Community 24 - "leave-form-preview-dialog.tsx"
Cohesion: 0.12
Nodes (35): AppHeader(), Props, AppSidebarHeader(), Destination, AppearanceToggle(), options, NavUser(), Avatar() (+27 more)

### Community 25 - "@inertiajs/react"
Cohesion: 0.07
Nodes (39): viewLink(), columns, DailyTimeRecordData, DailyTimeRecordPreview(), Choice(), creditRows, FormLine(), LeaveApplicant (+31 more)

### Community 26 - "Illuminate\Database\Seeder"
Cohesion: 0.20
Nodes (5): DatabaseSeeder, DemoDashboardSeeder, DemoPortalAccountSeeder, PlantillaDepartmentSeeder, CHG-0002 - Fixed offices and account setup

### Community 27 - "MonthlyAttendanceReportController.php"
Cohesion: 0.14
Nodes (9): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), MonthlyAttendanceReportController, AttendanceClockInRule (+1 more)

### Community 28 - "3. User roles and their functions"
Cohesion: 0.25
Nodes (8): devDependencies, @babel/core, babel-plugin-react-compiler, @laravel/vite-plugin-wayfinder, @rolldown/plugin-babel, @types/aos, @types/node, vite-plus

### Community 29 - "dashboard.tsx"
Cohesion: 0.07
Nodes (50): AppLogoIcon(), AnnouncementEntry(), DashboardAnnouncement, DashboardAnnouncements(), manilaClock, manilaDateTime, manilaDateTimeOptions, clamp() (+42 more)

### Community 30 - "lucide-react"
Cohesion: 0.09
Nodes (16): @laravel/passkeys, lucide-react, PasskeyVerify(), Props, PasswordInput(), TextLink(), IconProps, Separator() (+8 more)

### Community 31 - "Symfony\Component\HttpFoundation\Response"
Cohesion: 0.11
Nodes (7): {closure#1}(), EmployeeActivationController, {closure#1}(), EmployeeCredentialController, EmployeeActivationSlips, EmployeeActivationCode, HrisPasswordConfirmation

### Community 32 - "BiometricAttendanceTest.php"
Cohesion: 0.10
Nodes (8): {closure#11}(), {closure#13}(), {closure#15}(), {closure#16}(), {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}()

### Community 34 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.10
Nodes (20): aliases, components, hooks, lib, ui, utils, iconLibrary, registries (+12 more)

### Community 35 - "Department"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 36 - "DailyPunchController.php"
Cohesion: 0.11
Nodes (4): {closure#10}(), {closure#16}(), {closure#18}(), {closure#6}()

### Community 38 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (6): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 39 - "require-dev"
Cohesion: 0.10
Nodes (14): @inertiajs/react, withApp(), GridScanIcon(), Props, TwoFactorSetupStep(), TooltipProvider(), CopiedValue, CopyFn (+6 more)

### Community 41 - "button.tsx"
Cohesion: 0.05
Nodes (43): overrides, vite, private, $schema, type, @babel/core, babel-plugin-react-compiler, clsx (+35 more)

### Community 42 - "Employee"
Cohesion: 0.12
Nodes (15): A10. Minimum test and verification matrix, A11. Deployment checklist (copy and complete per release), A12. CI and reviewer guardrail for documentation changes, A13. Open decisions / production blockers — do not guess, A15. Mandatory major-change record template, A16. External references (for validation, not a substitute for municipal sign-off), A1. Document authority, roles, and status, A2. Major-change definition and mandatory Markdown update (+7 more)

### Community 43 - "HrisResourceTest.php"
Cohesion: 0.12
Nodes (15): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, module, moduleResolution (+7 more)

### Community 44 - "DashboardAnalyticsTest.php"
Cohesion: 0.13
Nodes (7): {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#5}(), {closure#7}(), {closure#9}()

### Community 45 - "Employee.php"
Cohesion: 0.25
Nodes (8): optionalDependencies, @laravel/multiplex, lightningcss-linux-x64-gnu, lightningcss-win32-x64-msvc, @rollup/rollup-linux-x64-gnu, @rollup/rollup-win32-x64-msvc, @tailwindcss/oxide-linux-x64-gnu, @tailwindcss/oxide-win32-x64-msvc

### Community 46 - "HandleInertiaRequests.php"
Cohesion: 0.09
Nodes (11): {closure#30}(), PortalController, {closure#10}(), {closure#3}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#9}() (+3 more)

### Community 47 - "react"
Cohesion: 0.09
Nodes (31): input-otp, react, BiometricIdField(), fields, PrivacyNotice, InputError(), PasskeyRegistration(), Props (+23 more)

### Community 48 - "Department"
Cohesion: 0.05
Nodes (11): {closure#14}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#6}(), {closure#7}(), Department, Payslip (+3 more)

### Community 49 - "devDependencies"
Cohesion: 0.22
Nodes (8): PunchClassifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), schedule()

### Community 50 - "optionalDependencies"
Cohesion: 0.14
Nodes (13): 10. Important rules before development, 11. The complete system in one simple view, 1. Main purpose of the system, 4. Suggested dashboard and sidebar structure, 5. What should appear on each dashboard?, 6. How the modules work together, 8. Important system features, 9. Recommended development order (+5 more)

### Community 52 - "index.tsx"
Cohesion: 0.07
Nodes (44): AttendanceDirectory(), AttendanceDirectoryProps, EmployeeAttendance, statuses, statusFor(), AttendanceWorkspaceHeader(), views, PersonAvatar() (+36 more)

### Community 53 - "config"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 54 - "DashboardInsights"
Cohesion: 0.13
Nodes (14): Architecture Decision Log, D-001: Application stack (Laravel + React + Inertia), D-002: PHP 8.4 is the minimum version, D-003: MySQL 8.4 instead of PostgreSQL 16, D-004: RustFS replaces MinIO for local file storage, D-005: The app container does not use `env_file`, D-006: Tests run on in-memory SQLite with forced settings, D-007: Frontend is built on the host, not in Docker (+6 more)

### Community 55 - "AttendancePunch"
Cohesion: 0.24
Nodes (5): {closure#17}(), {closure#19}(), {closure#4}(), {closure#5}(), AttendancePunch

### Community 57 - "Illuminate\Http\Request"
Cohesion: 0.12
Nodes (12): ScheduleController, AccountInvitationController, {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}() (+4 more)

### Community 58 - "AttendanceRecomputer"
Cohesion: 0.26
Nodes (3): {closure#1}(), AttendanceRecomputer, {closure#4}()

### Community 60 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.09
Nodes (6): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 61 - "Part B — Functional HRIS overview (preserved project scope)"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 62 - "app-header.tsx"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 63 - "3. User roles and their functions"
Cohesion: 0.17
Nodes (12): 10. Data Protection Officer (DPO), 11. Auditor / Authorized Audit User, 1. Employee, 2. Department Head / Office Head, 3. HR Officer, 3. User roles and their functions, 4. HRMO Head, 5. Payroll Officer (+4 more)

### Community 64 - "toggle-group.tsx"
Cohesion: 0.20
Nodes (13): class-variance-authority, @radix-ui/react-toggle, @radix-ui/react-toggle-group, AlertError(), Alert(), AlertDescription(), AlertTitle(), alertVariants (+5 more)

### Community 65 - "2025_01_01_000004_create_hris_recruitment_performance_tables.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 67 - "logging.php"
Cohesion: 0.18
Nodes (11): build, networks, volumes, context, dockerfile, image, networks, ports (+3 more)

### Community 68 - "7. Common workflows in the system"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, laravel/sail, mockery/mockery (+3 more)

### Community 70 - "console.php"
Cohesion: 0.18
Nodes (11): 2. Main system modules, A. Employee Management / 201 Files, B. Organization and Plantilla Management, C. Attendance and Daily Time Record (DTR), D. Leave Management, E. Payroll Management, F. Recruitment and Applicant Management, G. Performance Management (+3 more)

### Community 71 - "HrisResourceController"
Cohesion: 0.28
Nodes (7): @hugeicons/core-free-icons, @hugeicons/react, clamp(), FOILS, isDark(), ProfileCard(), THEMES

### Community 72 - "welcome.tsx"
Cohesion: 0.09
Nodes (33): aos, gsap, buildAtlas(), clamp(), CLICK_EFFECTS, compile(), createTarget(), DEFAULT_COLORS (+25 more)

### Community 73 - "2026_11_23_000001_expand_attendance_punches_for_zkteco.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 74 - "config/app.php"
Cohesion: 0.10
Nodes (9): EmployeeIdentifier, AttendanceRecomputeCommand, BootstrapHrmoHead, {closure#1}(), {closure#2}(), EncryptEmployeeIdentifiers, {closure#2}(), AccountInvitationTest (+1 more)

### Community 75 - "filesystems.php"
Cohesion: 0.20
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}()

### Community 76 - "User"
Cohesion: 0.05
Nodes (18): ResetUserPassword, {closure#1}(), User, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+10 more)

### Community 77 - "EmployeeProfileReviewTest.php"
Cohesion: 0.22
Nodes (3): {closure#3}(), {closure#4}(), {closure#6}()

### Community 78 - "AttendanceCorrection"
Cohesion: 0.16
Nodes (7): AttendanceCorrectionController, {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#2}(), AttendanceCorrection

### Community 80 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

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
Cohesion: 0.09
Nodes (8): PasswordValidationRules, ProfileValidationRules, ImportAttendanceLogRequest, UpdateBiometricLinkRequest, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest, TwoFactorAuthenticationRequest

### Community 85 - "plantilla-items.tsx"
Cohesion: 0.11
Nodes (37): @radix-ui/react-slot, DirectoryLayout, directoryLayouts, Field, HrisRow, HrisValue, ResourceDirectory(), Badge() (+29 more)

### Community 86 - "AttendanceRecomputer.php"
Cohesion: 0.12
Nodes (9): AttendanceDaily, BiometricLink, {closure#10}(), {closure#11}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 87 - "Applicant"
Cohesion: 0.25
Nodes (8): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, laravel/wayfinder, php

### Community 88 - "settings.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 91 - "dialog.tsx"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 94 - "MonthlyAttendanceReportTest.php"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 95 - "AttendanceScheduleSchemaTest.php"
Cohesion: 0.15
Nodes (3): EmployeeDirectory, EmployeeScheduleOverride, ScheduleResolver

### Community 96 - "chart.tsx"
Cohesion: 0.20
Nodes (13): recharts, ChartConfig, ChartContainer(), ChartContext, ChartContextProps, ChartLegendContent(), ChartStyle(), ChartTooltipContent() (+5 more)

### Community 98 - "2025_01_01_000004_create_hris_recruitment_performance_tables.php"
Cohesion: 0.53
Nodes (6): healthcheck, interval, retries, test, timeout, healthcheck

### Community 99 - "2025_08_14_170933_add_two_factor_columns_to_users_table.php"
Cohesion: 0.33
Nodes (6): depends_on, image, networks, ports, volumes, nginx

### Community 100 - ".validatedPlantillaData"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 101 - "2026_11_24_000004_create_attendance_schedule_and_daily_tables.php"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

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

### Community 113 - "bootstrap/app.php"
Cohesion: 0.18
Nodes (4): HandleAppearance, {closure#1}(), {closure#2}(), {closure#3}()

### Community 117 - "employee-profile-review.tsx"
Cohesion: 0.31
Nodes (8): AuditEntry, EmployeeProfileReview(), Page, Pagination(), ProfileSettings(), ReviewField(), ReviewRecord, Settings

### Community 120 - "2026_11_18_000002_allow_missing_attendance_records_in_corrections.php"
Cohesion: 0.50
Nodes (4): A14. Change Register — MUST be maintained in THIS file, CHG-0003 - Employee spreadsheet import and department directory, CHG-0004 - Employee import workbook columns, CHG-0005 - Employee account creation workflow

### Community 138 - "AttendanceLogParser"
Cohesion: 0.11
Nodes (7): AttendanceLogParser, {closure#3}(), {closure#4}(), {closure#1}(), {closure#1}(), ImportAttendanceLogJob, AttendanceImport

### Community 147 - "Illuminate\Support\Facades\DB"
Cohesion: 0.03
Nodes (13): {closure#1}(), {closure#1}(), {closure#2}(), {closure#4}(), {closure#1}(), {closure#7}(), {closure#1}(), AuditLog (+5 more)

### Community 150 - "my-profile.tsx"
Cohesion: 0.33
Nodes (5): EmployeeProfileDraft(), ReviewFields, EmployeeProfile, MyProfile(), sections

### Community 159 - "useIsMobile"
Cohesion: 0.70
Nodes (4): getServerSnapshot(), isSmallerThanBreakpoint(), mediaQueryListener(), useIsMobile()

## Knowledge Gaps
- **20 isolated node(s):** `@types/react`, `@types/react-dom`, `concurrently`, `motion`, `react-dom` (+15 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 1063 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **61 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Employee` connect `Employee` to `web.php`, `Illuminate\Http\JsonResponse`, `AttendanceRecomputer`, `HrisResourceController`, `Illuminate\Database\Eloquent\Factories\Factory`, `Button`, `Inertia\Response`, `AttendanceDailyPunchTest.php`, `AttendanceScheduleApiTest.php`, `TestCase`, `AuditLog`, `Illuminate\Support\Facades\DB`, `EmployeeOnboardingSchemaTest.php`, `Illuminate\Database\Eloquent\Model`, `Laravel\Fortify\Features`, `MonthlyAttendanceReportController.php`, `Symfony\Component\HttpFoundation\Response`, `BiometricAttendanceTest.php`, `DailyPunchController.php`, `HrisResourceTest.php`, `Employee`, `DashboardAnalyticsTest.php`, `Department`, `DashboardInsights`, `AttendancePunch`, `AttendanceLogImportController.php`, `AttendanceRecomputer`, `EmployeeSpreadsheetImportTest.php`, `User`, `EmployeeProfileReviewTest.php`, `AttendanceCorrection`, `AttendanceRecomputer.php`, `HrisEmployeeDirectory.php`?**
  _High betweenness centrality (0.076) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `Employee` (e.g. with `D-011: Supported application roles` and `A3. Architecture and Laravel code quality`) actually correct?**
  _`Employee` has 2 INFERRED edges - model-reasoned connections that need verification._
- **What connects `@types/react`, `@types/react-dom`, `concurrently` to the rest of the system?**
  _20 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `web.php` be split into smaller, more focused modules?**
  _Cohesion score 0.11255411255411256 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `web.php`, `Employee`, `AttendanceRecomputer`, `AttendanceLogParser`, `Illuminate\Database\Eloquent\Factories\Factory`, `Button`, `Inertia\Response`, `AttendanceDailyPunchTest.php`, `AttendanceScheduleApiTest.php`, `TestCase`, `AuditLog`, `Illuminate\Support\Facades\DB`, `2026_11_25_000003_widen_employee_identifiers_for_encryption.php`, `Illuminate\Database\Eloquent\Model`, `Laravel\Fortify\Features`, `EmployeeOnboardingSchemaTest.php`, `MonthlyAttendanceReportController.php`, `Symfony\Component\HttpFoundation\Response`, `BiometricAttendanceTest.php`, `HrisResourceTest.php`, `Employee`, `DashboardAnalyticsTest.php`, `HandleInertiaRequests.php`, `Department`, `DashboardInsights.php`, `Illuminate\Http\Request`, `EmployeeSpreadsheetImportTest.php`, `Laravel\Fortify\Features`, `Illuminate\Http\RedirectResponse`, `EmployeeProfileReviewTest.php`, `AttendanceCorrection`, `SecurityTest.php`?**
  _High betweenness centrality (0.073) - this node is a cross-community bridge._
- **Should `security.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11088709677419355 - nodes in this community are weakly interconnected._
- **Why does `Part A — Mandatory production engineering rules` connect `Employee` to `2026_11_18_000002_allow_missing_attendance_records_in_corrections.php`, `optionalDependencies`, `Employee`?**
  _High betweenness centrality (0.025) - this node is a cross-community bridge._