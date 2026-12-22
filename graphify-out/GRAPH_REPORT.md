# Graph Report - preventive-maintenance-services-system  (2026-12-22)

## Corpus Check
- 316 files · ~95,699 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 18, .example 1, .neon 1)

## Summary
- 2360 nodes · 4909 edges · 253 communities (81 shown, 172 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 385 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ccebdb1a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- UnregisteredDeviceForm
- scripts
- Edit
- package.json
- Illuminate\Database\Schema\Blueprint
- datetime-picker.js
- RefreshFromImsTest.php
- Illuminate\Database\Eloquent\Builder
- FortifyServiceProvider.php
- ChecklistFieldSource
- Illuminate\Http\Client\Request
- require
- require-dev
- ColumnSortingTest.php
- ImsDeviceSyncTest.php
- Running an Agent Team
- Unreleased
- ChecklistResponseType
- profile.blade.php
- RegistrationSendApiTest.php
- header.blade.php
- partials.head
- card.blade.php
- simple.blade.php
- split.blade.php
- appearance.blade.php
- security.blade.php
- ImsDocumentStatus
- App\Enums\MaintenanceFrequency
- composer.json
- config
- psr-4
- laravel
- Illuminate\Database\Eloquent\Collection
- PasswordValidationRules
- MaintenanceScheduleTest.php
- App\Services\Documents\ChecklistDocument
- App\Livewire\Forms\MaintenanceLogForm
- RegistrationOutbox
- Show
- Devices
- Illuminate\Support\Collection
- Index
- RegistrationStatus
- Breadcrumbs
- SendRegistrationRequestsTest.php
- Carbon\CarbonImmutable
- DocumentSettingsTest.php
- DocumentBuilderTest.php
- create.blade.php
- MaintenanceWorkflowTest.php
- Devices/Index.php
- maintenance-logs/edit.blade.php
- ChecklistDocumentTest.php
- checklist-templates/show.blade.php
- items-table.blade.php
- equipment-types/index.blade.php
- ims-item-mappings/index.blade.php
- MaintenanceActionType
- ChecklistTemplates
- RegistrationOutboxTest.php
- DocumentTemplateForm.php
- ShowTest.php
- ComputerChecklistLogTest.php
- App\Livewire\Concerns\ExportsTables
- AdministrativeAreaServiceTest.php
- templateWithLogo
- Devices/DevicesTest.php
- ChecklistTemplateItemForm
- App\Livewire\ChecklistTemplates\Show
- Illuminate\Database\Migrations\Migration
- Illuminate\Database\Eloquent\Factories\Factory
- App\Models\EquipmentTypes
- Models/DevicesTest.php
- .sections
- bootstrap/app.php
- devices/index.blade.php
- clearTypeOverride
- 2026_11_26_143822_create_telescope_entries_table.php
- RegistrationRequestsFactory
- TablePdf.php
- TableWorkbook
- 0001_01_01_000001_create_cache_table.php
- 2026_12_18_040008_add_external_ref_and_reason_to_registration_requests_table.php
- 2026_12_18_040356_add_is_admin_to_users_table.php
- App\Livewire\ChecklistTemplates\Show
- Livewire\Form
- ImsClient
- Illuminate\Support\Facades\Schema
- Index
- Illuminate\Database\Eloquent\Relations\HasMany
- ImsItemMappings/Index.php
- App\Models\User
- App\Services\RegistrationOutbox
- ImsSyncTimerTest.php
- Index
- IssueApiToken.php
- Illuminate\Support\Carbon
- ChecklistDocumentAbuseTest.php
- SubmitRegistrationRequest
- AppServiceProvider.php
- 2026_12_22_112251_create_personal_access_tokens_table.php
- 2026_12_22_134040_create_checklist_template_fields_table.php
- refresh
- PendingReasonPreset
- FortifyServiceProvider
- Illuminate\Support\Facades\Gate
- DatabaseSeederTest.php
- ProfileValidationRules
- MaintenanceWorkListTest.php
- ExportsTables
- MaintenanceSchedule
- 2026_12_22_134047_add_section_columns_to_checklist_template_items_table.php
- Edit
- Index
- RecordUnregisteredLocationTest.php
- 2026_12_18_033313_create_registration_requests_table.php
- document-settings/index.blade.php
- 2026_12_22_134042_create_maintenance_log_fields_table.php
- App\Livewire\ChecklistTemplates\FieldEdit
- TelescopeServiceProvider.php
- ImsItemMappingsTest.php
- web.php
- ChecklistAnswer
- Database\Seeders\ComputerMaintenanceChecklistSeeder
- MaintenanceLogs
- document-settings/edit.blade.php
- ExportColumnType
- Show
- CancelMaintenanceTest.php
- MaintenanceKind
- ChecklistTemplatesFactory
- App\Http\Middleware\LimitFailedApiAuthentication
- 2026_12_18_033309_create_checklist_template_items_table.php
- ComponentsTest.php
- Logout.php
- Index
- Tests\TestCase
- computer-maintenance-checklist.blade.php
- 2026_12_22_134045_add_document_columns_to_checklist_templates_table.php
- App\Models\MaintenanceLogs
- 2026_12_22_134051_add_position_to_users_table.php
- 2026_12_22_161935_add_cancellation_to_maintenance_logs_table.php
- 2026_12_22_134035_create_document_templates_table.php
- MaintenanceLogStatus
- AppServiceProvider
- Livewire\Component
- MaintenanceFrequency
- 2026_12_18_033311_create_maintenance_log_items_table.php
- 2026_12_22_134038_create_checklist_template_sections_table.php
- Illuminate\Console\Scheduling\Event
- .logoDataUri
- 2026_12_18_033305_create_ims_item_type_mappings_table.php

## God Nodes (most connected - your core abstractions)
1. `Devices` - 57 edges
2. `ChecklistTemplates` - 52 edges
3. `startDraft()` - 47 edges
4. `MaintenanceLogs` - 42 edges
5. `MaintenanceFrequency` - 34 edges
6. `desktopWithComputerChecklist()` - 33 edges
7. `MaintenanceLogForm` - 32 edges
8. `RegistrationOutbox` - 29 edges
9. `Show` - 28 edges
10. `seededComputerChecklist()` - 26 edges

## Surprising Connections (you probably didn't know these)
- `{closure#4}()` --calls--> `SubmitRegistrationRequest`  [INFERRED]
  tests/Feature/Api/SendRegistrationRequestsTest.php → app/Jobs/SubmitRegistrationRequest.php
- `{closure#19}()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/ColumnSortingTest.php → app/Enums/MaintenanceFrequency.php
- `sortPage()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/ColumnSortingTest.php → app/Enums/MaintenanceFrequency.php
- `{closure#8}()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/MaintenanceLogs/MaintenanceLogsTest.php → app/Enums/MaintenanceFrequency.php
- `{closure#10}()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Services/MaintenanceScheduleTest.php → app/Enums/MaintenanceFrequency.php

## Import Cycles
- None detected.

## Communities (253 total, 172 thin omitted)

### Community 1 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 2 - "Edit"
Cohesion: 0.14
Nodes (3): Edit, DocumentTemplateForm, DocumentTemplates

### Community 3 - "package.json"
Cohesion: 0.08
Nodes (33): dependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.7, @tailwindcss/vite@^4.1.11, vite@npm:@voidzero-dev/vite-plus-core@8.4.0, vite-plus@1.9.0, devDependencies (+25 more)

### Community 4 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.16
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}()

### Community 5 - "datetime-picker.js"
Cohesion: 0.08
Nodes (28): register(), arcPath(), barPath(), chart(), DATE_KEYS, formatter(), linePath(), num() (+20 more)

### Community 6 - "RefreshFromImsTest.php"
Cohesion: 0.20
Nodes (18): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#17}(), {closure#18}() (+10 more)

### Community 7 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.14
Nodes (21): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#10}() (+13 more)

### Community 8 - "FortifyServiceProvider.php"
Cohesion: 0.22
Nodes (3): {closure#5}(), {closure#6}(), {closure#3}()

### Community 9 - "ChecklistFieldSource"
Cohesion: 0.17
Nodes (6): ChecklistFieldSource, DeviceModel, DeviceSerial, FinishedAt, StartedAt, Text

### Community 10 - "Illuminate\Http\Client\Request"
Cohesion: 0.12
Nodes (9): {closure#3}(), {closure#3}(), {closure#4}(), {closure#11}(), {closure#9}(), {closure#15}(), {closure#17}(), {closure#18}() (+1 more)

### Community 11 - "require"
Cohesion: 0.14
Nodes (14): require, barryvdh/laravel-dompdf, laravel/chisel, laravel/fortify, laravel/framework, laravel/sanctum, laravel/telescope, laravel/tinker (+6 more)

### Community 12 - "require-dev"
Cohesion: 0.15
Nodes (13): require-dev, fakerphp/faker, fruitcake/laravel-debugbar, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint (+5 more)

### Community 13 - "ColumnSortingTest.php"
Cohesion: 0.15
Nodes (11): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#23}(), {closure#4}(), {closure#9}() (+3 more)

### Community 14 - "ImsDeviceSyncTest.php"
Cohesion: 0.14
Nodes (20): {closure#10}(), {closure#12}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+12 more)

### Community 15 - "Running an Agent Team"
Cohesion: 0.22
Nodes (8): Driving the team, Enable it, Limitations, Onboarding, Playbook, Running an Agent Team, Team, subagent or neither?, Team Tips

### Community 16 - "Unreleased"
Cohesion: 0.33
Nodes (5): Added, Changed, Changelog, Fixed, Unreleased

### Community 18 - "ChecklistResponseType"
Cohesion: 0.10
Nodes (14): ChecklistResponseType, ComponentStatus, Number, PassFail, TaskDone, Text, YesNo, {closure#8}() (+6 more)

### Community 22 - "RegistrationSendApiTest.php"
Cohesion: 0.22
Nodes (17): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+9 more)

### Community 63 - "ImsDocumentStatus"
Cohesion: 0.16
Nodes (8): ImsDocumentStatus, Active, Disposed, Draft, Renewed, Returned, Transferred, DevicesFactory

### Community 65 - "App\Enums\MaintenanceFrequency"
Cohesion: 0.16
Nodes (8): {closure#2}(), {closure#3}(), {closure#3}(), {closure#4}(), {closure#20}(), {closure#21}(), {closure#22}(), {closure#5}()

### Community 66 - "composer.json"
Cohesion: 0.17
Nodes (11): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, prefer-stable (+3 more)

### Community 67 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 68 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 69 - "laravel"
Cohesion: 0.40
Nodes (5): extra, laravel, post-create-project, dont-discover, installer

### Community 101 - "MaintenanceScheduleTest.php"
Cohesion: 0.19
Nodes (20): {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#19}(), {closure#20}() (+12 more)

### Community 102 - "App\Services\Documents\ChecklistDocument"
Cohesion: 0.14
Nodes (6): {closure#9}(), {closure#1}(), {closure#12}(), {closure#4}(), {closure#5}(), {closure#7}()

### Community 103 - "App\Livewire\Forms\MaintenanceLogForm"
Cohesion: 0.09
Nodes (8): ChecklistTemplateFields, ChecklistTemplateSections, ImsItemTypeMappings, MaintenanceLogFields, MaintenanceLogItems, {closure#2}(), RegistrationRequests, {closure#16}()

### Community 108 - "Devices"
Cohesion: 0.06
Nodes (11): MaintenanceBlocker, InactiveType, NeedsClassification, NoChecklist, NotActive, {closure#7}(), {closure#1}(), Devices (+3 more)

### Community 109 - "Illuminate\Support\Collection"
Cohesion: 0.14
Nodes (4): AdministrativeAreaService, {closure#3}(), {closure#5}(), {closure#6}()

### Community 110 - "Index"
Cohesion: 0.12
Nodes (8): MaintenanceWorkFilter, All, DueSoon, InProgress, NeverServiced, Overdue, Pending, Index

### Community 111 - "RegistrationStatus"
Cohesion: 0.14
Nodes (7): RegistrationStatus, Failed, Linked, NotRequired, Pending, Rejected, Submitted

### Community 112 - "Breadcrumbs"
Cohesion: 0.24
Nodes (3): Breadcrumbs, {closure#2}(), {closure#4}()

### Community 113 - "SendRegistrationRequestsTest.php"
Cohesion: 0.26
Nodes (14): callSend(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+6 more)

### Community 114 - "Carbon\CarbonImmutable"
Cohesion: 0.13
Nodes (3): SyncImsCommand, {closure#2}(), ImsDeviceSync

### Community 115 - "DocumentSettingsTest.php"
Cohesion: 0.08
Nodes (19): {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}(), {closure#25}(), {closure#26}() (+11 more)

### Community 116 - "DocumentBuilderTest.php"
Cohesion: 0.14
Nodes (17): {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+9 more)

### Community 118 - "MaintenanceWorkflowTest.php"
Cohesion: 0.12
Nodes (17): {closure#10}(), {closure#12}(), {closure#14}(), {closure#15}(), {closure#17}(), {closure#21}(), {closure#23}(), {closure#24}() (+9 more)

### Community 119 - "Devices/Index.php"
Cohesion: 0.19
Nodes (8): DeviceSource, Ims, Unregistered, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}()

### Community 122 - "ChecklistDocumentTest.php"
Cohesion: 0.19
Nodes (14): {closure#11}(), {closure#13}(), {closure#14}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+6 more)

### Community 124 - "checklist-templates/show.blade.php"
Cohesion: 0.12
Nodes (14): activate, checklist-templates.edit, checklist-templates.field-edit, checklist-templates.item-edit, checklist-templates.section-edit, deactivate, livewire.checklist-templates.items-table, moveFieldDown (+6 more)

### Community 128 - "equipment-types/index.blade.php"
Cohesion: 0.50
Nodes (3): equipment-types.edit, sort, toggleActive

### Community 130 - "ims-item-mappings/index.blade.php"
Cohesion: 0.50
Nodes (3): ims-item-mappings.edit, devices.refresh-from-ims, sort

### Community 131 - "MaintenanceActionType"
Cohesion: 0.12
Nodes (9): MaintenanceActionType, Cleaned, Escalated, Other, PartReplaced, Repaired, SoftwareUpdated, MaintenanceActions (+1 more)

### Community 134 - "RegistrationOutboxTest.php"
Cohesion: 0.18
Nodes (14): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#19}(), {closure#2}(), {closure#4}() (+6 more)

### Community 136 - "ShowTest.php"
Cohesion: 0.35
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}(), itemLabels() (+1 more)

### Community 137 - "ComputerChecklistLogTest.php"
Cohesion: 0.13
Nodes (38): {closure#5}(), {closure#2}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+30 more)

### Community 139 - "AdministrativeAreaServiceTest.php"
Cohesion: 0.18
Nodes (12): {closure#7}(), areaNamesInNewRequest(), {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#4}(), {closure#5}() (+4 more)

### Community 140 - "templateWithLogo"
Cohesion: 0.29
Nodes (11): {closure#20}(), {closure#21}(), {closure#24}(), {closure#28}(), {closure#29}(), {closure#34}(), {closure#6}(), {closure#7}() (+3 more)

### Community 142 - "Devices/DevicesTest.php"
Cohesion: 0.09
Nodes (12): DeviceStatusFilter, Due, Loggable, NeedsClassification, ReadOnly, {closure#4}(), {closure#1}(), {closure#2}() (+4 more)

### Community 146 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 147 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.10
Nodes (9): PrintColumn, Left, Right, ChecklistTemplateFieldsFactory, ChecklistTemplateSectionsFactory, DocumentTemplatesFactory, ImsItemTypeMappingsFactory, MaintenanceLogFieldsFactory (+1 more)

### Community 152 - ".sections"
Cohesion: 0.29
Nodes (4): {closure#2}(), {closure#10}(), {closure#3}(), {closure#34}()

### Community 153 - "bootstrap/app.php"
Cohesion: 0.21
Nodes (3): {closure#1}(), {closure#2}(), {closure#4}()

### Community 154 - "devices/index.blade.php"
Cohesion: 0.29
Nodes (5): clearFilters, devices.record-unregistered, devices.refresh-from-ims, sort, sort

### Community 157 - "2026_11_26_143822_create_telescope_entries_table.php"
Cohesion: 0.38
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), down(), getConnection(), up()

### Community 158 - "RegistrationRequestsFactory"
Cohesion: 0.10
Nodes (8): DeviceCondition, NeedsRepair, Serviceable, Unserviceable, {closure#1}(), MaintenanceLogsFactory, RegistrationRequestsFactory, UserFactory

### Community 159 - "TablePdf.php"
Cohesion: 0.20
Nodes (3): {closure#2}(), TablePdf, PdfLimits

### Community 165 - "App\Livewire\ChecklistTemplates\Show"
Cohesion: 0.17
Nodes (6): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#9}()

### Community 166 - "Livewire\Form"
Cohesion: 0.16
Nodes (3): SectionEdit, {closure#1}(), ChecklistTemplateSectionForm

### Community 179 - "ImsSyncTimerTest.php"
Cohesion: 0.22
Nodes (10): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#9}(), hourlySyncWouldRun() (+2 more)

### Community 181 - "IssueApiToken.php"
Cohesion: 0.14
Nodes (6): IssueApiToken, RefreshDueDatesCommand, RegistrationsCommand, RevokeApiToken, ApiAbility, SendRegistrationRequests

### Community 183 - "Illuminate\Support\Carbon"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#3}(), {closure#1}(), {closure#3}()

### Community 184 - "ChecklistDocumentAbuseTest.php"
Cohesion: 0.07
Nodes (8): checklistState(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#35}(), {closure#43}(), {closure#5}(), ownAndForeignChecklist()

### Community 186 - "AppServiceProvider.php"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 190 - "PendingReasonPreset"
Cohesion: 0.13
Nodes (10): PendingReasonPreset, AwaitingParts, CustodianUnavailable, InUse, NeedsRepair, NoPower, NotLocated, NoUtilities (+2 more)

### Community 194 - "DatabaseSeederTest.php"
Cohesion: 0.12
Nodes (3): DatabaseSeeder, DemoDataSeeder, EquipmentTypesSeeder

### Community 196 - "MaintenanceWorkListTest.php"
Cohesion: 0.30
Nodes (9): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), listedDevice(), listedNames() (+1 more)

### Community 202 - "RecordUnregisteredLocationTest.php"
Cohesion: 0.33
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#8}(), filledUnregisteredModal()

### Community 207 - "TelescopeServiceProvider.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 208 - "ImsItemMappingsTest.php"
Cohesion: 0.36
Nodes (6): {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), fakeImsItems()

### Community 210 - "ChecklistAnswer"
Cohesion: 0.12
Nodes (12): ChecklistAnswer, Done, Fail, Functional, NeedsReplacement, No, NonFunctional, NotApplicable (+4 more)

### Community 211 - "Database\Seeders\ComputerMaintenanceChecklistSeeder"
Cohesion: 0.22
Nodes (4): DocumentBody, ComputerMaintenanceLegacy, {closure#1}(), ComputerMaintenanceChecklistSeeder

### Community 212 - "MaintenanceLogs"
Cohesion: 0.09
Nodes (9): ChecklistTemplateDocumentController, MaintenanceLogDocumentController, {closure#1}(), MaintenanceLogs, ChecklistDocument, {closure#2}(), {closure#3}(), {closure#5}() (+1 more)

### Community 214 - "ExportColumnType"
Cohesion: 0.18
Nodes (8): ExportColumnType, Date, DateTime, Decimal, Integer, Money, SignedInteger, Text

### Community 219 - "CancelMaintenanceTest.php"
Cohesion: 0.28
Nodes (3): cancellableDevice(), {closure#6}(), {closure#7}()

### Community 220 - "MaintenanceKind"
Cohesion: 0.29
Nodes (5): MaintenanceKind, FollowUp, Scheduled, {closure#18}(), {closure#21}()

### Community 225 - "ComponentsTest.php"
Cohesion: 0.29
Nodes (3): {closure#1}(), {closure#2}(), PickerTestPage

### Community 238 - "App\Models\MaintenanceLogs"
Cohesion: 0.05
Nodes (35): {closure#1}(), ValidatesAdministrativeArea, {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+27 more)

### Community 243 - "MaintenanceLogStatus"
Cohesion: 0.15
Nodes (13): MaintenanceLogStatus, Cancelled, Completed, Draft, Pending, {closure#13}(), {closure#22}(), {closure#2}() (+5 more)

### Community 247 - "MaintenanceFrequency"
Cohesion: 0.16
Nodes (8): MaintenanceFrequency, Annual, Monthly, Quarterly, SemiAnnual, EquipmentTypesFactory, {closure#12}(), {closure#2}()

### Community 251 - ".logoDataUri"
Cohesion: 0.67
Nodes (3): {closure#2}(), {closure#8}(), defaultLogoDataUri()

## Knowledge Gaps
- **132 isolated node(s):** `addAction`, `removeAction`, `Annual`, `Monthly`, `Quarterly` (+127 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 868 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **172 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Devices` connect `Devices` to `UnregisteredDeviceForm`, `MaintenanceSchedule`, `Illuminate\Database\Eloquent\Builder`, `Edit`, `Index`, `App\Livewire\Forms\MaintenanceLogForm`, `RegistrationOutbox`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ImsItemMappings/Index.php`, `App\Models\MaintenanceLogs`, `RegistrationStatus`, `ChecklistFieldSource`, `App\Services\RegistrationOutbox`, `Carbon\CarbonImmutable`, `Models/DevicesTest.php`, `Devices/Index.php`?**
  _High betweenness centrality (0.042) - this node is a cross-community bridge._
- **What connects `addAction`, `removeAction`, `Annual` to the rest of the system?**
  _132 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Edit` be split into smaller, more focused modules?**
  _Cohesion score 0.14333333333333334 - nodes in this community are weakly interconnected._
- **Why does `User` connect `App\Models\User` to `DatabaseSeederTest.php`, `PasswordValidationRules`, `Livewire\Form`, `App\Livewire\Forms\MaintenanceLogForm`, `Livewire\Livewire`, `TelescopeServiceProvider.php`, `IssueApiToken.php`, `RegistrationSendApiTest.php`, `PasswordResetTest.php`, `AppServiceProvider.php`?**
  _High betweenness centrality (0.029) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._
- **Why does `MaintenanceWorkFilter` connect `Index` to `Illuminate\Database\Eloquent\Builder`?**
  _High betweenness centrality (0.029) - this node is a cross-community bridge._
- **Should `datetime-picker.js` be split into smaller, more focused modules?**
  _Cohesion score 0.07610993657505286 - nodes in this community are weakly interconnected._