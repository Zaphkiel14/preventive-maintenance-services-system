# Graph Report - preventive-maintenance-services-system  (2026-12-23)

## Corpus Check
- 345 files · ~113,335 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 18, .example 1, .neon 1)

## Summary
- 2760 nodes · 5964 edges · 282 communities (96 shown, 186 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 523 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `22c621fa`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ChecklistTemplates
- scripts
- Edit
- package.json
- Illuminate\Database\Schema\Blueprint
- datetime-picker.js
- RefreshFromImsTest.php
- MaintenanceLogsTest.php
- FortifyServiceProvider.php
- MaintenanceBlocker
- ScheduleVisitTest.php
- require
- require-dev
- RegistrationOutboxTest.php
- ImsDeviceSyncTest.php
- Running an Agent Team
- Unreleased
- ChecklistResponseType
- profile.blade.php
- MonthSummaryTest.php
- header.blade.php
- partials.head
- card.blade.php
- simple.blade.php
- split.blade.php
- appearance.blade.php
- security.blade.php
- MaintenanceVisitForm
- Illuminate\Database\Eloquent\Builder
- DashboardTest.php
- composer.json
- config
- psr-4
- laravel
- Index
- ImsItemMappings/Index.php
- ColumnSortingTest.php
- ScheduleCalendarTest.php
- RegistrationSendApiTest.php
- ImsDeviceSync
- Devices
- Illuminate\Support\Collection
- Index
- Index
- Edit
- MaintenanceScheduleTest.php
- SendRegistrationRequestsTest.php
- DocumentSettingsTest.php
- DocumentBuilderTest.php
- create.blade.php
- MaintenanceWorkflowTest.php
- EquipmentTypesFactory
- maintenance-logs/edit.blade.php
- maintenance-logs/show.blade.php
- DashboardFilterTest.php
- checklist-templates/show.blade.php
- items-table.blade.php
- equipment-types/index.blade.php
- ims-item-mappings/index.blade.php
- Illuminate\Support\Str
- Show
- Illuminate\Contracts\View\View
- imageBytes
- DocumentTemplateForm.php
- ShowTest.php
- startDraft
- ChecklistDocumentTest.php
- SortsTable
- UnregisteredDeviceForm
- Devices/DevicesTest.php
- Show
- App\Services\ImsDeviceSync
- Illuminate\Database\Migrations\Migration
- DocumentTemplates
- AdministrativeAreaServiceTest.php
- App\Enums\MaintenanceFrequency
- bootstrap/app.php
- ImsClient
- clearTypeOverride
- 2026_11_26_143822_create_telescope_entries_table.php
- RegistrationRequestsFactory
- TablePdf.php
- ComputerMaintenanceChecklistSeederTest.php
- 0001_01_01_000001_create_cache_table.php
- App\Livewire\Concerns\ExportsTables
- 2026_12_18_040356_add_is_admin_to_users_table.php
- ChecklistFieldSource
- Show
- App\Models\MaintenanceLogs
- App\Http\Middleware\LimitFailedApiAuthentication
- TableWorkbook
- DatabaseSeederTest.php
- Illuminate\Database\Eloquent\Relations\HasMany
- Illuminate\Support\Facades\Http
- App\Models\User
- App\Services\MaintenanceSchedule
- Index
- livewire.maintenance-logs.partials.history
- VisitSettlingTest.php
- ChecklistDocumentAbuseTest.php
- MaintenanceLogForm
- MaintenanceWorkListTest.php
- Illuminate\Support\Facades\Schema
- Index
- refresh
- PendingReasonPreset
- FortifyServiceProvider
- App\Models\DocumentTemplates
- ExportsTables
- Closure
- App\Services\AdministrativeAreas\AdministrativeAreaService
- ComponentsTest.php
- .sections
- App\Models\EquipmentTypes
- DeviceStatusFilter
- 2026_12_18_033305_create_ims_item_type_mappings_table.php
- document-settings/index.blade.php
- MaintenanceVisitStatus
- ImsDocumentStatus
- TelescopeServiceProvider.php
- ApiAbility
- .for
- ChecklistAnswer
- App\Services\RegistrationOutbox
- .render
- document-settings/edit.blade.php
- DevicesFactory
- App\Enums\DeviceSource
- RegistrationStatus
- ExportColumnType
- RecordUnregisteredLocationTest.php
- Carbon\CarbonImmutable
- 2026_12_18_033309_create_checklist_template_items_table.php
- MaintenanceActionType
- PasswordValidationRules
- MaintenanceLogPageTest.php
- Tests\TestCase
- computer-maintenance-checklist.blade.php
- App\Services\Documents\ChecklistDocument
- MaintenanceLogs
- 2026_12_22_134051_add_position_to_users_table.php
- 2026_12_18_033308_create_checklist_template_sections_table.php
- 2026_12_18_033313_create_registration_requests_table.php
- templateWithLogo
- Pest.php
- ChecklistTemplateSectionForm
- 2026_12_18_033311_create_maintenance_log_items_table.php
- 2026_12_22_134040_create_checklist_template_fields_table.php
- Index
- RegistrationOutbox
- MaintenanceWorkFilter
- MaintenanceWorkflowAbuseTest.php
- ProfileValidationRules
- .persist
- openDay
- MaintenanceSchedule
- Livewire\Livewire
- AppServiceProvider.php
- 2026_12_22_134042_create_maintenance_log_fields_table.php
- maintenance-logs/edit.blade.php
- ChecklistTemplatesFactory
- ImsItemMappingsTest.php
- ShowsDeviceHistory
- Database\Factories\DevicesFactory
- 2026_12_18_033307_create_checklist_templates_table.php
- 2026_12_18_033310_create_maintenance_logs_table.php
- 2026_12_18_033312_create_maintenance_actions_table.php
- 2026_12_23_115457_create_maintenance_visits_table.php
- 2026_12_23_115458_create_maintenance_visit_devices_table.php
- schedule/index.blade.php
- logWithOneItem
- Illuminate\Database\Eloquent\Factories\Factory

## God Nodes (most connected - your core abstractions)
1. `serviceableDevice()` - 76 edges
2. `Devices` - 73 edges
3. `startDraft()` - 62 edges
4. `ChecklistTemplates` - 52 edges
5. `MaintenanceLogs` - 46 edges
6. `desktopWithComputerChecklist()` - 41 edges
7. `MaintenanceFrequency` - 40 edges
8. `Index` - 36 edges
9. `MaintenanceLogForm` - 33 edges
10. `completeDraft()` - 32 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `Devices`  [EXTRACTED]
  database/factories/DevicesFactory.php → app/Models/Devices.php
- `{closure#4}()` --calls--> `SubmitRegistrationRequest`  [INFERRED]
  tests/Feature/Api/SendRegistrationRequestsTest.php → app/Jobs/SubmitRegistrationRequest.php
- `{closure#1}()` --references--> `ChecklistTemplates`  [EXTRACTED]
  database/factories/ChecklistTemplatesFactory.php → app/Models/ChecklistTemplates.php
- `{closure#19}()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/ColumnSortingTest.php → app/Enums/MaintenanceFrequency.php
- `sortPage()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/ColumnSortingTest.php → app/Enums/MaintenanceFrequency.php

## Import Cycles
- None detected.

## Communities (282 total, 186 thin omitted)

### Community 0 - "ChecklistTemplates"
Cohesion: 0.07
Nodes (13): ItemEdit, {closure#1}(), {closure#13}(), {closure#3}(), {closure#5}(), {closure#8}(), {closure#9}(), ChecklistTemplateItemForm (+5 more)

### Community 1 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 3 - "package.json"
Cohesion: 0.08
Nodes (33): dependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.7, @tailwindcss/vite@^4.1.11, vite@npm:@voidzero-dev/vite-plus-core@8.4.0, vite-plus@1.9.0, devDependencies (+25 more)

### Community 4 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 5 - "datetime-picker.js"
Cohesion: 0.07
Nodes (29): register(), arcPath(), barPath(), chart(), DATE_KEYS, formatter(), linePath(), num() (+21 more)

### Community 6 - "RefreshFromImsTest.php"
Cohesion: 0.20
Nodes (18): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#17}(), {closure#18}() (+10 more)

### Community 7 - "MaintenanceLogsTest.php"
Cohesion: 0.23
Nodes (14): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#15}(), {closure#2}(), {closure#3}() (+6 more)

### Community 8 - "FortifyServiceProvider.php"
Cohesion: 0.20
Nodes (4): {closure#5}(), {closure#6}(), {closure#3}(), {closure#4}()

### Community 9 - "MaintenanceBlocker"
Cohesion: 0.33
Nodes (5): MaintenanceBlocker, InactiveType, NeedsClassification, NoChecklist, NotActive

### Community 10 - "ScheduleVisitTest.php"
Cohesion: 0.08
Nodes (43): {closure#2}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#15}(), {closure#17}(), {closure#18}(), {closure#19}() (+35 more)

### Community 11 - "require"
Cohesion: 0.14
Nodes (14): require, barryvdh/laravel-dompdf, laravel/chisel, laravel/fortify, laravel/framework, laravel/sanctum, laravel/telescope, laravel/tinker (+6 more)

### Community 12 - "require-dev"
Cohesion: 0.15
Nodes (13): require-dev, fakerphp/faker, fruitcake/laravel-debugbar, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint (+5 more)

### Community 13 - "RegistrationOutboxTest.php"
Cohesion: 0.12
Nodes (16): SubmitRegistrationRequest, {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#19}(), {closure#2}() (+8 more)

### Community 14 - "ImsDeviceSyncTest.php"
Cohesion: 0.14
Nodes (20): {closure#10}(), {closure#12}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+12 more)

### Community 15 - "Running an Agent Team"
Cohesion: 0.22
Nodes (8): Driving the team, Enable it, Limitations, Onboarding, Playbook, Running an Agent Team, Team, subagent or neither?, Team Tips

### Community 16 - "Unreleased"
Cohesion: 0.22
Nodes (8): 2026-12-23, Added, Changed, Changed, Changelog, Fixed, Fixed, Unreleased

### Community 18 - "ChecklistResponseType"
Cohesion: 0.13
Nodes (10): ChecklistResponseType, ComponentStatus, Number, PassFail, TaskDone, Text, YesNo, ChecklistTemplateItemsFactory (+2 more)

### Community 22 - "MonthSummaryTest.php"
Cohesion: 0.16
Nodes (17): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}() (+9 more)

### Community 47 - "MaintenanceVisitForm"
Cohesion: 0.08
Nodes (7): {closure#13}(), {closure#2}(), MaintenanceVisitForm, VisitEdit, MaintenanceVisits, {closure#3}(), MaintenanceVisitsFactory

### Community 63 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.08
Nodes (38): {closure#1}(), {closure#2}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#14}(), {closure#3}(), {closure#4}() (+30 more)

### Community 65 - "DashboardTest.php"
Cohesion: 0.07
Nodes (9): {closure#11}(), {closure#13}(), {closure#18}(), {closure#20}(), {closure#22}(), {closure#5}(), {closure#7}(), {closure#8}() (+1 more)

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

### Community 100 - "ImsItemMappings/Index.php"
Cohesion: 0.10
Nodes (4): FiltersByOfficeAndType, RefreshFromIms, Appearance, Security

### Community 101 - "ColumnSortingTest.php"
Cohesion: 0.15
Nodes (11): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#23}(), {closure#4}(), {closure#9}() (+3 more)

### Community 103 - "ScheduleCalendarTest.php"
Cohesion: 0.10
Nodes (14): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#21}(), {closure#3}(), {closure#4}(), {closure#5}() (+6 more)

### Community 104 - "RegistrationSendApiTest.php"
Cohesion: 0.22
Nodes (17): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+9 more)

### Community 107 - "ImsDeviceSync"
Cohesion: 0.13
Nodes (3): SyncImsCommand, {closure#2}(), ImsDeviceSync

### Community 108 - "Devices"
Cohesion: 0.08
Nodes (4): {closure#6}(), {closure#7}(), {closure#1}(), Devices

### Community 109 - "Illuminate\Support\Collection"
Cohesion: 0.24
Nodes (3): {closure#3}(), AdministrativeAreaService, {closure#3}()

### Community 113 - "MaintenanceScheduleTest.php"
Cohesion: 0.13
Nodes (30): MaintenanceFrequency, Annual, Monthly, Quarterly, SemiAnnual, {closure#10}(), {closure#12}(), {closure#13}() (+22 more)

### Community 114 - "SendRegistrationRequestsTest.php"
Cohesion: 0.26
Nodes (14): callSend(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+6 more)

### Community 115 - "DocumentSettingsTest.php"
Cohesion: 0.09
Nodes (10): {closure#2}(), {closure#26}(), {closure#27}(), {closure#3}(), {closure#32}(), {closure#4}(), {closure#41}(), {closure#8}() (+2 more)

### Community 116 - "DocumentBuilderTest.php"
Cohesion: 0.14
Nodes (17): {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+9 more)

### Community 118 - "MaintenanceWorkflowTest.php"
Cohesion: 0.09
Nodes (25): MaintenanceLogStatus, Cancelled, Completed, Draft, Pending, {closure#10}(), {closure#12}(), {closure#13}() (+17 more)

### Community 122 - "DashboardFilterTest.php"
Cohesion: 0.17
Nodes (21): {closure#10}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}() (+13 more)

### Community 124 - "checklist-templates/show.blade.php"
Cohesion: 0.12
Nodes (14): activate, checklist-templates.edit, checklist-templates.field-edit, checklist-templates.item-edit, checklist-templates.section-edit, deactivate, livewire.checklist-templates.items-table, moveFieldDown (+6 more)

### Community 128 - "equipment-types/index.blade.php"
Cohesion: 0.50
Nodes (3): equipment-types.edit, sort, toggleActive

### Community 130 - "ims-item-mappings/index.blade.php"
Cohesion: 0.50
Nodes (3): ims-item-mappings.edit, devices.refresh-from-ims, sort

### Community 131 - "Illuminate\Support\Str"
Cohesion: 0.14
Nodes (4): IssueApiToken, RefreshDueDatesCommand, RegistrationsCommand, RevokeApiToken

### Community 134 - "imageBytes"
Cohesion: 0.20
Nodes (12): {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#25}(), {closure#40}(), {closure#5}() (+4 more)

### Community 136 - "ShowTest.php"
Cohesion: 0.35
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}(), itemLabels() (+1 more)

### Community 137 - "startDraft"
Cohesion: 0.13
Nodes (41): {closure#5}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#18}() (+33 more)

### Community 138 - "ChecklistDocumentTest.php"
Cohesion: 0.17
Nodes (10): {closure#14}(), {closure#16}(), {closure#2}(), {closure#6}(), {closure#7}(), {closure#9}(), pdfLowestTextBaseline(), pdfPageTexts() (+2 more)

### Community 142 - "Devices/DevicesTest.php"
Cohesion: 0.12
Nodes (4): {closure#2}(), {closure#3}(), {closure#4}(), listedDeviceIds()

### Community 145 - "App\Services\ImsDeviceSync"
Cohesion: 0.14
Nodes (11): {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#9}() (+3 more)

### Community 148 - "AdministrativeAreaServiceTest.php"
Cohesion: 0.18
Nodes (12): {closure#7}(), areaNamesInNewRequest(), {closure#1}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#4}(), {closure#5}() (+4 more)

### Community 152 - "App\Enums\MaintenanceFrequency"
Cohesion: 0.19
Nodes (8): {closure#2}(), {closure#3}(), {closure#3}(), {closure#4}(), {closure#20}(), {closure#21}(), {closure#22}(), {closure#5}()

### Community 157 - "2026_11_26_143822_create_telescope_entries_table.php"
Cohesion: 0.38
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), down(), getConnection(), up()

### Community 158 - "RegistrationRequestsFactory"
Cohesion: 0.09
Nodes (8): DeviceCondition, NeedsRepair, Serviceable, Unserviceable, {closure#1}(), MaintenanceLogsFactory, RegistrationRequestsFactory, UserFactory

### Community 159 - "TablePdf.php"
Cohesion: 0.20
Nodes (3): {closure#2}(), TablePdf, PdfLimits

### Community 160 - "ComputerMaintenanceChecklistSeederTest.php"
Cohesion: 0.14
Nodes (6): {closure#9}(), {closure#1}(), {closure#12}(), {closure#4}(), {closure#5}(), {closure#7}()

### Community 165 - "ChecklistFieldSource"
Cohesion: 0.11
Nodes (9): ChecklistFieldSource, DeviceModel, DeviceSerial, FinishedAt, StartedAt, Text, FieldEdit, ChecklistTemplateFieldForm (+1 more)

### Community 167 - "App\Models\MaintenanceLogs"
Cohesion: 0.21
Nodes (10): {closure#4}(), {closure#5}(), {closure#6}(), cancelAsAdmin(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+2 more)

### Community 172 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.16
Nodes (3): EquipmentTypes, ImsItemTypeMappings, ImsItemTypeMappingsFactory

### Community 173 - "Illuminate\Support\Facades\Http"
Cohesion: 0.10
Nodes (9): {closure#3}(), {closure#3}(), {closure#4}(), {closure#11}(), {closure#9}(), {closure#15}(), {closure#17}(), {closure#18}() (+1 more)

### Community 177 - "App\Services\MaintenanceSchedule"
Cohesion: 0.22
Nodes (7): MaintenanceKind, FollowUp, Scheduled, {closure#18}(), {closure#20}(), {closure#21}(), {closure#22}()

### Community 183 - "VisitSettlingTest.php"
Cohesion: 0.20
Nodes (19): {closure#2}(), {closure#3}(), {closure#4}(), {closure#46}(), annualUnservicedDevice(), {closure#10}(), {closure#11}(), {closure#2}() (+11 more)

### Community 184 - "ChecklistDocumentAbuseTest.php"
Cohesion: 0.07
Nodes (8): checklistState(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#35}(), {closure#43}(), {closure#5}(), ownAndForeignChecklist()

### Community 186 - "MaintenanceWorkListTest.php"
Cohesion: 0.30
Nodes (9): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), listedDevice(), listedNames() (+1 more)

### Community 190 - "PendingReasonPreset"
Cohesion: 0.15
Nodes (10): PendingReasonPreset, AwaitingParts, CustodianUnavailable, InUse, NeedsRepair, NoPower, NotLocated, NoUtilities (+2 more)

### Community 194 - "App\Models\DocumentTemplates"
Cohesion: 0.10
Nodes (8): DocumentBody, ComputerMaintenanceLegacy, {closure#1}(), DocumentTemplates, {closure#1}(), ComputerMaintenanceChecklistSeeder, DemoDataSeeder, EquipmentTypesSeeder

### Community 196 - "Closure"
Cohesion: 0.22
Nodes (7): {closure#1}(), ValidatesAdministrativeArea, {closure#1}(), {closure#8}(), {closure#9}(), {closure#19}(), {closure#4}()

### Community 198 - "ComponentsTest.php"
Cohesion: 0.20
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), PickerTestPage

### Community 199 - ".sections"
Cohesion: 0.29
Nodes (4): {closure#2}(), {closure#10}(), {closure#3}(), {closure#34}()

### Community 200 - "App\Models\EquipmentTypes"
Cohesion: 0.09
Nodes (6): Edit, Edit, ChecklistTemplateForm, EquipmentTypeForm, ImsItemMappingForm, Edit

### Community 201 - "DeviceStatusFilter"
Cohesion: 0.22
Nodes (8): DeviceStatusFilter, Due, Loggable, NeedsClassification, ReadOnly, {closure#4}(), {closure#1}(), {closure#5}()

### Community 205 - "MaintenanceVisitStatus"
Cohesion: 0.25
Nodes (5): MaintenanceVisitStatus, Closed, Done, Missed, Planned

### Community 206 - "ImsDocumentStatus"
Cohesion: 0.20
Nodes (7): ImsDocumentStatus, Active, Disposed, Draft, Renewed, Returned, Transferred

### Community 207 - "TelescopeServiceProvider.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 209 - ".for"
Cohesion: 0.24
Nodes (3): Breadcrumbs, {closure#2}(), {closure#4}()

### Community 210 - "ChecklistAnswer"
Cohesion: 0.14
Nodes (11): ChecklistAnswer, Done, Fail, Functional, NeedsReplacement, No, NonFunctional, NotApplicable (+3 more)

### Community 212 - ".render"
Cohesion: 0.19
Nodes (5): ChecklistTemplateDocumentController, Controller, MaintenanceLogDocumentController, ChecklistDocument, PdfPageNumbers

### Community 217 - "App\Enums\DeviceSource"
Cohesion: 0.25
Nodes (6): DeviceSource, Ims, Unregistered, {closure#3}(), {closure#5}(), {closure#6}()

### Community 219 - "RegistrationStatus"
Cohesion: 0.20
Nodes (7): RegistrationStatus, Failed, Linked, NotRequired, Pending, Rejected, Submitted

### Community 220 - "ExportColumnType"
Cohesion: 0.18
Nodes (8): ExportColumnType, Date, DateTime, Decimal, Integer, Money, SignedInteger, Text

### Community 222 - "RecordUnregisteredLocationTest.php"
Cohesion: 0.36
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#8}(), filledUnregisteredModal()

### Community 223 - "Carbon\CarbonImmutable"
Cohesion: 0.27
Nodes (4): {closure#2}(), {closure#3}(), {closure#5}(), MaintenanceCalendar

### Community 225 - "MaintenanceActionType"
Cohesion: 0.22
Nodes (7): MaintenanceActionType, Cleaned, Escalated, Other, PartReplaced, Repaired, SoftwareUpdated

### Community 226 - "PasswordValidationRules"
Cohesion: 0.24
Nodes (4): ResetUserPassword, PasswordValidationRules, Logout, DeleteUserForm

### Community 227 - "MaintenanceLogPageTest.php"
Cohesion: 0.17
Nodes (6): {closure#11}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#4}(), {closure#9}()

### Community 234 - "App\Services\Documents\ChecklistDocument"
Cohesion: 0.17
Nodes (4): {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}()

### Community 238 - "MaintenanceLogs"
Cohesion: 0.05
Nodes (12): ChecklistTemplateSections, MaintenanceActions, MaintenanceLogFields, MaintenanceLogItems, {closure#1}(), {closure#2}(), MaintenanceLogs, MaintenanceVisitDevices (+4 more)

### Community 245 - "templateWithLogo"
Cohesion: 0.29
Nodes (10): {closure#19}(), {closure#20}(), {closure#21}(), {closure#24}(), {closure#28}(), {closure#34}(), {closure#7}(), {closure#9}() (+2 more)

### Community 246 - "Pest.php"
Cohesion: 0.13
Nodes (3): {closure#10}(), {closure#25}(), {closure#8}()

### Community 251 - "RegistrationOutbox"
Cohesion: 0.15
Nodes (3): SendRegistrationRequestsController, {closure#4}(), RegistrationOutbox

### Community 252 - "MaintenanceWorkFilter"
Cohesion: 0.09
Nodes (12): MaintenanceWorkFilter, All, DueSoon, InProgress, NeverServiced, Overdue, Pending, {closure#1}() (+4 more)

### Community 253 - "MaintenanceWorkflowAbuseTest.php"
Cohesion: 0.27
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}(), targetDevice()

### Community 259 - "Livewire\Livewire"
Cohesion: 0.16
Nodes (7): {closure#1}(), {closure#3}(), {closure#4}(), cancellableDevice(), {closure#2}(), {closure#6}(), {closure#7}()

### Community 260 - "AppServiceProvider.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 269 - "ImsItemMappingsTest.php"
Cohesion: 0.36
Nodes (6): {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), fakeImsItems()

### Community 278 - "schedule/index.blade.php"
Cohesion: 0.12
Nodes (12): clearFilters, devices.record-unregistered, goToToday, livewire.schedule.partials.device-action, livewire.schedule.partials.month-panel, nextMonth, previousMonth, devices.refresh-from-ims (+4 more)

### Community 279 - "logWithOneItem"
Cohesion: 0.50
Nodes (4): {closure#16}(), {closure#17}(), {closure#20}(), logWithOneItem()

### Community 285 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.09
Nodes (8): PrintColumn, Left, Right, ChecklistTemplateFieldsFactory, ChecklistTemplateSectionsFactory, DocumentTemplatesFactory, MaintenanceActionsFactory, MaintenanceLogItemsFactory

## Knowledge Gaps
- **148 isolated node(s):** `Annual`, `Monthly`, `Quarterly`, `SemiAnnual`, `start` (+143 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 975 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **186 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Devices` connect `Devices` to `ChecklistTemplates`, `MaintenanceSchedule`, `Livewire\Livewire`, `Database\Factories\DevicesFactory`, `App\Services\ImsDeviceSync`, `Models/DevicesTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `RegistrationRequestsFactory`, `Illuminate\Database\Eloquent\Relations\HasMany`, `MaintenanceVisitForm`, `App\Services\MaintenanceSchedule`, `Illuminate\Database\Eloquent\Builder`, `App\Models\DocumentTemplates`, `App\Models\EquipmentTypes`, `App\Services\RegistrationOutbox`, `Carbon\CarbonImmutable`, `ImsItemMappings/Index.php`, `ImsDeviceSync`, `MaintenanceLogs`, `RegistrationOutbox`, `MaintenanceWorkFilter`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Are the 73 inferred relationships involving `serviceableDevice()` (e.g. with `{closure#2}()` and `{closure#4}()`) actually correct?**
  _`serviceableDevice()` has 73 INFERRED edges - model-reasoned connections that need verification._
- **What connects `Annual`, `Monthly`, `Quarterly` to the rest of the system?**
  _148 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `ChecklistTemplates` be split into smaller, more focused modules?**
  _Cohesion score 0.06666666666666667 - nodes in this community are weakly interconnected._
- **Why does `ChecklistTemplates` connect `ChecklistTemplates` to `MaintenanceSchedule`, `App\Models\DocumentTemplates`, `ImsItemMappings/Index.php`, `ChecklistFieldSource`, `Show`, `.sections`, `App\Models\EquipmentTypes`, `ShowTest.php`, `App\Services\Documents\ChecklistDocument`, `Devices`, `MaintenanceLogs`, `.render`, `DocumentBuilderTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._
- **Why does `Show` connect `Show` to `ChecklistTemplates`, `ImsItemMappings/Index.php`, `Illuminate\Contracts\View\View`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._