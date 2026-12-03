# Graph Report - LGU_Clarin_HRIS_SYSTEM  (2026-12-03)

## Corpus Check
- 412 files · ~149,343 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 37 file(s) not represented in the graph (top: (none) 30, .conf 2, .example 1)

## Summary
- 2972 nodes · 7111 edges · 170 communities (102 shown, 68 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 91 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `0a14f9b6`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Database\Eloquent\Model
- react
- index.tsx
- dependencies
- HrisEmployeeDirectory.php
- leave-form-preview-dialog.tsx
- Inertia\Testing\AssertableInertia
- cn
- package.json
- Role
- react
- LeaveApplication
- HrisResourceController.php
- use-appearance.tsx
- toggle-group.tsx
- DashboardInsights.php
- chart.tsx
- TestCase
- DemoEmployeeImportDirectorySeederTest.php
- Employee
- AttendanceDailyPunchTest.php
- Illuminate\Database\Schema\Blueprint
- EmployeeImportTemplate
- app-sidebar-header.tsx
- AttendanceRecomputer
- welcome.tsx
- DashboardInsights.php
- devDependencies
- dashboard.tsx
- 2025_01_01_000002_create_hris_employee_tables.php
- HrisResourceController
- DashboardAnalyticsTest.php
- HrisResourceTest
- components.json
- with
- AppServiceProvider.php
- @inertiajs/react
- Illuminate\Support\Facades\Schema
- two-factor-setup-modal.tsx
- User
- Department
- Part A — Mandatory production engineering rules
- compilerOptions
- Illuminate\Foundation\Http\FormRequest
- optionalDependencies
- HandleInertiaRequests.php
- settings.php
- EmployeeProfileReviewController
- breadcrumbs.tsx
- Part B — Functional HRIS overview (preserved project scope)
- ProfileUpdateTest
- Button
- scripts
- Architecture Decision Log
- Payslip
- 2026_11_24_000004_create_attendance_schedule_and_daily_tables.php
- AuthenticationTest
- import-attendance-logs.tsx
- Illuminate\Http\RedirectResponse
- composer.json
- updates
- 3. User roles and their functions
- Laravel\Fortify\Features
- scheduled-hr-reminders.tsx
- DailyPunchController.php
- app
- require-dev
- employee-profile-draft.tsx
- 2. Main system modules
- ProfileCard.jsx
- PasswordValidationRules
- 2026_11_23_000001_expand_attendance_punches_for_zkteco.php
- login.tsx
- 2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php
- Illuminate\Support\Facades\DB
- Inertia\Inertia
- EvaluationPeriod
- App\Models\Applicant
- HrisSessionSecurityTest.php
- volumes
- db
- rustfs
- Illuminate\Foundation\Http\FormRequest
- Illuminate\Database\Eloquent\Builder
- Illuminate\Database\Eloquent\Factories\Factory
- require
- 2026_11_18_000005_add_biometric_attendance_imports.php
- .validatedPlantillaData
- Illuminate\Http\RedirectResponse
- config
- AttendanceRecord
- 2026_11_25_000003_widen_employee_identifiers_for_encryption.php
- scripts
- dashboard-report.ts
- AttendanceLogImportController.php
- 2026_11_18_000001_add_workflow_to_attendance_corrections.php
- healthcheck
- nginx
- 0001_01_01_000000_create_users_table.php
- Illuminate\Database\Migrations\Migration
- 7. Common workflows in the system
- collapsible.tsx
- 2025_01_01_000005_create_hris_system_tables.php
- dashboard-announcements.tsx
- services
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- 2026_11_18_000002_allow_missing_attendance_records_in_corrections.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_11_23_000001_expand_attendance_punches_for_zkteco.php
- 2026_11_24_000011_allow_pending_employee_passwords.php
- 2026_11_18_000003_allow_optional_email_and_password_setup.php
- AttendancePunch
- UseTwoFactorAuthReturn
- FortifyServiceProvider
- 2026_11_24_000001_add_profile_details_to_users.php
- A14. Change Register — MUST be maintained in THIS file
- AGENTS.md
- App\Models\Vacancy
- pnpm-workspace.yaml
- useIsMobile
- Illuminate\Validation\Rule
- AttendanceImport
- EmployeeSpreadsheetImportTest
- 2026_11_18_000001_add_workflow_to_attendance_corrections.php
- 2026_11_26_000001_add_slot_requests_to_attendance_corrections.php
- Illuminate\Support\Facades\DB
- 2026_11_24_000011_allow_pending_employee_passwords.php
- Role
- Illuminate\Database\Seeder
- plantilla-items.tsx
- AttendanceRecomputer.php
- EmployeePrivacyNoticeVersion
- 2024_01_01_000000_create_passkeys_table.php
- placeholder-pattern.tsx
- UserFactory.php
- EmailVerificationTest
- 2025_01_01_000005_create_hris_system_tables.php
- EmployeeSpreadsheetImportTest
- EmployeeProfileReviewTest.php
- environment
- UseTwoFactorAuthReturn
- @radix-ui/react-dialog
- 2025_01_01_000006_alter_users_for_hris_relationships.php
- 2026_11_18_000001_add_required_mfa_to_users.php
- 2026_11_24_000001_add_attendance_punch_machine_user_index.php
- 2026_11_26_000001_add_slot_requests_to_attendance_corrections.php
- 2026_12_01_000002_create_employee_privacy_notice_tables.php
- 2026_12_02_000001_add_excluded_at_to_attendance_imports.php
- Props
- App\Models\AttendancePunch
- employee-identifier-encryption.md

## God Nodes (most connected - your core abstractions)
1. `cn()` - 152 edges
2. `User` - 122 edges
3. `Employee` - 109 edges
4. `Button()` - 107 edges
5. `react` - 93 edges
6. `@inertiajs/react` - 68 edges
7. `Input()` - 59 edges
8. `TestCase` - 55 edges
9. `lucide-react` - 53 edges
10. `Dashboard()` - 42 edges

## Surprising Connections (you probably didn't know these)
- `D-011: Supported application roles` --references--> `Employee`  [INFERRED]
  docs/DECISIONS.md → app/Models/Employee.php
- `A3. Architecture and Laravel code quality` --references--> `Employee`  [INFERRED]
  HRIS_PROJECT_SCAN.md → app/Models/Employee.php
- `CHG-0002 - Fixed offices and account setup` --references--> `DatabaseSeeder`  [INFERRED]
  HRIS_PROJECT_SCAN.md → database/seeders/DatabaseSeeder.php
- `{closure#5}()` --calls--> `PunchClassifier`  [EXTRACTED]
  tests/Unit/PunchClassifierTest.php → app/Attendance/Services/PunchClassifier.php
- `{closure#4}()` --references--> `AttendancePunch`  [EXTRACTED]
  app/Http/Controllers/Hris/AttendanceLogImportController.php → app/Models/AttendancePunch.php

## Import Cycles
- None detected.

## Communities (170 total, 68 thin omitted)

### Community 0 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.04
Nodes (28): {closure#6}(), {closure#28}(), {closure#30}(), {closure#10}(), ApplicantDocument, ApplicantEvaluation, AttendanceClockInRule, DisciplinaryRecord (+20 more)

### Community 1 - "react"
Cohesion: 0.08
Nodes (31): react, Heading(), InputError(), EmptyState(), ManagePasskeys(), Props, ManageTwoFactor(), PasskeyRegistration() (+23 more)

### Community 2 - "index.tsx"
Cohesion: 0.07
Nodes (36): lucide-react, AttendanceDirectory(), AttendanceDirectoryProps, EmployeeAttendance, statuses, statusFor(), PersonAvatar(), navigation (+28 more)

### Community 3 - "dependencies"
Cohesion: 0.05
Nodes (37): dependencies, aos@^2.3.4, class-variance-authority@^0.7.1, clsx@^2.1.1, cmdk@^1.1.1, gsap@^3.15.1, @inertiajs/react@^3.0.0, input-otp@^1.4.2 (+29 more)

### Community 5 - "leave-form-preview-dialog.tsx"
Cohesion: 0.16
Nodes (18): Choice(), creditRows, FormLine(), LeaveApplicant, LeaveDraft, LeaveFormPreview(), LeaveFormPreviewDialog(), leaveReasons (+10 more)

### Community 6 - "Inertia\Testing\AssertableInertia"
Cohesion: 0.04
Nodes (41): {closure#11}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#20}(), {closure#21}(), {closure#3}() (+33 more)

### Community 7 - "cn"
Cohesion: 0.08
Nodes (39): DirectoryResults(), Command(), CommandShortcut(), DotPattern(), DotPatternProps, DropdownMenuShortcut(), DropdownMenuSubContent(), DropdownMenuSubTrigger() (+31 more)

### Community 8 - "package.json"
Cohesion: 0.07
Nodes (27): concurrently@^10.0.3, @radix-ui/react-avatar@^1.1.3, @radix-ui/react-checkbox@^1.1.4, @radix-ui/react-dropdown-menu@^2.1.6, @radix-ui/react-slot@^1.2.3, @radix-ui/react-toggle@^1.1.2, react-dom@^19.2.0, recharts@3.8.0 (+19 more)

### Community 9 - "Role"
Cohesion: 0.10
Nodes (3): Role, RoleFactory, {closure#2}()

### Community 10 - "react"
Cohesion: 0.15
Nodes (34): DeleteUser(), EmployeeAccountStatusAction(), EmployeeCodeReissue(), EmployeeIdentifierReveal(), Confirm, Context, CredentialsAcknowledgment(), FeedbackProvider() (+26 more)

### Community 11 - "LeaveApplication"
Cohesion: 0.13
Nodes (6): {closure#1}(), LeaveApplication, LeaveType, {closure#2}(), LeaveApplicationFactory, LeaveTypeFactory

### Community 12 - "HrisResourceController.php"
Cohesion: 0.04
Nodes (8): {closure#12}(), {closure#13}(), {closure#29}(), {closure#41}(), {closure#6}(), {closure#7}(), AttendanceCorrection, PlantillaItem

### Community 13 - "use-appearance.tsx"
Cohesion: 0.10
Nodes (29): sonner@^2.0.0, sonner, withApp(), AppearanceToggleTab(), Toaster(), TooltipProvider(), Appearance, applyTheme() (+21 more)

### Community 14 - "toggle-group.tsx"
Cohesion: 0.24
Nodes (11): class-variance-authority, AlertError(), Alert(), AlertDescription(), AlertTitle(), alertVariants, ToggleGroup(), ToggleGroupContext (+3 more)

### Community 15 - "DashboardInsights.php"
Cohesion: 0.09
Nodes (12): {closure#1}(), Payroll, PrivacyIncident, PrivacyRequest, {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}() (+4 more)

### Community 16 - "chart.tsx"
Cohesion: 0.22
Nodes (12): ChartConfig, ChartContainer(), ChartContext, ChartContextProps, ChartLegendContent(), ChartStyle(), ChartTooltipContent(), getPayloadConfigFromPayload() (+4 more)

### Community 17 - "TestCase"
Cohesion: 0.06
Nodes (11): AccountInvitationTest, {closure#1}(), PasswordConfirmationTest, RegistrationTest, {closure#1}(), TwoFactorChallengeTest, DashboardTest, ExampleTest (+3 more)

### Community 20 - "Employee"
Cohesion: 0.05
Nodes (10): BiometricLinkController, {closure#1}(), {closure#7}(), {closure#6}(), EmployeeSpreadsheetImport, Employee, BiometricLinkVerifier, {closure#1}() (+2 more)

### Community 22 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (30): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#2}() (+22 more)

### Community 25 - "AttendanceRecomputer"
Cohesion: 0.08
Nodes (10): EmployeeDirectory, EmployeeScheduleOverride, AttendanceRecomputer, ScheduleResolver, AttendanceCorrectionController, {closure#2}(), {closure#3}(), {closure#4}() (+2 more)

### Community 26 - "welcome.tsx"
Cohesion: 0.10
Nodes (30): buildAtlas(), clamp(), CLICK_EFFECTS, compile(), createTarget(), DEFAULT_COLORS, GradientASCII(), link() (+22 more)

### Community 27 - "DashboardInsights.php"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), MonthlyAttendanceReportController (+1 more)

### Community 28 - "devDependencies"
Cohesion: 0.09
Nodes (23): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @tailwindcss/vite@^4.1.11, @vitejs/plugin-react@^6.1.1, devDependencies, @babel/core@^8.1.2, babel-plugin-react-compiler@^1.0.0, @laravel/vite-plugin-wayfinder@^0.1.3 (+15 more)

### Community 29 - "dashboard.tsx"
Cohesion: 0.09
Nodes (38): AppLogoIcon(), clamp(), falloff(), SHAPES, SpotlightCard(), THEMES, Props, TwoFactorRecoveryCodes() (+30 more)

### Community 30 - "2025_01_01_000002_create_hris_employee_tables.php"
Cohesion: 0.17
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 32 - "DashboardAnalyticsTest.php"
Cohesion: 0.22
Nodes (11): AppContent(), Props, AppShell(), Props, SidebarInset(), SidebarProvider(), AppHeaderLayout(), AppSidebarLayout() (+3 more)

### Community 34 - "components.json"
Cohesion: 0.10
Nodes (20): aliases, components, hooks, lib, ui, utils, iconLibrary, registries (+12 more)

### Community 35 - "with"
Cohesion: 0.09
Nodes (25): runs-on, steps, runs-on, steps, timeout-minutes, jobs, ci, container-smoke (+17 more)

### Community 36 - "AppServiceProvider.php"
Cohesion: 0.22
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 37 - "@inertiajs/react"
Cohesion: 0.13
Nodes (17): @inertiajs/react, PreviewContent(), columns, DailyTimeRecordData, DailyTimeRecordPreview(), useTableSearch(), DailyTimeRecord(), ClockInRule (+9 more)

### Community 38 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.08
Nodes (7): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 39 - "two-factor-setup-modal.tsx"
Cohesion: 0.10
Nodes (16): input-otp, Props, GridScanIcon(), TwoFactorSetupStep(), TwoFactorVerificationStep(), InputOTP, InputOTPGroup, InputOTPSeparator (+8 more)

### Community 40 - "User"
Cohesion: 0.06
Nodes (9): {closure#1}(), EmployeeActivationController, EmployeeActivationCode, User, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+1 more)

### Community 41 - "Department"
Cohesion: 0.13
Nodes (4): {closure#14}(), {closure#17}(), Department, DepartmentFactory

### Community 42 - "Part A — Mandatory production engineering rules"
Cohesion: 0.12
Nodes (16): A10. Minimum test and verification matrix, A11. Deployment checklist (copy and complete per release), A12. CI and reviewer guardrail for documentation changes, A13. Open decisions / production blockers — do not guess, A15. Mandatory major-change record template, A16. External references (for validation, not a substitute for municipal sign-off), A1. Document authority, roles, and status, A2. Major-change definition and mandatory Markdown update (+8 more)

### Community 43 - "compilerOptions"
Cohesion: 0.12
Nodes (15): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, module, moduleResolution (+7 more)

### Community 44 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.16
Nodes (4): ImportAttendanceLogRequest, UpdateBiometricLinkRequest, ProfileDeleteRequest, TwoFactorAuthenticationRequest

### Community 45 - "optionalDependencies"
Cohesion: 0.13
Nodes (15): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+7 more)

### Community 46 - "HandleInertiaRequests.php"
Cohesion: 0.10
Nodes (10): {closure#23}(), {closure#32}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#9}() (+2 more)

### Community 48 - "EmployeeProfileReviewController"
Cohesion: 0.10
Nodes (11): EmployeeIdentifier, {closure#1}(), {closure#2}(), EncryptEmployeeIdentifiers, {closure#15}(), {closure#5}(), {closure#7}(), EmployeeProfileReviewController (+3 more)

### Community 49 - "breadcrumbs.tsx"
Cohesion: 0.44
Nodes (8): Breadcrumbs(), Breadcrumb(), BreadcrumbEllipsis(), BreadcrumbItem(), BreadcrumbLink(), BreadcrumbList(), BreadcrumbPage(), BreadcrumbSeparator()

### Community 50 - "Part B — Functional HRIS overview (preserved project scope)"
Cohesion: 0.14
Nodes (13): 10. Important rules before development, 11. The complete system in one simple view, 1. Main purpose of the system, 4. Suggested dashboard and sidebar structure, 5. What should appear on each dashboard?, 6. How the modules work together, 8. Important system features, 9. Recommended development order (+5 more)

### Community 52 - "Button"
Cohesion: 0.09
Nodes (32): AttendanceWorkspaceHeader(), viewLink(), views, DailyTimeRecordDialog(), Button(), buttonVariants, WorkspaceHeader(), attendanceStatusLabel() (+24 more)

### Community 53 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 54 - "Architecture Decision Log"
Cohesion: 0.13
Nodes (14): Architecture Decision Log, D-001: Application stack (Laravel + React + Inertia), D-002: PHP 8.4 is the minimum version, D-003: MySQL 8.4 instead of PostgreSQL 16, D-004: RustFS replaces MinIO for local file storage, D-005: The app container does not use `env_file`, D-006: Tests run on in-memory SQLite with forced settings, D-007: Compose uses the production image (+6 more)

### Community 56 - "2026_11_24_000004_create_attendance_schedule_and_daily_tables.php"
Cohesion: 0.29
Nodes (8): PunchClassifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), schedule()

### Community 58 - "import-attendance-logs.tsx"
Cohesion: 0.09
Nodes (16): BiometricIdField(), useFeedback(), PasskeyItem(), Props, ImportAttendanceLogs(), importSelectedFile(), Page, Paging() (+8 more)

### Community 60 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.14
Nodes (5): {closure#1}(), {closure#2}(), ScheduleController, AttendanceScheduleDraft, EmployeeIdentifierRevealController

### Community 61 - "composer.json"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 62 - "updates"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 63 - "3. User roles and their functions"
Cohesion: 0.17
Nodes (12): 10. Data Protection Officer (DPO), 11. Auditor / Authorized Audit User, 1. Employee, 2. Department Head / Office Head, 3. HR Officer, 3. User roles and their functions, 4. HRMO Head, 5. Payroll Officer (+4 more)

### Community 64 - "Laravel\Fortify\Features"
Cohesion: 0.06
Nodes (5): PasswordResetTest, VerificationNotificationTest, {closure#1}(), {closure#2}(), SecurityTest

### Community 65 - "scheduled-hr-reminders.tsx"
Cohesion: 0.13
Nodes (14): EventCountdown(), calendarLink(), format(), ScheduledHrReminder, ScheduledHrReminders(), ScheduledReminder(), Auth, TwoFactorSecretKey (+6 more)

### Community 66 - "DailyPunchController.php"
Cohesion: 0.11
Nodes (3): {closure#10}(), {closure#18}(), {closure#6}()

### Community 67 - "app"
Cohesion: 0.17
Nodes (12): build, depends_on, env_file, networks, volumes, context, dockerfile, condition (+4 more)

### Community 68 - "require-dev"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, laravel/sail, mockery/mockery (+3 more)

### Community 69 - "employee-profile-draft.tsx"
Cohesion: 0.27
Nodes (7): EmployeeProfileDraft(), fields, PrivacyNotice, ReviewFields, EmployeeProfile, MyProfile(), sections

### Community 70 - "2. Main system modules"
Cohesion: 0.18
Nodes (11): 2. Main system modules, A. Employee Management / 201 Files, B. Organization and Plantilla Management, C. Attendance and Daily Time Record (DTR), D. Leave Management, E. Payroll Management, F. Recruitment and Applicant Management, G. Performance Management (+3 more)

### Community 71 - "ProfileCard.jsx"
Cohesion: 0.22
Nodes (9): @hugeicons/core-free-icons@^4.4.0, @hugeicons/react@^1.1.10, @hugeicons/core-free-icons, @hugeicons/react, clamp(), FOILS, isDark(), ProfileCard() (+1 more)

### Community 73 - "2026_11_23_000001_expand_attendance_punches_for_zkteco.php"
Cohesion: 0.11
Nodes (37): AnnouncementFeedCard(), AppHeader(), Props, AppSidebarHeader(), Destination, AppearanceToggle(), options, NavUser() (+29 more)

### Community 74 - "login.tsx"
Cohesion: 0.09
Nodes (15): @laravel/passkeys, PasskeyVerify(), Props, Props, TextLink(), Checkbox(), Separator(), Spinner() (+7 more)

### Community 75 - "2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php"
Cohesion: 0.20
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}()

### Community 76 - "Illuminate\Support\Facades\DB"
Cohesion: 0.04
Nodes (13): AttendanceRecomputeCommand, BootstrapHrmoHead, {closure#1}(), {closure#2}(), {closure#4}(), {closure#1}(), {closure#9}(), {closure#3}() (+5 more)

### Community 77 - "Inertia\Inertia"
Cohesion: 0.07
Nodes (19): {closure#1}(), EmployeeCredentialController, EmployeeImportController, EmployeeProfileDraftController, EnsureHrisAccountReady, ExpireIdleHrisSession, HandleAppearance, EmployeeActivationSlips (+11 more)

### Community 79 - "App\Models\Applicant"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 80 - "HrisSessionSecurityTest.php"
Cohesion: 0.29
Nodes (4): {closure#2}(), {closure#4}(), {closure#6}(), {closure#7}()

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
Cohesion: 0.13
Nodes (24): AppLogo(), AppSidebar(), mainNavItems, NavFooter(), NavMain(), SidebarContent(), SidebarGroup(), SidebarGroupContent() (+16 more)

### Community 85 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.15
Nodes (12): {closure#1}(), {closure#2}(), {closure#15}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}() (+4 more)

### Community 86 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (15): DepartmentAssignment, {closure#16}(), {closure#7}(), Applicant, AttendanceRecord, PayrollPeriod, Position, Vacancy (+7 more)

### Community 87 - "require"
Cohesion: 0.25
Nodes (8): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, laravel/wayfinder, php

### Community 88 - "2026_11_18_000005_add_biometric_attendance_imports.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 90 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.04
Nodes (19): GoogleLoginController, Controller, DashboardController, AccountInvitationController, AttendanceLogImportController, {closure#1}(), {closure#2}(), {closure#7}() (+11 more)

### Community 91 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 92 - "AttendanceRecord"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 94 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 95 - "dashboard-report.ts"
Cohesion: 0.18
Nodes (14): exceljs@^4.4.0, exceljs, addChart(), addTable(), colors, downloadDashboardReport(), formatHeader(), ReportRow (+6 more)

### Community 96 - "AttendanceLogImportController.php"
Cohesion: 0.06
Nodes (10): AttendanceLogParser, {closure#3}(), {closure#4}(), {closure#1}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#1}() (+2 more)

### Community 98 - "healthcheck"
Cohesion: 0.53
Nodes (6): healthcheck, interval, retries, test, timeout, healthcheck

### Community 99 - "nginx"
Cohesion: 0.33
Nodes (6): depends_on, image, networks, ports, volumes, nginx

### Community 100 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 101 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (7): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 102 - "7. Common workflows in the system"
Cohesion: 0.33
Nodes (6): 7. Common workflows in the system, A. Registering a new employee, B. Filing a leave application, C. Correcting attendance, D. Preparing payroll, E. Recruitment

### Community 104 - "2025_01_01_000005_create_hris_system_tables.php"
Cohesion: 0.50
Nodes (4): A14. Change Register — MUST be maintained in THIS file, CHG-0003 - Employee spreadsheet import and department directory, CHG-0004 - Employee import workbook columns, CHG-0005 - Employee account creation workflow

### Community 105 - "dashboard-announcements.tsx"
Cohesion: 0.53
Nodes (5): AnnouncementSlides(), DashboardAnnouncement, DashboardAnnouncements(), format(), ManilaClock()

### Community 106 - "services"
Cohesion: 0.20
Nodes (10): image, networks, ports, command, image, networks, volumes, services (+2 more)

### Community 107 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 108 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 113 - "2026_11_23_000001_expand_attendance_punches_for_zkteco.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 116 - "AttendancePunch"
Cohesion: 0.22
Nodes (4): {closure#6}(), {closure#7}(), {closure#8}(), AttendancePunch

### Community 119 - "2026_11_24_000001_add_profile_details_to_users.php"
Cohesion: 0.28
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 126 - "useIsMobile"
Cohesion: 0.70
Nodes (4): getServerSnapshot(), isSmallerThanBreakpoint(), mediaQueryListener(), useIsMobile()

### Community 138 - "AttendanceImport"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 145 - "Illuminate\Database\Seeder"
Cohesion: 0.24
Nodes (4): DatabaseSeeder, DemoPortalAccountSeeder, PlantillaDepartmentSeeder, CHG-0002 - Fixed offices and account setup

### Community 146 - "plantilla-items.tsx"
Cohesion: 0.11
Nodes (37): DirectoryLayout, directoryLayouts, DirectoryOverview(), Field, HrisRow, HrisValue, ResourceDirectory(), Badge() (+29 more)

### Community 147 - "AttendanceRecomputer.php"
Cohesion: 0.13
Nodes (8): {closure#4}(), AttendanceDaily, BiometricLink, {closure#10}(), {closure#11}(), {closure#12}(), {closure#5}(), {closure#9}()

### Community 153 - "2025_01_01_000005_create_hris_system_tables.php"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 156 - "EmployeeProfileReviewTest.php"
Cohesion: 0.22
Nodes (3): {closure#3}(), {closure#4}(), {closure#6}()

### Community 157 - "environment"
Cohesion: 0.25
Nodes (8): environment, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME, REDIS_HOST

### Community 172 - "App\Models\AttendancePunch"
Cohesion: 0.39
Nodes (4): {closure#17}(), {closure#19}(), {closure#4}(), {closure#5}()

## Knowledge Gaps
- **68 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Employee` connect `Employee` to `Illuminate\Database\Eloquent\Model`, `HrisEmployeeDirectory.php`, `Inertia\Testing\AssertableInertia`, `Role`, `LeaveApplication`, `HrisResourceController.php`, `DashboardInsights.php`, `TestCase`, `EmployeeProfileReviewController.php`, `AttendanceRecomputer.php`, `AttendanceDailyPunchTest.php`, `AttendanceRecomputer`, `DashboardInsights.php`, `EmployeeProfileReviewTest.php`, `HrisResourceController`, `User`, `Part A — Mandatory production engineering rules`, `EmployeeProfileReviewController`, `Architecture Decision Log`, `BootstrapHrmoHead.php`, `Illuminate\Http\RedirectResponse`, `Illuminate\Support\Facades\DB`, `Inertia\Inertia`, `HrisSessionSecurityTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `.validatedPlantillaData`, `Illuminate\Http\RedirectResponse`, `AttendanceLogImportController.php`?**
  _High betweenness centrality (0.077) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Model` be split into smaller, more focused modules?**
  _Cohesion score 0.03807390817469205 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Illuminate\Database\Eloquent\Model`, `Inertia\Testing\AssertableInertia`, `Role`, `HrisResourceController.php`, `DashboardInsights.php`, `TestCase`, `EmployeeProfileReviewController.php`, `DemoEmployeeImportDirectorySeederTest.php`, `Employee`, `AttendanceDailyPunchTest.php`, `app-sidebar-header.tsx`, `AttendanceRecomputer`, `EmailVerificationTest`, `DashboardInsights.php`, `EmployeeProfileReviewTest.php`, `AppServiceProvider.php`, `HandleInertiaRequests.php`, `ProfileUpdateTest`, `AuthenticationTest`, `BootstrapHrmoHead.php`, `Laravel\Fortify\Features`, `PasswordValidationRules`, `Illuminate\Support\Facades\DB`, `Inertia\Inertia`, `HrisSessionSecurityTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `Illuminate\Http\RedirectResponse`, `AttendanceLogImportController.php`?**
  _High betweenness centrality (0.065) - this node is a cross-community bridge._
- **Should `react` be split into smaller, more focused modules?**
  _Cohesion score 0.0764423076923077 - nodes in this community are weakly interconnected._
- **Why does `react` connect `react` to `index.tsx`, `dependencies`, `leave-form-preview-dialog.tsx`, `cn`, `package.json`, `react`, `use-appearance.tsx`, `toggle-group.tsx`, `chart.tsx`, `plantilla-items.tsx`, `placeholder-pattern.tsx`, `welcome.tsx`, `dashboard.tsx`, `DashboardAnalyticsTest.php`, `@inertiajs/react`, `two-factor-setup-modal.tsx`, `breadcrumbs.tsx`, `Button`, `import-attendance-logs.tsx`, `scheduled-hr-reminders.tsx`, `employee-profile-draft.tsx`, `ProfileCard.jsx`, `2026_11_23_000001_expand_attendance_punches_for_zkteco.php`, `login.tsx`, `Illuminate\Foundation\Http\FormRequest`, `dashboard-announcements.tsx`, `useIsMobile`?**
  _High betweenness centrality (0.020) - this node is a cross-community bridge._
- **Should `index.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.07164404223227752 - nodes in this community are weakly interconnected._
- **Should `dependencies` be split into smaller, more focused modules?**
  _Cohesion score 0.05405405405405406 - nodes in this community are weakly interconnected._