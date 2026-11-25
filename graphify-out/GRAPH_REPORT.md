# Graph Report - LGU_Clarin_HRIS_SYSTEM  (2026-11-25)

## Corpus Check
- 344 files · ~125,078 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 47 file(s) not represented in the graph (top: (none) 30, .css 10, .conf 2)

## Summary
- 2486 nodes · 5834 edges · 142 communities (95 shown, 47 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 62 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4d9cc687`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Button
- plantilla-items.tsx
- dependencies
- AttendanceDailyPunchTest.php
- Illuminate\Http\Request
- Inertia\Testing\AssertableInertia
- sidebar.tsx
- Illuminate\Http\RedirectResponse
- App\Models\Applicant
- two-factor-setup-modal.tsx
- Illuminate\Database\Eloquent\Factories\Factory
- HrisResourceController.php
- use-appearance.tsx
- Inertia\Response
- DashboardInsights.php
- utils.ts
- TestCase
- app-header.tsx
- Tests\TestCase
- EmployeeSpreadsheetImport.php
- AttendanceLogImportController.php
- Illuminate\Database\Schema\Blueprint
- EmployeeImportTemplate
- profile.tsx
- index.tsx
- App\Http\Controllers\Auth\GoogleLoginController
- MonthlyAttendanceReportController.php
- devDependencies
- dashboard.tsx
- manage-passkeys.tsx
- HrisResourceController
- index.ts
- HrisResourceTest
- components.json
- with
- AttendanceRecomputer
- leave-form-preview-dialog.tsx
- Illuminate\Database\Migrations\Migration
- two-factor-setup-modal.tsx
- AppServiceProvider.php
- package.json
- Part A — Mandatory production engineering rules
- compilerOptions
- Illuminate\Foundation\Http\FormRequest
- optionalDependencies
- HandleInertiaRequests.php
- bootstrap/app.php
- @inertiajs/react
- Part B — Functional HRIS overview (preserved project scope)
- ProfileUpdateTest
- .accountAvatarQuery
- scripts
- Architecture Decision Log
- Position
- PunchClassifier
- BiometricAttendanceTest.php
- monthly-attendance-report.tsx
- PasswordValidationRules
- composer.json
- updates
- 3. User roles and their functions
- EmailVerificationTest
- AttendanceRecomputer.php
- DailyPunchController.php
- services
- require-dev
- 2025_01_01_000004_create_hris_recruitment_performance_tables.php
- 2. Main system modules
- ProfileCard.jsx
- Employee
- DailyTimeRecordController.php
- DailyPunchController
- 2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php
- Laravel\Fortify\Features
- toggle-group.tsx
- auth.ts
- 2026_11_24_000004_create_attendance_schedule_and_daily_tables.php
- EmployeeSpreadsheetImportTest
- volumes
- db
- rustfs
- UserFactory.php
- 2026_11_24_000005_finalize_attendance_schedule_indexes.php
- bootstrap/app.php
- require
- 2026_11_18_000005_add_biometric_attendance_imports.php
- Announcement
- two-factor-recovery-codes.tsx
- config
- 2025_01_01_000001_create_hris_organization_tables.php
- 2026_11_18_000006_add_work_calendar.php
- scripts
- cn
- 2026_11_23_000001_expand_attendance_punches_for_zkteco.php
- HrisEmployeeDirectory.php
- healthcheck
- nginx
- 0001_01_01_000000_create_users_table.php
- 0001_01_01_000002_create_jobs_table.php
- 7. Common workflows in the system
- collapsible.tsx
- PasswordResetTest
- depends_on
- redis
- psr-4
- laravel
- 0001_01_01_000001_create_cache_table.php
- 2026_11_19_000001_add_biometric_lock_to_employees.php
- 2025_08_14_170933_add_two_factor_columns_to_users_table.php
- 2026_11_24_000002_add_attendance_import_error_status.php
- 2026_11_18_000002_allow_missing_attendance_records_in_corrections.php
- 2026_11_18_000003_allow_optional_email_and_password_setup.php
- 2026_11_18_000004_add_custom_fields_to_employees.php
- 2026_11_20_000001_add_avatar_to_users.php
- 2026_11_23_000001_add_commutation_to_leave_applications.php
- 2026_11_24_000001_add_profile_details_to_users.php
- A14. Change Register — MUST be maintained in THIS file
- AGENTS.md
- 2026_11_24_000003_add_reviewed_slots_to_attendance_records.php
- pnpm-workspace.yaml
- placeholder-pattern.tsx
- 2026_11_24_000006_add_attendance_import_recompute_summary.php
- 2026_11_24_000007_allow_daily_attendance_without_schedule_source.php
- 2026_11_24_000008_add_published_at_to_announcements.php
- Clarin Municipal HRIS — Production Implementation & Governance Guide
- attendance-log-import.md

## God Nodes (most connected - your core abstractions)
1. `cn()` - 152 edges
2. `Button()` - 90 edges
3. `react` - 84 edges
4. `User` - 69 edges
5. `@inertiajs/react` - 62 edges
6. `Employee` - 57 edges
7. `lucide-react` - 53 edges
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
- `{closure#35}()` --calls--> `User`  [INFERRED]
  app/Http/Controllers/Hris/HrisResourceController.php → app/Models/User.php
- `{closure#3}()` --references--> `AttendanceCorrection`  [EXTRACTED]
  app/Http/Controllers/Hris/AttendanceCorrectionController.php → app/Models/AttendanceCorrection.php

## Import Cycles
- None detected.

## Communities (142 total, 47 thin omitted)

### Community 0 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (26): {closure#5}(), {closure#29}(), {closure#7}(), ApplicantDocument, ApplicantEvaluation, AttendanceClockInRule, AttendanceCorrection, DisciplinaryRecord (+18 more)

### Community 1 - "Button"
Cohesion: 0.10
Nodes (24): @laravel/passkeys, react, InputError(), Props, PasskeyVerify(), Props, PasswordInput(), Props (+16 more)

### Community 2 - "plantilla-items.tsx"
Cohesion: 0.11
Nodes (37): DirectoryLayout, directoryLayouts, DirectoryOverview(), Field, HrisRow, HrisValue, ResourceDirectory(), Sheet() (+29 more)

### Community 3 - "dependencies"
Cohesion: 0.06
Nodes (35): dependencies, aos@^2.3.4, concurrently@^10.0.3, gsap@^3.15.1, @inertiajs/react@^3.0.0, input-otp@^1.4.2, @laravel/passkeys@^0.2.0, lucide-react@^0.475.0 (+27 more)

### Community 4 - "AttendanceDailyPunchTest.php"
Cohesion: 0.08
Nodes (4): AttendanceDaily, DepartmentSchedule, EmployeeScheduleOverride, {closure#15}()

### Community 5 - "Illuminate\Http\Request"
Cohesion: 0.13
Nodes (10): ScheduleController, AccountInvitationController, {closure#1}(), {closure#10}(), {closure#11}(), {closure#3}(), {closure#4}(), {closure#5}() (+2 more)

### Community 6 - "Inertia\Testing\AssertableInertia"
Cohesion: 0.06
Nodes (22): {closure#11}(), {closure#13}(), {closure#14}(), {closure#3}(), {closure#5}(), {closure#7}(), {closure#9}(), {closure#3}() (+14 more)

### Community 7 - "sidebar.tsx"
Cohesion: 0.11
Nodes (35): AppSidebar(), mainNavItems, DirectoryResults(), NavFooter(), NavMain(), NavUser(), SidebarContent(), SidebarContext (+27 more)

### Community 8 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.10
Nodes (9): Controller, AttendanceCorrectionController, {closure#3}(), {closure#1}(), LeaveReviewController, NotificationController, ProfileController, SecurityController (+1 more)

### Community 10 - "two-factor-setup-modal.tsx"
Cohesion: 0.20
Nodes (23): DailyTimeRecordDialog(), DeleteUser(), Confirm, Context, CredentialsAcknowledgment(), FeedbackProvider(), Checkbox(), Dialog() (+15 more)

### Community 11 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.07
Nodes (13): EvaluationPeriod, LeaveType, PayrollPeriod, Role, DepartmentFactory, EmployeeFactory, EvaluationPeriodFactory, LeaveApplicationFactory (+5 more)

### Community 12 - "HrisResourceController.php"
Cohesion: 0.05
Nodes (11): {closure#22}(), {closure#13}(), {closure#28}(), {closure#34}(), {closure#35}(), {closure#36}(), {closure#37}(), {closure#38}() (+3 more)

### Community 13 - "use-appearance.tsx"
Cohesion: 0.10
Nodes (27): sonner@^2.0.0, sonner, withApp(), AppearanceToggleTab(), Toaster(), TooltipProvider(), Appearance, applyTheme() (+19 more)

### Community 14 - "Inertia\Response"
Cohesion: 0.09
Nodes (6): DashboardController, {closure#1}(), DailyTimeRecordController, {closure#1}(), {closure#2}(), LeaveApplicationController

### Community 15 - "DashboardInsights.php"
Cohesion: 0.07
Nodes (13): LeaveApplication, LoginActivity, Payroll, PrivacyIncident, PrivacyRequest, {closure#2}(), {closure#3}(), {closure#6}() (+5 more)

### Community 16 - "utils.ts"
Cohesion: 0.16
Nodes (12): DotPattern(), DotPatternProps, Separator(), SidebarSeparator(), IsCurrentOrParentUrlFn, IsCurrentUrlFn, useCurrentUrl(), UseCurrentUrlReturn (+4 more)

### Community 17 - "TestCase"
Cohesion: 0.11
Nodes (9): {closure#1}(), PasswordConfirmationTest, RegistrationTest, {closure#1}(), TwoFactorChallengeTest, DashboardTest, ExampleTest, TestCase (+1 more)

### Community 18 - "app-header.tsx"
Cohesion: 0.09
Nodes (43): AppHeader(), Props, AppLogo(), AppSidebarHeader(), Destination, AppearanceToggle(), options, Avatar() (+35 more)

### Community 19 - "Tests\TestCase"
Cohesion: 0.09
Nodes (5): DemoEmployeeImportDirectorySeeder, AnnouncementTest, AttendanceScheduleSchemaTest, DemoEmployeeImportDirectorySeederTest, TrustedProxyHttpsTest

### Community 20 - "EmployeeSpreadsheetImport.php"
Cohesion: 0.06
Nodes (13): {closure#1}(), {closure#1}(), {closure#19}(), {closure#3}(), {closure#6}(), {closure#5}(), {closure#7}(), AuditLog (+5 more)

### Community 21 - "AttendanceLogImportController.php"
Cohesion: 0.07
Nodes (7): {closure#1}(), {closure#1}(), ImportAttendanceLogJob, AttendanceImport, AttendanceLogParser, {closure#2}(), {closure#3}()

### Community 22 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.09
Nodes (28): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+20 more)

### Community 23 - "EmployeeImportTemplate"
Cohesion: 0.16
Nodes (3): EmployeeImportController, EmployeeSpreadsheetImport, EmployeeImportTemplate

### Community 24 - "profile.tsx"
Cohesion: 0.13
Nodes (10): autocomplete, Details, Field, labels, lengths, Profile(), ProfileCard(), ProfileValues (+2 more)

### Community 25 - "index.tsx"
Cohesion: 0.13
Nodes (23): AttendanceDirectory(), AttendanceDirectoryProps, EmployeeAttendance, statuses, statusFor(), useFeedback(), RecordPageLink, RecordPagination() (+15 more)

### Community 27 - "MonthlyAttendanceReportController.php"
Cohesion: 0.15
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), MonthlyAttendanceReportController, DashboardInsights

### Community 28 - "devDependencies"
Cohesion: 0.09
Nodes (23): @inertiajs/vite@^3.0.0, laravel-vite-plugin@^3.0.0, @tailwindcss/vite@^4.1.11, @vitejs/plugin-react@^6.1.1, devDependencies, @babel/core@^8.1.2, babel-plugin-react-compiler@^1.0.0, @laravel/vite-plugin-wayfinder@^0.1.3 (+15 more)

### Community 29 - "dashboard.tsx"
Cohesion: 0.07
Nodes (43): calendarLink(), DashboardAnnouncement, DashboardAnnouncements(), format(), reminders, ScheduledReminder(), ChartConfig, ChartContainer() (+35 more)

### Community 30 - "manage-passkeys.tsx"
Cohesion: 0.18
Nodes (10): lucide-react, Heading(), EmptyState(), ManagePasskeys(), Props, PasskeyItem(), Props, PasskeyRegistration() (+2 more)

### Community 32 - "index.ts"
Cohesion: 0.16
Nodes (13): AppContent(), Props, AppShell(), Props, SidebarInset(), SidebarProvider(), AppHeaderLayout(), AppSidebarLayout() (+5 more)

### Community 34 - "components.json"
Cohesion: 0.10
Nodes (20): aliases, components, hooks, lib, ui, utils, iconLibrary, registries (+12 more)

### Community 35 - "with"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 36 - "AttendanceRecomputer"
Cohesion: 0.13
Nodes (7): EmployeeDirectory, EmployeeDayController, {closure#1}(), AttendanceRecomputer, ScheduleResolver, AttendanceRecomputeCommand, BootstrapHrmoHead

### Community 37 - "leave-form-preview-dialog.tsx"
Cohesion: 0.08
Nodes (34): Choice(), creditRows, FormLine(), LeaveApplicant, LeaveDraft, LeaveFormPreview(), LeaveFormPreviewDialog(), leaveReasons (+26 more)

### Community 38 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (10): {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}() (+2 more)

### Community 39 - "two-factor-setup-modal.tsx"
Cohesion: 0.10
Nodes (21): input-otp, ManageTwoFactor(), Props, GridScanIcon(), Props, TwoFactorSetupModal(), TwoFactorSetupStep(), TwoFactorVerificationStep() (+13 more)

### Community 41 - "package.json"
Cohesion: 0.08
Nodes (25): clsx@^2.1.1, cmdk@^1.1.1, motion@^14.14.0, @radix-ui/react-avatar@^1.1.3, @radix-ui/react-label@^2.1.2, @radix-ui/react-separator@^1.1.2, react-dom@^19.2.0, tailwindcss@^4.0.0 (+17 more)

### Community 42 - "Part A — Mandatory production engineering rules"
Cohesion: 0.12
Nodes (16): A10. Minimum test and verification matrix, A11. Deployment checklist (copy and complete per release), A12. CI and reviewer guardrail for documentation changes, A13. Open decisions / production blockers — do not guess, A15. Mandatory major-change record template, A16. External references (for validation, not a substitute for municipal sign-off), A1. Document authority, roles, and status, A2. Major-change definition and mandatory Markdown update (+8 more)

### Community 43 - "compilerOptions"
Cohesion: 0.12
Nodes (15): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, module, moduleResolution (+7 more)

### Community 44 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.10
Nodes (5): ProfileValidationRules, ImportAttendanceLogRequest, UpdateBiometricLinkRequest, ProfileUpdateRequest, TwoFactorAuthenticationRequest

### Community 45 - "optionalDependencies"
Cohesion: 0.13
Nodes (15): optionalDependencies, @laravel/multiplex@^0.4.1, lightningcss-linux-x64-gnu@^1.29.1, lightningcss-win32-x64-msvc@^1.29.1, @rollup/rollup-linux-x64-gnu@4.9.5, @rollup/rollup-win32-x64-msvc@4.9.5, @tailwindcss/oxide-linux-x64-gnu@^4.0.1, @tailwindcss/oxide-win32-x64-msvc@^4.0.1 (+7 more)

### Community 46 - "HandleInertiaRequests.php"
Cohesion: 0.15
Nodes (4): PortalController, {closure#3}(), {closure#4}(), HandleInertiaRequests

### Community 48 - "@inertiajs/react"
Cohesion: 0.09
Nodes (24): @inertiajs/react, AttendanceWorkspaceHeader(), viewLink(), views, BiometricIdField(), PreviewContent(), columns, DailyTimeRecordData (+16 more)

### Community 50 - "Part B — Functional HRIS overview (preserved project scope)"
Cohesion: 0.18
Nodes (11): 10. Important rules before development, 11. The complete system in one simple view, 1. Main purpose of the system, 4. Suggested dashboard and sidebar structure, 5. What should appear on each dashboard?, 6. How the modules work together, 8. Important system features, 9. Recommended development order (+3 more)

### Community 52 - ".accountAvatarQuery"
Cohesion: 0.22
Nodes (5): {closure#1}(), AttendanceLogImportController, {closure#1}(), {closure#1}(), {closure#5}()

### Community 53 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 54 - "Architecture Decision Log"
Cohesion: 0.15
Nodes (12): Architecture Decision Log, D-001: Application stack (Laravel + React + Inertia), D-002: PHP 8.4 is the minimum version, D-003: MySQL 8.4 instead of PostgreSQL 16, D-004: RustFS replaces MinIO for local file storage, D-005: The app container does not use `env_file`, D-006: Tests run on in-memory SQLite with forced settings, D-007: Frontend is built on the host, not in Docker (+4 more)

### Community 55 - "Position"
Cohesion: 0.12
Nodes (5): {closure#6}(), Position, Vacancy, PositionFactory, VacancyFactory

### Community 56 - "PunchClassifier"
Cohesion: 0.22
Nodes (8): PunchClassifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), schedule()

### Community 57 - "BiometricAttendanceTest.php"
Cohesion: 0.11
Nodes (7): {closure#10}(), {closure#12}(), {closure#16}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#8}()

### Community 58 - "monthly-attendance-report.tsx"
Cohesion: 0.15
Nodes (14): @radix-ui/react-slot, PersonAvatar(), Badge(), badgeVariants, ClockInRule, DailyRecords(), Day, Direction (+6 more)

### Community 60 - "PasswordValidationRules"
Cohesion: 0.19
Nodes (4): ResetUserPassword, PasswordValidationRules, ProfileDeleteRequest, {closure#5}()

### Community 61 - "composer.json"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 62 - "updates"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 63 - "3. User roles and their functions"
Cohesion: 0.17
Nodes (12): 10. Data Protection Officer (DPO), 11. Auditor / Authorized Audit User, 1. Employee, 2. Department Head / Office Head, 3. HR Officer, 3. User roles and their functions, 4. HRMO Head, 5. Payroll Officer (+4 more)

### Community 65 - "AttendanceRecomputer.php"
Cohesion: 0.18
Nodes (5): {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 66 - "DailyPunchController.php"
Cohesion: 0.08
Nodes (15): {closure#14}(), {closure#18}(), {closure#2}(), {closure#20}(), {closure#21}(), {closure#23}(), {closure#25}(), {closure#3}() (+7 more)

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

### Community 72 - "Employee"
Cohesion: 0.05
Nodes (10): BiometricLinkController, {closure#1}(), {closure#2}(), Employee, User, {closure#1}(), {closure#2}(), {closure#3}() (+2 more)

### Community 73 - "DailyTimeRecordController.php"
Cohesion: 0.18
Nodes (4): {closure#2}(), {closure#3}(), AttendanceRecord, AttendanceRecordFactory

### Community 74 - "DailyPunchController"
Cohesion: 0.24
Nodes (3): {closure#10}(), {closure#24}(), DailyPunchController

### Community 75 - "2026_11_18_000002_expand_plantilla_items_for_hrmo_form.php"
Cohesion: 0.20
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}()

### Community 76 - "Laravel\Fortify\Features"
Cohesion: 0.12
Nodes (3): AuthenticationTest, VerificationNotificationTest, SecurityTest

### Community 77 - "toggle-group.tsx"
Cohesion: 0.21
Nodes (11): class-variance-authority@^0.7.1, @radix-ui/react-toggle@^1.1.2, @radix-ui/react-toggle-group@^1.1.2, class-variance-authority, @radix-ui/react-toggle, @radix-ui/react-toggle-group, ToggleGroup(), ToggleGroupContext (+3 more)

### Community 78 - "auth.ts"
Cohesion: 0.22
Nodes (8): Auth, TwoFactorSecretKey, TwoFactorSetupData, User, @inertiajs/core, InertiaConfig, react, InputHTMLAttributes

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

### Community 85 - "2026_11_24_000005_finalize_attendance_schedule_indexes.php"
Cohesion: 0.20
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 86 - "bootstrap/app.php"
Cohesion: 0.28
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 87 - "require"
Cohesion: 0.25
Nodes (8): require, inertiajs/inertia-laravel, laravel/chisel, laravel/fortify, laravel/framework, laravel/tinker, laravel/wayfinder, php

### Community 88 - "2026_11_18_000005_add_biometric_attendance_imports.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 89 - "Announcement"
Cohesion: 0.25
Nodes (3): {closure#31}(), Announcement, {closure#1}()

### Community 90 - "two-factor-recovery-codes.tsx"
Cohesion: 0.05
Nodes (57): AlertError(), AppLogoIcon(), buildAtlas(), clamp(), CLICK_EFFECTS, compile(), createTarget(), DEFAULT_COLORS (+49 more)

### Community 91 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 92 - "2025_01_01_000001_create_hris_organization_tables.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 93 - "2026_11_18_000006_add_work_calendar.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 94 - "scripts"
Cohesion: 0.29
Nodes (7): scripts, build, build:ssr, check, check:fix, dev, types:check

### Community 95 - "cn"
Cohesion: 0.21
Nodes (19): Breadcrumbs(), Breadcrumb(), BreadcrumbEllipsis(), BreadcrumbItem(), BreadcrumbLink(), BreadcrumbList(), BreadcrumbPage(), BreadcrumbSeparator() (+11 more)

### Community 96 - "2026_11_23_000001_expand_attendance_punches_for_zkteco.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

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

### Community 120 - "A14. Change Register — MUST be maintained in THIS file"
Cohesion: 0.40
Nodes (5): A14. Change Register — MUST be maintained in THIS file, CHG-0002 - Fixed offices and account setup, CHG-0003 - Employee spreadsheet import and department directory, CHG-0004 - Employee import workbook columns, CHG-0005 - Employee account creation workflow

## Knowledge Gaps
- **47 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Employee` connect `Employee` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `EmailVerificationTest`, `Inertia\Testing\AssertableInertia`, `Illuminate\Http\RedirectResponse`, `App\Models\Applicant`, `DailyTimeRecordController.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `HrisResourceController.php`, `Part A — Mandatory production engineering rules`, `Inertia\Response`, `DashboardInsights.php`, `EmployeeSpreadsheetImportTest.php`, `EmployeeSpreadsheetImport.php`, `.accountAvatarQuery`, `EmployeeImportTemplate`, `MonthlyAttendanceReportController.php`, `HrisResourceController`?**
  _High betweenness centrality (0.043) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.04078144078144078 - nodes in this community are weakly interconnected._
- **Why does `react` connect `Button` to `plantilla-items.tsx`, `dependencies`, `sidebar.tsx`, `two-factor-setup-modal.tsx`, `use-appearance.tsx`, `utils.ts`, `app-header.tsx`, `profile.tsx`, `index.tsx`, `dashboard.tsx`, `manage-passkeys.tsx`, `index.ts`, `leave-form-preview-dialog.tsx`, `two-factor-setup-modal.tsx`, `package.json`, `@inertiajs/react`, `monthly-attendance-report.tsx`, `ProfileCard.jsx`, `toggle-group.tsx`, `two-factor-recovery-codes.tsx`, `cn`, `placeholder-pattern.tsx`?**
  _High betweenness centrality (0.039) - this node is a cross-community bridge._
- **Should `Button` be split into smaller, more focused modules?**
  _Cohesion score 0.09935710111046171 - nodes in this community are weakly interconnected._
- **Why does `User` connect `Employee` to `EmailVerificationTest`, `Illuminate\Http\Request`, `Inertia\Testing\AssertableInertia`, `Illuminate\Http\RedirectResponse`, `EmployeeSpreadsheetImportTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `Illuminate\Foundation\Http\FormRequest`, `HrisResourceController.php`, `DashboardInsights.php`, `TestCase`, `Laravel\Fortify\Features`, `ProfileUpdateTest`, `EmployeeSpreadsheetImport.php`, `UserFactory.php`, `EmployeeImportTemplate`, `App\Http\Controllers\Auth\GoogleLoginController`, `MonthlyAttendanceReportController.php`, `PasswordValidationRules`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `plantilla-items.tsx` be split into smaller, more focused modules?**
  _Cohesion score 0.10963455149501661 - nodes in this community are weakly interconnected._
- **Should `dependencies` be split into smaller, more focused modules?**
  _Cohesion score 0.05714285714285714 - nodes in this community are weakly interconnected._