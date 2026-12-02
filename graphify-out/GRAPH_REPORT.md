# Graph Report - LGU_Clarin_HRIS_SYSTEM  (2026-12-02)

## Corpus Check
- 395 files · ~488,767 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 47 file(s) not represented in the graph (top: (none) 30, .css 10, .conf 2)

## Summary
- 2911 nodes · 6979 edges · 162 communities (108 shown, 54 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 94 edges (avg confidence: 0.86)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `d86f5b84`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- auth.ts
- web.php
- Employee
- PasswordResetTest.php
- cn
- plantilla-items.tsx
- Inertia\Testing\AssertableInertia
- app-sidebar.tsx
- AttendanceRecomputer
- EmployeeImportTemplate
- WorkspaceHeader
- Illuminate\Database\Eloquent\Factories\Factory
- Illuminate\Database\Eloquent\Model
- leave-form-preview-dialog.tsx
- AttendancePunch
- @inertiajs/react
- TestCase
- AuditLog
- two-factor-recovery-codes.tsx
- Button
- Illuminate\Database\Eloquent\Model
- Illuminate\Database\Schema\Blueprint
- @inertiajs/react
- leave-form-preview-dialog.tsx
- DailyTimeRecordController.php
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
- manage-two-factor.tsx
- button.tsx
- Employee
- HrisResourceTest.php
- Inertia\Inertia
- Employee.php
- HandleInertiaRequests.php
- AttendanceImport
- ScheduleController.php
- devDependencies
- optionalDependencies
- ProfileUpdateTest
- AttendancePunch
- config
- DashboardInsights
- sidebar.tsx
- profile.tsx
- Illuminate\Http\RedirectResponse
- monthly-attendance-report.tsx
- Laravel\Fortify\Features
- Illuminate\Support\Facades\Schema
- Part B — Functional HRIS overview (preserved project scope)
- app-header.tsx
- 3. User roles and their functions
- AnnouncementTest.php
- EmailVerificationTest
- HrisResourceController
- logging.php
- 7. Common workflows in the system
- Illuminate\Support\Facades\Gate
- console.php
- HrisResourceController
- ImportAttendanceLogJob.php
- 2026_11_23_000001_expand_attendance_punches_for_zkteco.php
- GradientASCII.jsx
- Illuminate\Database\Migrations\Migration
- User
- EmployeeProfileReviewTest.php
- AttendanceRecomputer
- BiometricLink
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
- lucide-react
- dialog.tsx
- AuditLog
- EmployeeAccountDeactivationTest.php
- MonthlyAttendanceReportTest.php
- EmployeeDirectory
- SecurityTest.php
- breadcrumbs.tsx
- 2025_01_01_000004_create_hris_recruitment_performance_tables.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- .validatedPlantillaData
- PasswordResetTest.php
- 2026_11_20_000001_add_avatar_to_users.php
- auth.ts
- 2025_01_01_000005_create_hris_system_tables.php
- daily-time-record-preview.tsx
- react
- Architecture Decision Log
- AuthenticationTest
- Payslip
- bootstrap/app.php
- 2026_11_18_000001_add_workflow_to_attendance_corrections.php
- .store
- 0001_01_01_000002_create_jobs_table.php
- 2026_11_18_000004_add_custom_fields_to_employees.php
- 2026_11_23_000001_add_commutation_to_leave_applications.php
- Department
- 2026_12_02_000001_add_excluded_at_to_attendance_imports.php
- ProfileCard.jsx
- DailyPunchController
- Illuminate\Support\Facades\Schema
- 2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php
- 2026_11_24_000006_add_attendance_import_recompute_summary.php
- EmployeeSpreadsheetImportTest
- employee-profile-review.tsx
- 2025_01_01_000001_create_hris_organization_tables.php
- HrisSessionSecurityTest.php
- useIsMobile
- 2026_11_26_000001_add_slot_requests_to_attendance_corrections.php
- DemoEmployeeImportDirectorySeederTest.php
- A14. Change Register — MUST be maintained in THIS file
- 2026_11_24_000008_add_published_at_to_announcements.php
- 2025_01_01_000006_alter_users_for_hris_relationships.php
- EmployeeSpreadsheetImportTest.php
- 2026_11_24_000008_create_employee_activation_codes_table.php
- 2026_11_24_000001_add_attendance_punch_machine_user_index.php
- 2026_11_24_000002_add_attendance_import_error_status.php
- 2026_11_25_000004_create_employee_profile_revisions_table.php
- 2026_11_24_000006_add_attendance_import_recompute_summary.php
- 2026_12_02_000003_add_acknowledgement_to_attendance_imports.php
- 2026_11_25_000002_create_employee_profile_drafts_table.php
- attendance-log-import.md
- employee-identifier-encryption.md
- 2026_11_18_000006_add_work_calendar.php
- 2026_11_24_000009_create_attendance_biometric_links_table.php

## God Nodes (most connected - your core abstractions)
1. `cn()` - 152 edges
2. `User` - 126 edges
3. `Employee` - 114 edges
4. `Button()` - 111 edges
5. `react` - 87 edges
6. `@inertiajs/react` - 68 edges
7. `TestCase` - 56 edges
8. `Input()` - 55 edges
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

## Communities (162 total, 54 thin omitted)

### Community 0 - "auth.ts"
Cohesion: 0.22
Nodes (9): Auth, Passkey, TwoFactorSecretKey, TwoFactorSetupData, User, InertiaConfig, @inertiajs/core, InputHTMLAttributes (+1 more)

### Community 1 - "web.php"
Cohesion: 0.12
Nodes (4): DashboardController, LeaveReviewController, PortalController, {closure#4}()

### Community 2 - "Employee"
Cohesion: 0.05
Nodes (10): BiometricLinkController, {closure#1}(), {closure#7}(), {closure#12}(), {closure#28}(), {closure#40}(), Employee, {closure#1}() (+2 more)

### Community 3 - "PasswordResetTest.php"
Cohesion: 0.05
Nodes (42): dependencies, aos, class-variance-authority, clsx, cmdk, concurrently, gsap, @hugeicons/core-free-icons (+34 more)

### Community 4 - "cn"
Cohesion: 0.07
Nodes (55): class-variance-authority, @radix-ui/react-navigation-menu, @radix-ui/react-toggle-group, AlertError(), Alert(), AlertDescription(), AlertTitle(), alertVariants (+47 more)

### Community 5 - "plantilla-items.tsx"
Cohesion: 0.12
Nodes (30): @radix-ui/react-slot, DirectoryLayout, directoryLayouts, DirectoryOverview(), Field, HrisRow, HrisValue, ResourceDirectory() (+22 more)

### Community 6 - "Inertia\Testing\AssertableInertia"
Cohesion: 0.06
Nodes (30): {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#5}(), {closure#7}(), {closure#9}(), {closure#3}() (+22 more)

### Community 7 - "app-sidebar.tsx"
Cohesion: 0.15
Nodes (16): withApp(), AppContent(), Props, AppShell(), Props, SidebarInset(), SidebarProvider(), TooltipProvider() (+8 more)

### Community 8 - "AttendanceRecomputer"
Cohesion: 0.23
Nodes (3): AttendanceRecomputer, {closure#4}(), {closure#2}()

### Community 9 - "EmployeeImportTemplate"
Cohesion: 0.18
Nodes (3): EmployeeImportController, EmployeeSpreadsheetImport, EmployeeImportTemplate

### Community 10 - "WorkspaceHeader"
Cohesion: 0.12
Nodes (38): DeleteUser(), EmployeeAccountStatusAction(), EmployeeCodeReissue(), EmployeeIdentifierReveal(), Confirm, Context, CredentialsAcknowledgment(), FeedbackProvider() (+30 more)

### Community 11 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (19): {closure#2}(), Applicant, AttendanceRecord, EvaluationPeriod, LeaveType, PayrollPeriod, Role, Vacancy (+11 more)

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.11
Nodes (24): sonner, AppearanceToggleTab(), Toaster(), Appearance, applyTheme(), getStoredAppearance(), handleSystemThemeChange(), initializeTheme() (+16 more)

### Community 14 - "leave-form-preview-dialog.tsx"
Cohesion: 0.17
Nodes (18): Choice(), creditRows, FormLine(), LeaveApplicant, LeaveDraft, LeaveFormPreview(), LeaveFormPreviewDialog(), leaveReasons (+10 more)

### Community 15 - "AttendancePunch"
Cohesion: 0.21
Nodes (10): {closure#15}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}() (+2 more)

### Community 16 - "@inertiajs/react"
Cohesion: 0.27
Nodes (7): EmployeeProfileDraft(), fields, PrivacyNotice, ReviewFields, EmployeeProfile, MyProfile(), sections

### Community 17 - "TestCase"
Cohesion: 0.06
Nodes (13): AttendanceScheduleSchemaTest, {closure#1}(), PasswordConfirmationTest, RegistrationTest, {closure#1}(), TwoFactorChallengeTest, DashboardTest, {closure#2}() (+5 more)

### Community 18 - "AuditLog"
Cohesion: 0.09
Nodes (9): {closure#12}(), {closure#15}(), {closure#17}(), {closure#18}(), {closure#5}(), {closure#6}(), {closure#7}(), EmployeeProfileReviewController (+1 more)

### Community 19 - "two-factor-recovery-codes.tsx"
Cohesion: 0.25
Nodes (14): AppLogoIcon(), Props, TwoFactorRecoveryCodes(), Card(), CardContent(), CardDescription(), CardFooter(), CardHeader() (+6 more)

### Community 20 - "Button"
Cohesion: 0.09
Nodes (44): AttendanceDirectory(), AttendanceDirectoryProps, EmployeeAttendance, statuses, statusFor(), AttendanceWorkspaceHeader(), viewLink(), views (+36 more)

### Community 21 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.04
Nodes (30): DepartmentAssignment, {closure#27}(), {closure#29}(), {closure#6}(), {closure#10}(), ApplicantDocument, ApplicantEvaluation, AttendanceClockInRule (+22 more)

### Community 22 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (36): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+28 more)

### Community 23 - "@inertiajs/react"
Cohesion: 0.07
Nodes (28): @inertiajs/react, PreviewContent(), columns, DailyTimeRecordData, DailyTimeRecordPreview(), PersonAvatar(), Column, SearchForm() (+20 more)

### Community 24 - "leave-form-preview-dialog.tsx"
Cohesion: 0.11
Nodes (40): AppHeader(), Props, AppSidebarHeader(), Destination, AppearanceToggle(), options, NavUser(), Avatar() (+32 more)

### Community 25 - "DailyTimeRecordController.php"
Cohesion: 0.07
Nodes (11): Controller, {closure#1}(), {closure#7}(), DailyTimeRecordController, {closure#1}(), {closure#2}(), LeaveApplicationController, ProfileController (+3 more)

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
Cohesion: 0.11
Nodes (25): aos, gsap, navigation, PublicHeader(), clamp01(), clampToScroll(), easeBack(), easeOut() (+17 more)

### Community 30 - "lucide-react"
Cohesion: 0.09
Nodes (28): @laravel/passkeys, Heading(), InputError(), EmptyState(), ManagePasskeys(), Props, PasskeyRegistration(), Props (+20 more)

### Community 31 - "EmployeeIdentifier"
Cohesion: 0.10
Nodes (8): EmployeeIdentifier, {closure#1}(), {closure#2}(), EncryptEmployeeIdentifiers, {closure#2}(), AccountInvitationTest, {closure#5}(), {closure#5}()

### Community 32 - "BiometricAttendanceTest.php"
Cohesion: 0.06
Nodes (16): {closure#11}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#17}(), {closure#18}(), {closure#21}(), {closure#22}() (+8 more)

### Community 34 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.10
Nodes (20): aliases, components, hooks, lib, ui, utils, iconLibrary, registries (+12 more)

### Community 35 - "Department"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 37 - "DashboardInsights.php"
Cohesion: 0.11
Nodes (10): {closure#1}(), Payroll, PrivacyIncident, PrivacyRequest, {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}() (+2 more)

### Community 39 - "manage-two-factor.tsx"
Cohesion: 0.13
Nodes (12): input-otp, ManageTwoFactor(), Props, TwoFactorVerificationStep(), InputOTP, InputOTPGroup, InputOTPSeparator, InputOTPSlot (+4 more)

### Community 41 - "button.tsx"
Cohesion: 0.05
Nodes (44): overrides, vite, private, $schema, type, @babel/core, babel-plugin-react-compiler, clsx (+36 more)

### Community 42 - "Employee"
Cohesion: 0.15
Nodes (13): A10. Minimum test and verification matrix, A11. Deployment checklist (copy and complete per release), A12. CI and reviewer guardrail for documentation changes, A13. Open decisions / production blockers — do not guess, A15. Mandatory major-change record template, A16. External references (for validation, not a substitute for municipal sign-off), A1. Document authority, roles, and status, A2. Major-change definition and mandatory Markdown update (+5 more)

### Community 43 - "HrisResourceTest.php"
Cohesion: 0.12
Nodes (15): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, module, moduleResolution (+7 more)

### Community 44 - "Inertia\Inertia"
Cohesion: 0.13
Nodes (6): {closure#1}(), EmployeeCredentialController, EmployeeProfileDraftController, EnsureHrisAccountReady, HandleAppearance, EmployeeActivationSlips

### Community 45 - "Employee.php"
Cohesion: 0.25
Nodes (8): optionalDependencies, @laravel/multiplex, lightningcss-linux-x64-gnu, lightningcss-win32-x64-msvc, @rollup/rollup-linux-x64-gnu, @rollup/rollup-win32-x64-msvc, @tailwindcss/oxide-linux-x64-gnu, @tailwindcss/oxide-win32-x64-msvc

### Community 46 - "HandleInertiaRequests.php"
Cohesion: 0.12
Nodes (8): {closure#31}(), {closure#2}(), {closure#3}(), {closure#7}(), {closure#8}(), {closure#9}(), HandleInertiaRequests, Announcement

### Community 47 - "AttendanceImport"
Cohesion: 0.14
Nodes (5): AttendanceLogParser, {closure#3}(), {closure#4}(), {closure#1}(), AttendanceImport

### Community 48 - "ScheduleController.php"
Cohesion: 0.13
Nodes (5): {closure#1}(), {closure#2}(), ScheduleController, AttendanceScheduleDraft, EmployeeIdentifierRevealController

### Community 49 - "devDependencies"
Cohesion: 0.18
Nodes (8): PunchClassifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), schedule()

### Community 50 - "optionalDependencies"
Cohesion: 0.14
Nodes (13): 10. Important rules before development, 11. The complete system in one simple view, 1. Main purpose of the system, 4. Suggested dashboard and sidebar structure, 5. What should appear on each dashboard?, 6. How the modules work together, 8. Important system features, 9. Recommended development order (+5 more)

### Community 52 - "AttendancePunch"
Cohesion: 0.20
Nodes (5): {closure#17}(), {closure#19}(), {closure#4}(), {closure#5}(), AttendancePunch

### Community 53 - "config"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 54 - "DashboardInsights"
Cohesion: 0.13
Nodes (14): Architecture Decision Log, D-001: Application stack (Laravel + React + Inertia), D-002: PHP 8.4 is the minimum version, D-003: MySQL 8.4 instead of PostgreSQL 16, D-004: RustFS replaces MinIO for local file storage, D-005: The app container does not use `env_file`, D-006: Tests run on in-memory SQLite with forced settings, D-007: Compose uses the production image (+6 more)

### Community 55 - "sidebar.tsx"
Cohesion: 0.12
Nodes (25): AppLogo(), AppSidebar(), mainNavItems, NavFooter(), NavMain(), SidebarContent(), SidebarGroup(), SidebarGroupContent() (+17 more)

### Community 56 - "profile.tsx"
Cohesion: 0.14
Nodes (10): autocomplete, Details, Field, labels, lengths, Profile(), ProfileCard(), ProfileValues (+2 more)

### Community 57 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.08
Nodes (5): GoogleLoginController, AttendanceLogImportController, {closure#3}(), NotificationController, ImportAttendanceLogRequest

### Community 58 - "monthly-attendance-report.tsx"
Cohesion: 0.09
Nodes (20): react, BiometricIdField(), useFeedback(), PasskeyItem(), Props, PlaceholderPatternProps, CopiedValue, CopyFn (+12 more)

### Community 60 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.05
Nodes (12): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}() (+4 more)

### Community 61 - "Part B — Functional HRIS overview (preserved project scope)"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 62 - "app-header.tsx"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 63 - "3. User roles and their functions"
Cohesion: 0.17
Nodes (12): 10. Data Protection Officer (DPO), 11. Auditor / Authorized Audit User, 1. Employee, 2. Department Head / Office Head, 3. HR Officer, 3. User roles and their functions, 4. HRMO Head, 5. Payroll Officer (+4 more)

### Community 66 - "HrisResourceController"
Cohesion: 0.22
Nodes (5): {closure#34}(), {closure#35}(), {closure#36}(), {closure#7}(), HrisResourceController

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

### Community 73 - "2026_11_23_000001_expand_attendance_punches_for_zkteco.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 74 - "GradientASCII.jsx"
Cohesion: 0.22
Nodes (13): buildAtlas(), clamp(), CLICK_EFFECTS, compile(), createTarget(), DEFAULT_COLORS, GradientASCII(), link() (+5 more)

### Community 75 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.07
Nodes (12): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}() (+4 more)

### Community 76 - "User"
Cohesion: 0.05
Nodes (17): ResetUserPassword, AttendanceRecomputeCommand, BootstrapHrmoHead, {closure#1}(), {closure#1}(), User, {closure#1}(), HrisAccountSetup (+9 more)

### Community 77 - "EmployeeProfileReviewTest.php"
Cohesion: 0.15
Nodes (5): {closure#11}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#8}()

### Community 78 - "AttendanceRecomputer"
Cohesion: 0.16
Nodes (7): AttendanceCorrectionController, {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#13}(), AttendanceCorrection

### Community 79 - "BiometricLink"
Cohesion: 0.17
Nodes (4): BiometricLink, {closure#1}(), {closure#2}(), {closure#5}()

### Community 80 - "Illuminate\Http\Request"
Cohesion: 0.11
Nodes (12): AccountInvitationController, {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#5}() (+4 more)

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
Cohesion: 0.06
Nodes (14): PasswordValidationRules, ProfileValidationRules, UpdateBiometricLinkRequest, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest, TwoFactorAuthenticationRequest, AppServiceProvider (+6 more)

### Community 85 - "dashboard.tsx"
Cohesion: 0.08
Nodes (39): recharts, ChartConfig, ChartContainer(), ChartContext, ChartContextProps, ChartLegendContent(), ChartStyle(), ChartTooltipContent() (+31 more)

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

### Community 90 - "lucide-react"
Cohesion: 0.20
Nodes (8): lucide-react, AnnouncementEntry(), DashboardAnnouncement, DashboardAnnouncements(), manilaClock, manilaDateTime, manilaDateTimeOptions, IconProps

### Community 91 - "dialog.tsx"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 92 - "AuditLog"
Cohesion: 0.08
Nodes (10): {closure#1}(), {closure#2}(), {closure#4}(), {closure#9}(), {closure#1}(), AuditLog, LeaveApplication, {closure#2}() (+2 more)

### Community 94 - "MonthlyAttendanceReportTest.php"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 95 - "EmployeeDirectory"
Cohesion: 0.11
Nodes (5): EmployeeDirectory, DepartmentSchedule, EmployeeScheduleOverride, ScheduleResolver, HrisEmployeeDirectory

### Community 96 - "SecurityTest.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), SecurityTest

### Community 97 - "breadcrumbs.tsx"
Cohesion: 0.47
Nodes (8): Breadcrumbs(), Breadcrumb(), BreadcrumbEllipsis(), BreadcrumbItem(), BreadcrumbLink(), BreadcrumbList(), BreadcrumbPage(), BreadcrumbSeparator()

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

### Community 111 - "bootstrap/app.php"
Cohesion: 0.28
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 113 - ".store"
Cohesion: 0.24
Nodes (3): {closure#1}(), EmployeeActivationController, EmployeeActivationCode

### Community 114 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 117 - "Department"
Cohesion: 0.07
Nodes (7): {closure#4}(), {closure#17}(), {closure#3}(), {closure#6}(), {closure#7}(), Department, Payslip

### Community 120 - "DailyPunchController"
Cohesion: 0.23
Nodes (4): {closure#10}(), {closure#18}(), {closure#6}(), DailyPunchController

### Community 123 - "2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php"
Cohesion: 0.20
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}()

### Community 138 - "employee-profile-review.tsx"
Cohesion: 0.31
Nodes (8): AuditEntry, EmployeeProfileReview(), Page, Pagination(), ProfileSettings(), ReviewField(), ReviewRecord, Settings

### Community 140 - "2025_01_01_000001_create_hris_organization_tables.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 141 - "HrisSessionSecurityTest.php"
Cohesion: 0.29
Nodes (4): {closure#2}(), {closure#4}(), {closure#6}(), {closure#7}()

### Community 142 - "useIsMobile"
Cohesion: 0.70
Nodes (4): getServerSnapshot(), isSmallerThanBreakpoint(), mediaQueryListener(), useIsMobile()

### Community 146 - "A14. Change Register — MUST be maintained in THIS file"
Cohesion: 0.50
Nodes (4): A14. Change Register — MUST be maintained in THIS file, CHG-0003 - Employee spreadsheet import and department directory, CHG-0004 - Employee import workbook columns, CHG-0005 - Employee account creation workflow

### Community 149 - "EmployeeSpreadsheetImportTest.php"
Cohesion: 0.06
Nodes (4): {closure#6}(), {closure#7}(), Position, PositionFactory

### Community 165 - "2026_11_18_000006_add_work_calendar.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

## Knowledge Gaps
- **20 isolated node(s):** `@types/react`, `@types/react-dom`, `concurrently`, `motion`, `react-dom` (+15 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 1090 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **54 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Employee` connect `Employee` to `Inertia\Testing\AssertableInertia`, `AttendanceRecomputer`, `EmployeeImportTemplate`, `Illuminate\Database\Eloquent\Factories\Factory`, `Button`, `AttendanceScheduleApiTest.php`, `HrisSessionSecurityTest.php`, `TestCase`, `AuditLog`, `EmployeeSpreadsheetImportTest.php`, `Illuminate\Database\Eloquent\Model`, `DailyTimeRecordController.php`, `MonthlyAttendanceReportController.php`, `EmployeeIdentifier`, `BiometricAttendanceTest.php`, `DailyPunchController.php`, `DashboardInsights.php`, `HrisResourceTest.php`, `Inertia\Inertia`, `ScheduleController.php`, `AttendancePunch`, `DashboardInsights`, `Illuminate\Http\RedirectResponse`, `HrisResourceController`, `User`, `EmployeeProfileReviewTest.php`, `AttendanceRecomputer`, `AttendanceRecomputer.php`, `AuditLog`, `EmployeeAccountDeactivationTest.php`, `EmployeeDirectory`, `Department`, `AttendanceDailyPunchTest.php`?**
  _High betweenness centrality (0.085) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `Employee` (e.g. with `D-011: Supported application roles` and `A3. Architecture and Laravel code quality`) actually correct?**
  _`Employee` has 2 INFERRED edges - model-reasoned connections that need verification._
- **What connects `@types/react`, `@types/react-dom`, `concurrently` to the rest of the system?**
  _20 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `web.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12280701754385964 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `web.php`, `Employee`, `Inertia\Testing\AssertableInertia`, `Illuminate\Database\Eloquent\Factories\Factory`, `Button`, `AttendanceScheduleApiTest.php`, `HrisSessionSecurityTest.php`, `DemoEmployeeImportDirectorySeederTest.php`, `TestCase`, `AuditLog`, `EmployeeSpreadsheetImportTest.php`, `DailyTimeRecordController.php`, `Illuminate\Database\Seeder`, `MonthlyAttendanceReportController.php`, `EmployeeIdentifier`, `BiometricAttendanceTest.php`, `DashboardInsights.php`, `HrisResourceTest.php`, `Inertia\Inertia`, `HandleInertiaRequests.php`, `AttendanceImport`, `ProfileUpdateTest`, `Illuminate\Http\RedirectResponse`, `Laravel\Fortify\Features`, `AnnouncementTest.php`, `EmailVerificationTest`, `ImportAttendanceLogJob.php`, `EmployeeProfileReviewTest.php`, `AttendanceRecomputer`, `Illuminate\Http\Request`, `Illuminate\Foundation\Http\FormRequest`, `AuditLog`, `EmployeeAccountDeactivationTest.php`, `SecurityTest.php`, `PasswordResetTest.php`, `.store`, `Department`, `AttendanceDailyPunchTest.php`?**
  _High betweenness centrality (0.078) - this node is a cross-community bridge._
- **Should `Employee` be split into smaller, more focused modules?**
  _Cohesion score 0.05323653962492438 - nodes in this community are weakly interconnected._
- **Why does `Part A — Mandatory production engineering rules` connect `Employee` to `optionalDependencies`, `Employee`, `User`, `A14. Change Register — MUST be maintained in THIS file`?**
  _High betweenness centrality (0.043) - this node is a cross-community bridge._