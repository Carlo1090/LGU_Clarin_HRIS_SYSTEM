# Graph Report - LGU_Clarin_HRIS_SYSTEM  (2026-12-09)

## Corpus Check
- 428 files · ~156,071 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 37 file(s) not represented in the graph (top: (none) 30, .conf 2, .example 1)

## Summary
- 3039 nodes · 7252 edges · 177 communities (116 shown, 61 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 92 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `f92d8a10`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Http\RedirectResponse
- react
- Illuminate\Database\Eloquent\Relations\HasMany
- dependencies
- HrisEmployeeDirectory.php
- leave-form-preview-dialog.tsx
- Inertia\Testing\AssertableInertia
- cn
- package.json
- Role
- react
- app-sidebar.tsx
- HrisResourceController.php
- use-appearance.tsx
- Illuminate\Database\Eloquent\Relations\BelongsTo
- DashboardAnalyticsTest.php
- BiometricAttendanceTest.php
- TestCase
- web.php
- DemoEmployeeImportDirectorySeederTest.php
- Employee
- AttendanceDailyPunchTest.php
- Illuminate\Database\Schema\Blueprint
- EmployeeSpreadsheetImport.php
- app-sidebar-header.tsx
- Symfony\Component\HttpFoundation\Response
- welcome.tsx
- DashboardInsights.php
- devDependencies
- PortalController.php
- 2025_01_01_000002_create_hris_employee_tables.php
- HrisResourceController
- EmployeeAccountDeactivation
- HrisResourceTest
- components.json
- with
- DailyTimeRecordController.php
- two-factor-recovery-codes.tsx
- chart.tsx
- two-factor-setup-modal.tsx
- AttendanceCorrection
- Part A — Mandatory production engineering rules
- compilerOptions
- Illuminate\Foundation\Http\FormRequest
- optionalDependencies
- HandleInertiaRequests.php
- EmployeeSpreadsheetImport.php
- EmployeeProfileReviewController
- breadcrumbs.tsx
- Part B — Functional HRIS overview (preserved project scope)
- ProfileUpdateTest
- AttendanceLogImportController.php
- scripts
- Architecture Decision Log
- alert.tsx
- Illuminate\Database\Eloquent\Factories\Factory
- EmployeeIdentifier
- Button
- BootstrapHrmoHead.php
- Illuminate\Database\Migrations\Migration
- composer.json
- updates
- 3. User roles and their functions
- scheduled-hr-reminders.tsx
- DailyPunchController.php
- app
- require-dev
- Inertia\Response
- 2. Main system modules
- ProfileCard.jsx
- Illuminate\Database\Eloquent\Factories\HasFactory
- LeaveApplicationOnBehalfTest.php
- User
- 2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php
- PasswordResetTest.php
- EmployeeAccountCreator
- profile.tsx
- DashboardAnalyticsTest.php
- volumes
- db
- rustfs
- @inertiajs/react
- dashboard.tsx
- Department
- require
- Input
- DashboardInsights
- Illuminate\Http\RedirectResponse
- config
- AttendanceRecord
- ScheduleController.php
- scripts
- dashboard-report.ts
- AttendanceLogParser
- 2026_11_18_000001_add_workflow_to_attendance_corrections.php
- healthcheck
- nginx
- 0001_01_01_000000_create_users_table.php
- Role.php
- 7. Common workflows in the system
- collapsible.tsx
- EmployeeOnboardingSchemaTest.php
- services
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- 2026_11_18_000002_allow_missing_attendance_records_in_corrections.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- Illuminate\Support\Facades\DB
- 2026_11_24_000011_allow_pending_employee_passwords.php
- 2026_11_18_000003_allow_optional_email_and_password_setup.php
- AttendancePunch
- TestCase.php
- Illuminate\Support\Facades\Hash
- scheduled-hr-reminders.tsx
- A14. Change Register — MUST be maintained in THIS file
- AGENTS.md
- App\Models\Vacancy
- pnpm-workspace.yaml
- auth.ts
- AttendanceImport
- EmployeeSpreadsheetImportTest
- 2026_11_18_000001_add_workflow_to_attendance_corrections.php
- 2026_11_26_000001_add_slot_requests_to_attendance_corrections.php
- Illuminate\Support\Facades\DB
- 2026_11_24_000011_allow_pending_employee_passwords.php
- Role
- 2026_11_18_000005_add_biometric_attendance_imports.php
- plantilla-items.tsx
- AttendanceRecomputer.php
- .store
- GoogleLoginTest.php
- vite.config.ts
- AttendanceLogParser.php
- TechText
- 2025_01_01_000005_create_hris_system_tables.php
- AccountInvitationTest.php
- EmployeeProfileReviewTest.php
- environment
- UseTwoFactorAuthReturn
- 2026_11_18_000001_add_required_mfa_to_users.php
- AttendanceImport
- EmployeeImportTemplate.php
- BiometricLinkController.php
- 2026_11_26_000001_add_slot_requests_to_attendance_corrections.php
- 2026_12_01_000002_create_employee_privacy_notice_tables.php
- 2026_11_24_000002_add_attendance_import_error_status.php
- layout.tsx
- 2026_11_26_000001_add_slot_requests_to_attendance_corrections.php
- 2024_01_01_000000_create_passkeys_table.php
- Clarin Municipal HRIS — Production Implementation & Governance Guide
- Button
- employee_eligibilities.php

## God Nodes (most connected - your core abstractions)
1. `cn()` - 152 edges
2. `User` - 130 edges
3. `Button()` - 111 edges
4. `react` - 93 edges
5. `@inertiajs/react` - 68 edges
6. `Employee` - 59 edges
7. `Input()` - 57 edges
8. `lucide-react` - 53 edges
9. `InputError()` - 44 edges
10. `Dashboard()` - 41 edges

## Surprising Connections (you probably didn't know these)
- `A3. Architecture and Laravel code quality` --references--> `Employee`  [INFERRED]
  HRIS_PROJECT_SCAN.md → app/Models/Employee.php
- `D-011: Supported application roles` --references--> `Employee`  [INFERRED]
  docs/DECISIONS.md → app/Models/Employee.php
- `CHG-0002 - Fixed offices and account setup` --references--> `DatabaseSeeder`  [INFERRED]
  HRIS_PROJECT_SCAN.md → database/seeders/DatabaseSeeder.php
- `onboardingAccount()` --references--> `User`  [EXTRACTED]
  tests/Feature/TemporaryPasswordTest.php → app/Models/User.php
- `{closure#5}()` --calls--> `PunchClassifier`  [EXTRACTED]
  tests/Unit/PunchClassifierTest.php → app/Attendance/Services/PunchClassifier.php

## Import Cycles
- None detected.

## Communities (177 total, 61 thin omitted)

### Community 0 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.07
Nodes (11): GoogleLoginController, {closure#12}(), {closure#15}(), {closure#17}(), {closure#18}(), {closure#5}(), {closure#6}(), {closure#7}() (+3 more)

### Community 1 - "react"
Cohesion: 0.22
Nodes (3): {closure#35}(), {closure#36}(), HrisResourceController

### Community 2 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.12
Nodes (3): {closure#1}(), {closure#1}(), Employee

### Community 3 - "dependencies"
Cohesion: 0.05
Nodes (42): dependencies, aos, class-variance-authority, clsx, cmdk, concurrently, gsap, @hugeicons/core-free-icons (+34 more)

### Community 4 - "HrisEmployeeDirectory.php"
Cohesion: 0.08
Nodes (44): class-variance-authority, @radix-ui/react-navigation-menu, @radix-ui/react-slot, @radix-ui/react-toggle, @radix-ui/react-toggle-group, DirectoryResults(), Badge(), badgeVariants (+36 more)

### Community 5 - "leave-form-preview-dialog.tsx"
Cohesion: 0.11
Nodes (25): AttendanceDirectoryProps, RecordPageLink, RecordPagination(), DirectoryOverview(), ComboboxInput(), Props, applyEmployeeFieldOverrides(), emptyValue() (+17 more)

### Community 6 - "Inertia\Testing\AssertableInertia"
Cohesion: 0.06
Nodes (16): {closure#11}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#17}(), {closure#18}(), {closure#21}(), {closure#22}() (+8 more)

### Community 7 - "cn"
Cohesion: 0.20
Nodes (12): AppContent(), Props, AppShell(), Props, SidebarInset(), SidebarProvider(), AppHeaderLayout(), AppSidebarLayout() (+4 more)

### Community 8 - "package.json"
Cohesion: 0.15
Nodes (7): AttendanceCorrectionController, {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), AttendanceCorrection

### Community 9 - "Role"
Cohesion: 0.09
Nodes (42): DirectoryLayout, directoryLayouts, Field, HrisRow, HrisValue, ResourceDirectory(), clamp(), falloff() (+34 more)

### Community 10 - "react"
Cohesion: 0.13
Nodes (37): DailyTimeRecordDialog(), PreviewContent(), DeleteUser(), EmployeeAccountStatusAction(), EmployeeIdentifierReveal(), EmployeePasswordReset(), Confirm, Context (+29 more)

### Community 11 - "app-sidebar.tsx"
Cohesion: 0.15
Nodes (22): AppLogo(), AppSidebar(), mainNavItems, NavFooter(), NavMain(), SidebarContent(), SidebarGroup(), SidebarGroupContent() (+14 more)

### Community 12 - "HrisResourceController.php"
Cohesion: 0.06
Nodes (6): {closure#12}(), {closure#29}(), {closure#37}(), {closure#41}(), {closure#6}(), {closure#7}()

### Community 13 - "use-appearance.tsx"
Cohesion: 0.09
Nodes (29): sonner, withApp(), AppearanceToggleTab(), Toaster(), TooltipProvider(), Appearance, applyTheme(), getStoredAppearance() (+21 more)

### Community 14 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.06
Nodes (9): ApplicantEvaluation, EmployeeAppointmentChange, EmployeePrivacyNoticeAcceptance, LeaveCredit, OvertimeCtoRecord, PerformanceCommitment, PerformanceReview, PlantillaItem (+1 more)

### Community 15 - "DashboardAnalyticsTest.php"
Cohesion: 0.13
Nodes (7): {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#5}(), {closure#7}(), {closure#9}()

### Community 16 - "BiometricAttendanceTest.php"
Cohesion: 0.17
Nodes (18): Choice(), creditRows, FormLine(), LeaveApplicant, LeaveDraft, LeaveFormPreview(), LeaveFormPreviewDialog(), leaveReasons (+10 more)

### Community 17 - "TestCase"
Cohesion: 0.07
Nodes (11): AttendanceScheduleSchemaTest, {closure#1}(), PasswordConfirmationTest, RegistrationTest, {closure#1}(), TwoFactorChallengeTest, VerificationNotificationTest, ExampleTest (+3 more)

### Community 18 - "web.php"
Cohesion: 0.07
Nodes (11): Controller, DashboardController, EmployeeProfileDraftController, {closure#1}(), {closure#2}(), LeaveApplicationController, {closure#1}(), LeaveReviewController (+3 more)

### Community 19 - "DemoEmployeeImportDirectorySeederTest.php"
Cohesion: 0.17
Nodes (10): autocomplete, Details, Field, labels, lengths, Profile(), ProfileCard(), ProfileValues (+2 more)

### Community 20 - "Employee"
Cohesion: 0.11
Nodes (20): react, AttendancePunchReview(), AttendanceScheduleBanner(), columns, DailyTimeRecordData, DailyTimeRecordPreview(), timeSlots, PlaceholderPatternProps (+12 more)

### Community 21 - "AttendanceDailyPunchTest.php"
Cohesion: 0.05
Nodes (18): DepartmentAssignment, {closure#28}(), {closure#30}(), ApplicantDocument, AttendanceClockInRule, DisciplinaryRecord, EmployeeDependent, EmployeeDocument (+10 more)

### Community 22 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (36): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#2}() (+28 more)

### Community 23 - "EmployeeSpreadsheetImport.php"
Cohesion: 0.12
Nodes (16): input-otp, GridScanIcon(), Props, TwoFactorSetupStep(), TwoFactorVerificationStep(), InputOTP, InputOTPGroup, InputOTPSeparator (+8 more)

### Community 24 - "app-sidebar-header.tsx"
Cohesion: 0.08
Nodes (48): AnnouncementFeedCard(), AppHeader(), Props, AppSidebarHeader(), Destination, AppearanceToggle(), options, NavUser() (+40 more)

### Community 25 - "Symfony\Component\HttpFoundation\Response"
Cohesion: 0.10
Nodes (8): AccountInvitationController, EmployeeCredentialController, EnsureHrisAccountReady, EnsurePasswordChanged, EnsureProfileApproved, EnsureTwoFactorPolicy, HandleAppearance, EmployeePasswordSlips

### Community 26 - "welcome.tsx"
Cohesion: 0.06
Nodes (19): ExpireIdleHrisSession, HandleInertiaRequests, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#15}(), {closure#16}() (+11 more)

### Community 27 - "DashboardInsights.php"
Cohesion: 0.11
Nodes (11): DailyPunchDisplay, {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), DashboardInsights (+3 more)

### Community 28 - "devDependencies"
Cohesion: 0.25
Nodes (8): devDependencies, @babel/core, babel-plugin-react-compiler, @laravel/vite-plugin-wayfinder, @rolldown/plugin-babel, @types/aos, @types/node, vite-plus

### Community 29 - "PortalController.php"
Cohesion: 0.07
Nodes (7): {closure#15}(), {closure#17}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#6}(), Payslip

### Community 30 - "2025_01_01_000002_create_hris_employee_tables.php"
Cohesion: 0.08
Nodes (29): @laravel/passkeys, Heading(), InputError(), EmptyState(), ManagePasskeys(), Props, ManageTwoFactor(), Props (+21 more)

### Community 31 - "HrisResourceController"
Cohesion: 0.11
Nodes (6): EmployeeIdentifier, {closure#1}(), {closure#2}(), EncryptEmployeeIdentifiers, AccountInvitationTest, {closure#3}()

### Community 32 - "EmployeeAccountDeactivation"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), EmployeeAccountDeactivation

### Community 34 - "components.json"
Cohesion: 0.10
Nodes (20): aliases, components, hooks, lib, ui, utils, iconLibrary, registries (+12 more)

### Community 35 - "with"
Cohesion: 0.09
Nodes (26): runs-on, steps, runs-on, steps, timeout-minutes, jobs, ci, container-smoke (+18 more)

### Community 36 - "DailyTimeRecordController.php"
Cohesion: 0.08
Nodes (6): {closure#11}(), {closure#17}(), {closure#19}(), {closure#3}(), {closure#7}(), DailyPunchController

### Community 37 - "two-factor-recovery-codes.tsx"
Cohesion: 0.07
Nodes (15): {closure#1}(), AttendanceRecord, LeaveApplication, Payroll, PrivacyIncident, PrivacyRequest, {closure#1}(), {closure#2}() (+7 more)

### Community 38 - "chart.tsx"
Cohesion: 0.20
Nodes (13): recharts, ChartConfig, ChartContainer(), ChartContext, ChartContextProps, ChartLegendContent(), ChartStyle(), ChartTooltipContent() (+5 more)

### Community 41 - "AttendanceCorrection"
Cohesion: 0.06
Nodes (35): private, $schema, type, aos, @babel/core, babel-plugin-react-compiler, clsx, cmdk (+27 more)

### Community 42 - "Part A — Mandatory production engineering rules"
Cohesion: 0.12
Nodes (16): A10. Minimum test and verification matrix, A11. Deployment checklist (copy and complete per release), A12. CI and reviewer guardrail for documentation changes, A13. Open decisions / production blockers — do not guess, A15. Mandatory major-change record template, A16. External references (for validation, not a substitute for municipal sign-off), A1. Document authority, roles, and status, A2. Major-change definition and mandatory Markdown update (+8 more)

### Community 43 - "compilerOptions"
Cohesion: 0.12
Nodes (15): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, module, moduleResolution (+7 more)

### Community 44 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.10
Nodes (7): PasswordValidationRules, ProfileValidationRules, ImportAttendanceLogRequest, PasswordUpdateRequest, ProfileDeleteRequest, ProfileUpdateRequest, TwoFactorAuthenticationRequest

### Community 45 - "optionalDependencies"
Cohesion: 0.25
Nodes (8): optionalDependencies, @laravel/multiplex, lightningcss-linux-x64-gnu, lightningcss-win32-x64-msvc, @rollup/rollup-linux-x64-gnu, @rollup/rollup-win32-x64-msvc, @tailwindcss/oxide-linux-x64-gnu, @tailwindcss/oxide-win32-x64-msvc

### Community 46 - "HandleInertiaRequests.php"
Cohesion: 0.08
Nodes (13): {closure#23}(), {closure#32}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#3}(), {closure#5}(), {closure#6}() (+5 more)

### Community 48 - "EmployeeProfileReviewController"
Cohesion: 0.11
Nodes (5): EmployeeDayController, ScheduleController, EmployeeIdentifierRevealController, AuditLog, EmployeeProfileRevision

### Community 49 - "breadcrumbs.tsx"
Cohesion: 0.18
Nodes (8): PunchClassifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), schedule()

### Community 50 - "Part B — Functional HRIS overview (preserved project scope)"
Cohesion: 0.10
Nodes (14): {closure#1}(), {closure#2}(), {closure#16}(), {closure#18}(), {closure#20}(), {closure#4}(), {closure#5}(), {closure#6}() (+6 more)

### Community 52 - "AttendanceLogImportController.php"
Cohesion: 0.12
Nodes (4): {closure#3}(), {closure#9}(), {closure#1}(), {closure#25}()

### Community 53 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 54 - "Architecture Decision Log"
Cohesion: 0.13
Nodes (14): Architecture Decision Log, D-001: Application stack (Laravel + React + Inertia), D-002: PHP 8.4 is the minimum version, D-003: MySQL 8.4 instead of PostgreSQL 16, D-004: RustFS replaces MinIO for local file storage, D-005: The app container does not use `env_file`, D-006: Tests run on in-memory SQLite with forced settings, D-007: Compose uses the production image (+6 more)

### Community 55 - "alert.tsx"
Cohesion: 0.62
Nodes (5): AlertError(), Alert(), AlertDescription(), AlertTitle(), alertVariants

### Community 56 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.06
Nodes (13): {closure#1}(), {closure#3}(), {closure#1}(), {closure#2}(), Department, Position, Vacancy, AttendanceRecordFactory (+5 more)

### Community 57 - "EmployeeIdentifier"
Cohesion: 0.11
Nodes (7): {closure#10}(), {closure#13}(), {closure#16}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#8}()

### Community 58 - "Button"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 59 - "BootstrapHrmoHead.php"
Cohesion: 0.18
Nodes (3): EmployeeImportController, EmployeeSpreadsheetImport, EmployeeImportTemplate

### Community 60 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (7): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}()

### Community 61 - "composer.json"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 62 - "updates"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 63 - "3. User roles and their functions"
Cohesion: 0.17
Nodes (12): 10. Data Protection Officer (DPO), 11. Auditor / Authorized Audit User, 1. Employee, 2. Department Head / Office Head, 3. HR Officer, 3. User roles and their functions, 4. HRMO Head, 5. Payroll Officer (+4 more)

### Community 66 - "DailyPunchController.php"
Cohesion: 0.14
Nodes (8): {closure#4}(), AttendanceDaily, BiometricLink, {closure#10}(), {closure#5}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 67 - "app"
Cohesion: 0.18
Nodes (11): build, networks, volumes, context, dockerfile, image, networks, ports (+3 more)

### Community 68 - "require-dev"
Cohesion: 0.18
Nodes (11): require-dev, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, laravel/sail, mockery/mockery (+3 more)

### Community 69 - "Inertia\Response"
Cohesion: 0.06
Nodes (7): AttendanceLogImportController, {closure#7}(), DailyTimeRecordController, PortalController, ProfileController, SecurityController, TemporaryPasswordController

### Community 70 - "2. Main system modules"
Cohesion: 0.14
Nodes (8): EmployeeDirectory, {closure#2}(), AttendanceRecomputer, {closure#11}(), {closure#12}(), {closure#6}(), AttendanceRecomputeCommand, {closure#2}()

### Community 71 - "ProfileCard.jsx"
Cohesion: 0.28
Nodes (7): @hugeicons/core-free-icons, @hugeicons/react, clamp(), FOILS, isDark(), ProfileCard(), THEMES

### Community 72 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.09
Nodes (7): Applicant, EvaluationPeriod, PayrollPeriod, ApplicantFactory, EvaluationPeriodFactory, PayrollFactory, PayrollPeriodFactory

### Community 73 - "LeaveApplicationOnBehalfTest.php"
Cohesion: 0.20
Nodes (3): LeaveType, LeaveTypeFactory, {closure#2}()

### Community 74 - "User"
Cohesion: 0.07
Nodes (9): {closure#1}(), ResetUserPassword, {closure#1}(), User, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+1 more)

### Community 76 - "PasswordResetTest.php"
Cohesion: 0.11
Nodes (4): BootstrapHrmoHead, {closure#1}(), HrisAccountSetup, PasswordResetTest

### Community 77 - "EmployeeAccountCreator"
Cohesion: 0.21
Nodes (5): {closure#1}(), BiometricLinkVerifier, {closure#1}(), EmployeeAccountCreator, TemporaryPasswordService

### Community 80 - "DashboardAnalyticsTest.php"
Cohesion: 0.22
Nodes (13): buildAtlas(), clamp(), CLICK_EFFECTS, compile(), createTarget(), DEFAULT_COLORS, GradientASCII(), link() (+5 more)

### Community 81 - "volumes"
Cohesion: 0.22
Nodes (8): driver, networks, hris, volumes, mysql_data, redis_data, rustfs_data, vendor_data

### Community 82 - "db"
Cohesion: 0.22
Nodes (9): environment, image, networks, volumes, MYSQL_DATABASE, MYSQL_PASSWORD, MYSQL_ROOT_PASSWORD, MYSQL_USER (+1 more)

### Community 83 - "rustfs"
Cohesion: 0.22
Nodes (9): RUSTFS_ACCESS_KEY, RUSTFS_CONSOLE_ENABLE, RUSTFS_SECRET_KEY, environment, image, networks, ports, volumes (+1 more)

### Community 84 - "@inertiajs/react"
Cohesion: 0.25
Nodes (8): @inertiajs/react, EmployeeProfileDraft(), fields, PrivacyNotice, ReviewFields, EmployeeProfile, MyProfile(), sections

### Community 85 - "dashboard.tsx"
Cohesion: 0.08
Nodes (43): AppLogoIcon(), AnnouncementSlides(), DashboardAnnouncement, DashboardAnnouncements(), format(), ManilaClock(), Props, TwoFactorRecoveryCodes() (+35 more)

### Community 86 - "Department"
Cohesion: 0.18
Nodes (11): 10. Important rules before development, 11. The complete system in one simple view, 1. Main purpose of the system, 4. Suggested dashboard and sidebar structure, 5. What should appear on each dashboard?, 6. How the modules work together, 8. Important system features, 9. Recommended development order (+3 more)

### Community 87 - "require"
Cohesion: 0.25
Nodes (8): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, laravel/wayfinder, php

### Community 88 - "Input"
Cohesion: 0.06
Nodes (46): AttendanceDirectory(), EmployeeAttendance, statuses, statusFor(), AttendanceWorkspaceHeader(), views, BiometricIdField(), PersonAvatar() (+38 more)

### Community 89 - "DashboardInsights"
Cohesion: 0.18
Nodes (11): 2. Main system modules, A. Employee Management / 201 Files, B. Organization and Plantilla Management, C. Attendance and Daily Time Record (DTR), D. Leave Management, E. Payroll Management, F. Recruitment and Applicant Management, G. Performance Management (+3 more)

### Community 90 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 91 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 94 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 95 - "dashboard-report.ts"
Cohesion: 0.16
Nodes (3): DepartmentSchedule, EmployeeScheduleOverride, ScheduleResolver

### Community 96 - "AttendanceLogParser"
Cohesion: 0.38
Nodes (9): gsap, clamp01(), clampToScroll(), easeBack(), easeOut(), glowAt(), paintPiece(), ScrollReveal() (+1 more)

### Community 97 - "2026_11_18_000001_add_workflow_to_attendance_corrections.php"
Cohesion: 0.47
Nodes (8): Breadcrumbs(), Breadcrumb(), BreadcrumbEllipsis(), BreadcrumbItem(), BreadcrumbLink(), BreadcrumbList(), BreadcrumbPage(), BreadcrumbSeparator()

### Community 98 - "healthcheck"
Cohesion: 0.53
Nodes (6): healthcheck, interval, retries, test, timeout, healthcheck

### Community 99 - "nginx"
Cohesion: 0.33
Nodes (6): depends_on, image, networks, ports, volumes, nginx

### Community 101 - "Role.php"
Cohesion: 0.11
Nodes (7): Role, RoleFactory, DatabaseSeeder, DemoEmployeeImportDirectorySeeder, DemoPortalAccountSeeder, PlantillaDepartmentSeeder, DemoEmployeeImportDirectorySeederTest

### Community 102 - "7. Common workflows in the system"
Cohesion: 0.21
Nodes (9): AuditEntry, EmployeeProfileReview(), Page, Pagination(), PendingEmployee, ProfileSettings(), ReviewField(), ReviewRecord (+1 more)

### Community 105 - "EmployeeOnboardingSchemaTest.php"
Cohesion: 0.40
Nodes (5): depends_on, condition, db, redis, condition

### Community 106 - "services"
Cohesion: 0.40
Nodes (5): command, image, networks, volumes, redis

### Community 107 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 108 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 111 - "2026_11_18_000002_allow_missing_attendance_records_in_corrections.php"
Cohesion: 0.31
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}(), onboardingAccount()

### Community 113 - "Illuminate\Support\Facades\DB"
Cohesion: 0.07
Nodes (10): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}() (+2 more)

### Community 114 - "2026_11_24_000011_allow_pending_employee_passwords.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 115 - "2026_11_18_000003_allow_optional_email_and_password_setup.php"
Cohesion: 0.07
Nodes (8): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 117 - "TestCase.php"
Cohesion: 0.06
Nodes (4): AnnouncementTest, AuthenticationTest, DashboardTest, {closure#4}()

### Community 119 - "scheduled-hr-reminders.tsx"
Cohesion: 0.31
Nodes (6): EventCountdown(), calendarLink(), format(), ScheduledHrReminder, ScheduledHrReminders(), ScheduledReminder()

### Community 120 - "A14. Change Register — MUST be maintained in THIS file"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#1}(), ImportAttendanceLogJob, AttendanceImport

### Community 123 - "App\Models\Vacancy"
Cohesion: 0.20
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}()

### Community 138 - "AttendanceImport"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 142 - "Illuminate\Support\Facades\DB"
Cohesion: 0.17
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 145 - "2026_11_18_000005_add_biometric_attendance_imports.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 146 - "plantilla-items.tsx"
Cohesion: 0.28
Nodes (7): Auth, TwoFactorSecretKey, TwoFactorSetupData, InertiaConfig, @inertiajs/core, InputHTMLAttributes, react

### Community 149 - "GoogleLoginTest.php"
Cohesion: 0.11
Nodes (3): {closure#1}(), {closure#2}(), SecurityTest

### Community 150 - "vite.config.ts"
Cohesion: 0.25
Nodes (7): @inertiajs/vite, laravel-vite-plugin, @laravel/vite-plugin-wayfinder, @rolldown/plugin-babel, @tailwindcss/vite, vite-plus, @vitejs/plugin-react

### Community 151 - "AttendanceLogParser.php"
Cohesion: 0.15
Nodes (3): AttendanceLogParser, {closure#3}(), {closure#4}()

### Community 152 - "TechText"
Cohesion: 0.57
Nodes (6): approach(), clamp01(), noise(), signed(), smoothstep(), TechText()

### Community 156 - "EmployeeProfileReviewTest.php"
Cohesion: 0.33
Nodes (6): 7. Common workflows in the system, A. Registering a new employee, B. Filing a leave application, C. Correcting attendance, D. Preparing payroll, E. Recruitment

### Community 157 - "environment"
Cohesion: 0.07
Nodes (30): {closure#2}(), {closure#4}(), {closure#5}(), {closure#10}(), {closure#12}(), {closure#3}(), {closure#4}(), {closure#5}() (+22 more)

### Community 158 - "UseTwoFactorAuthReturn"
Cohesion: 0.40
Nodes (5): A14. Change Register — MUST be maintained in THIS file, CHG-0002 - Fixed offices and account setup, CHG-0003 - Employee spreadsheet import and department directory, CHG-0004 - Employee import workbook columns, CHG-0005 - Employee account creation workflow

### Community 162 - "BiometricLinkController.php"
Cohesion: 0.13
Nodes (3): BiometricLinkController, {closure#7}(), UpdateBiometricLinkRequest

### Community 165 - "2026_11_26_000001_add_slot_requests_to_attendance_corrections.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 181 - "Button"
Cohesion: 0.10
Nodes (18): lucide-react, viewLink(), useFeedback(), PasskeyItem(), Props, navigation, PublicHeader(), TableAction() (+10 more)

## Knowledge Gaps
- **20 isolated node(s):** `@babel/core`, `babel-plugin-react-compiler`, `concurrently`, `@laravel/multiplex`, `lightningcss-linux-x64-gnu` (+15 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 1142 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **61 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Illuminate\Http\RedirectResponse`, `Inertia\Testing\AssertableInertia`, `package.json`, `HrisResourceController.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `DashboardAnalyticsTest.php`, `TestCase`, `web.php`, `GoogleLoginTest.php`, `AttendanceLogParser.php`, `Symfony\Component\HttpFoundation\Response`, `welcome.tsx`, `DashboardInsights.php`, `EmployeeSpreadsheetImportTest`, `PortalController.php`, `environment`, `HrisResourceController`, `EmployeeAccountDeactivation`, `two-factor-recovery-codes.tsx`, `User`, `Illuminate\Foundation\Http\FormRequest`, `HandleInertiaRequests.php`, `EmployeeSpreadsheetImport.php`, `ProfileUpdateTest`, `AttendanceLogImportController.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `EmployeeIdentifier`, `PasswordResetTest`, `scheduled-hr-reminders.tsx`, `Inertia\Response`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `LeaveApplicationOnBehalfTest.php`, `PasswordResetTest.php`, `EmployeeAccountCreator`, `App\Models\Applicant`, `Role.php`, `2026_11_18_000002_allow_missing_attendance_records_in_corrections.php`, `TestCase.php`, `Illuminate\Support\Facades\Hash`, `A14. Change Register — MUST be maintained in THIS file`, `useIsMobile`?**
  _High betweenness centrality (0.062) - this node is a cross-community bridge._
- **What connects `@babel/core`, `babel-plugin-react-compiler`, `concurrently` to the rest of the system?**
  _20 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Illuminate\Http\RedirectResponse` be split into smaller, more focused modules?**
  _Cohesion score 0.06936026936026936 - nodes in this community are weakly interconnected._
- **Why does `Employee` connect `Illuminate\Database\Eloquent\Relations\HasMany` to `Illuminate\Http\RedirectResponse`, `react`, `HrisResourceController.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `web.php`, `AttendanceDailyPunchTest.php`, `AttendanceLogParser.php`, `BiometricLinkController.php`, `two-factor-recovery-codes.tsx`, `Part A — Mandatory production engineering rules`, `EmployeeProfileReviewController`, `breadcrumbs.tsx`, `Architecture Decision Log`, `Illuminate\Database\Eloquent\Factories\Factory`, `DailyPunchController.php`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `LeaveApplicationOnBehalfTest.php`, `EmployeeAccountCreator`, `profile.tsx`, `dashboard-report.ts`?**
  _High betweenness centrality (0.049) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\HasMany` be split into smaller, more focused modules?**
  _Cohesion score 0.11827956989247312 - nodes in this community are weakly interconnected._
- **Why does `Part A — Mandatory production engineering rules` connect `Part A — Mandatory production engineering rules` to `Clarin Municipal HRIS — Production Implementation & Governance Guide`, `UseTwoFactorAuthReturn`?**
  _High betweenness centrality (0.032) - this node is a cross-community bridge._
- **Should `dependencies` be split into smaller, more focused modules?**
  _Cohesion score 0.047619047619047616 - nodes in this community are weakly interconnected._