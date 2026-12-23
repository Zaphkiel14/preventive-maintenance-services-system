# Graph Report - preventive-maintenance-services-system  (2026-12-23)

## Corpus Check
- 343 files · ~111,921 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 18, .example 1, .neon 1)

## Summary
- 2728 nodes · 5865 edges · 271 communities (95 shown, 176 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 521 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `0dc3406a`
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
- TableWorkbook.php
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
- RegistrationOutbox
- Devices
- Illuminate\Support\Collection
- Devices/Index.php
- Index
- Edit
- MaintenanceScheduleTest.php
- SendRegistrationRequestsTest.php
- DocumentSettingsTest.php
- DocumentBuilderTest.php
- create.blade.php
- MaintenanceWorkflowTest.php
- MaintenanceFrequency
- maintenance-logs/edit.blade.php
- maintenance-logs/show.blade.php
- App\Models\MaintenanceLogItems
- checklist-templates/show.blade.php
- items-table.blade.php
- equipment-types/index.blade.php
- ims-item-mappings/index.blade.php
- Illuminate\Support\Str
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
- ImsItemMappingForm
- Illuminate\Database\Migrations\Migration
- DocumentTemplates
- .render
- Models/DevicesTest.php
- App\Enums\MaintenanceFrequency
- bootstrap/app.php
- devices/index.blade.php
- clearTypeOverride
- 2026_11_26_143822_create_telescope_entries_table.php
- RegistrationRequestsFactory
- TablePdf.php
- MaintenanceLogs
- 0001_01_01_000001_create_cache_table.php
- MaintenanceVisitDevicesFactory.php
- 2026_12_18_040356_add_is_admin_to_users_table.php
- ChecklistFieldSource
- App\Livewire\Concerns\SortsDevices
- CancelMaintenanceAbuseTest.php
- App\Http\Middleware\LimitFailedApiAuthentication
- RegistrationRequestsFactory.php
- Illuminate\Database\Eloquent\Relations\HasMany
- Illuminate\Support\Facades\Http
- App\Models\User
- App\Services\MaintenanceSchedule
- ChecklistTemplateItems
- livewire.maintenance-logs.partials.history
- VisitSettlingTest.php
- App\Models\MaintenanceLogs
- MaintenanceWorkListTest.php
- Illuminate\Support\Facades\Schema
- Index
- refresh
- PendingReasonPreset
- FortifyServiceProvider
- ComputerMaintenanceChecklistSeederTest.php
- Database\Factories\MaintenanceLogsFactory
- Closure
- .logoDataUri
- Edit
- .sections
- Livewire\Form
- checklistState
- 2026_12_18_033305_create_ims_item_type_mappings_table.php
- document-settings/index.blade.php
- MaintenanceVisitStatus
- MaintenanceVisits
- TelescopeServiceProvider.php
- ApiAbility
- ComponentsTest.php
- ChecklistAnswer
- App\Services\RegistrationOutbox
- .render
- document-settings/edit.blade.php
- App\Services\MaintenanceSchedule
- MaintenanceVisitsFactory
- RegistrationStatus
- ExportColumnType
- Carbon\CarbonImmutable
- 2026_12_18_033309_create_checklist_template_items_table.php
- MaintenanceActionType
- PasswordValidationRules
- MaintenanceLogPageTest.php
- Tests\TestCase
- computer-maintenance-checklist.blade.php
- App\Services\Documents\ChecklistDocument
- App\Models\ChecklistTemplates
- 2026_12_22_134051_add_position_to_users_table.php
- 2026_12_18_033308_create_checklist_template_sections_table.php
- 2026_12_18_033313_create_registration_requests_table.php
- templateWithLogo
- Pest.php
- typeEvery
- 2026_12_18_033311_create_maintenance_log_items_table.php
- 2026_12_22_134040_create_checklist_template_fields_table.php
- SendRegistrationRequestsController.php
- MaintenanceWorkFilter
- MaintenanceWorkflowAbuseTest.php
- openDay
- Create
- Livewire\Livewire
- AppServiceProvider.php
- 2026_12_22_134042_create_maintenance_log_fields_table.php
- maintenance-logs/edit.blade.php
- ImsItemMappingsTest.php
- 2026_12_18_033307_create_checklist_templates_table.php
- 2026_12_18_033310_create_maintenance_logs_table.php
- 2026_12_18_033312_create_maintenance_actions_table.php
- 2026_12_23_115457_create_maintenance_visits_table.php
- 2026_12_23_115458_create_maintenance_visit_devices_table.php
- schedule/index.blade.php
- Illuminate\Database\Eloquent\Factories\Factory

## God Nodes (most connected - your core abstractions)
1. `serviceableDevice()` - 74 edges
2. `Devices` - 69 edges
3. `startDraft()` - 62 edges
4. `ChecklistTemplates` - 52 edges
5. `MaintenanceLogs` - 46 edges
6. `desktopWithComputerChecklist()` - 41 edges
7. `MaintenanceFrequency` - 40 edges
8. `Index` - 37 edges
9. `MaintenanceLogForm` - 33 edges
10. `MaintenanceVisits` - 32 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `Devices`  [EXTRACTED]
  database/factories/DevicesFactory.php → app/Models/Devices.php
- `{closure#4}()` --calls--> `SubmitRegistrationRequest`  [INFERRED]
  tests/Feature/Api/SendRegistrationRequestsTest.php → app/Jobs/SubmitRegistrationRequest.php
- `{closure#13}()` --references_constant--> `MaintenanceLogStatus`  [EXTRACTED]
  tests/Feature/Livewire/MaintenanceLogs/MaintenanceWorkflowTest.php → app/Enums/MaintenanceLogStatus.php
- `{closure#22}()` --references_constant--> `MaintenanceLogStatus`  [EXTRACTED]
  tests/Feature/Livewire/MaintenanceLogs/MaintenanceWorkflowTest.php → app/Enums/MaintenanceLogStatus.php
- `{closure#3}()` --references_constant--> `MaintenanceLogStatus`  [EXTRACTED]
  tests/Feature/Security/MaintenanceWorkflowAbuseTest.php → app/Enums/MaintenanceLogStatus.php

## Import Cycles
- None detected.

## Communities (271 total, 176 thin omitted)

### Community 0 - "ChecklistTemplates"
Cohesion: 0.05
Nodes (12): ItemEdit, {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#9}(), Show (+4 more)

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
Cohesion: 0.06
Nodes (49): {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+41 more)

### Community 7 - "MaintenanceLogsTest.php"
Cohesion: 0.23
Nodes (14): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#15}(), {closure#2}(), {closure#3}() (+6 more)

### Community 8 - "FortifyServiceProvider.php"
Cohesion: 0.22
Nodes (3): {closure#5}(), {closure#6}(), {closure#3}()

### Community 9 - "MaintenanceBlocker"
Cohesion: 0.33
Nodes (5): MaintenanceBlocker, InactiveType, NeedsClassification, NoChecklist, NotActive

### Community 10 - "ScheduleVisitTest.php"
Cohesion: 0.08
Nodes (42): {closure#10}(), {closure#11}(), {closure#13}(), {closure#15}(), {closure#17}(), {closure#18}(), {closure#19}(), {closure#20}() (+34 more)

### Community 11 - "require"
Cohesion: 0.14
Nodes (14): require, barryvdh/laravel-dompdf, laravel/chisel, laravel/fortify, laravel/framework, laravel/sanctum, laravel/telescope, laravel/tinker (+6 more)

### Community 12 - "require-dev"
Cohesion: 0.15
Nodes (13): require-dev, fakerphp/faker, fruitcake/laravel-debugbar, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint (+5 more)

### Community 13 - "RegistrationOutboxTest.php"
Cohesion: 0.20
Nodes (12): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#19}(), {closure#2}(), {closure#5}() (+4 more)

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
Cohesion: 0.14
Nodes (9): ChecklistResponseType, ComponentStatus, Number, PassFail, TaskDone, Text, YesNo, ChecklistTemplateItemsFactory (+1 more)

### Community 22 - "MonthSummaryTest.php"
Cohesion: 0.16
Nodes (17): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}() (+9 more)

### Community 47 - "MaintenanceVisitForm"
Cohesion: 0.12
Nodes (5): {closure#13}(), {closure#2}(), MaintenanceVisitForm, VisitEdit, MaintenanceVisits

### Community 63 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.06
Nodes (45): {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#14}(), {closure#3}() (+37 more)

### Community 64 - "TableWorkbook.php"
Cohesion: 0.05
Nodes (4): {closure#2}(), ExportsTables, TableWorkbook, ExportingTestPage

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
Cohesion: 0.13
Nodes (4): RefreshFromIms, Edit, Appearance, ImsSyncAlreadyRunning

### Community 101 - "ColumnSortingTest.php"
Cohesion: 0.15
Nodes (11): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#23}(), {closure#4}(), {closure#9}() (+3 more)

### Community 103 - "ScheduleCalendarTest.php"
Cohesion: 0.10
Nodes (14): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#21}(), {closure#3}(), {closure#4}(), {closure#5}() (+6 more)

### Community 104 - "RegistrationSendApiTest.php"
Cohesion: 0.19
Nodes (17): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+9 more)

### Community 107 - "RegistrationOutbox"
Cohesion: 0.05
Nodes (8): RegistrationsCommand, SyncImsCommand, Show, ImsClient, {closure#2}(), ImsDeviceSync, {closure#4}(), RegistrationOutbox

### Community 108 - "Devices"
Cohesion: 0.09
Nodes (4): {closure#7}(), Devices, MaintenanceSchedule, {closure#1}()

### Community 109 - "Illuminate\Support\Collection"
Cohesion: 0.09
Nodes (7): {closure#4}(), Index, {closure#3}(), AdministrativeAreaService, {closure#3}(), {closure#5}(), {closure#6}()

### Community 110 - "Devices/Index.php"
Cohesion: 0.08
Nodes (8): DeviceSource, Ims, Unregistered, {closure#3}(), {closure#5}(), {closure#6}(), Index, Index

### Community 113 - "MaintenanceScheduleTest.php"
Cohesion: 0.19
Nodes (16): {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#20}(), {closure#22}() (+8 more)

### Community 114 - "SendRegistrationRequestsTest.php"
Cohesion: 0.26
Nodes (14): callSend(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+6 more)

### Community 115 - "DocumentSettingsTest.php"
Cohesion: 0.10
Nodes (7): {closure#26}(), {closure#27}(), {closure#3}(), {closure#32}(), {closure#4}(), {closure#41}(), editTemplate()

### Community 116 - "DocumentBuilderTest.php"
Cohesion: 0.16
Nodes (15): {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}(), {closure#2}(), {closure#20}() (+7 more)

### Community 118 - "MaintenanceWorkflowTest.php"
Cohesion: 0.09
Nodes (24): MaintenanceLogStatus, Cancelled, Completed, Draft, Pending, {closure#10}(), {closure#12}(), {closure#13}() (+16 more)

### Community 119 - "MaintenanceFrequency"
Cohesion: 0.16
Nodes (8): MaintenanceFrequency, Annual, Monthly, Quarterly, SemiAnnual, EquipmentTypesFactory, {closure#12}(), {closure#2}()

### Community 122 - "App\Models\MaintenanceLogItems"
Cohesion: 0.16
Nodes (5): MaintenanceLogItems, {closure#2}(), {closure#3}(), MaintenanceLogItemsFactory, {closure#14}()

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
Cohesion: 0.23
Nodes (3): IssueApiToken, RefreshDueDatesCommand, RevokeApiToken

### Community 134 - "imageBytes"
Cohesion: 0.20
Nodes (12): {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#25}(), {closure#40}(), {closure#5}() (+4 more)

### Community 136 - "ShowTest.php"
Cohesion: 0.29
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}(), itemLabels() (+1 more)

### Community 137 - "startDraft"
Cohesion: 0.12
Nodes (40): {closure#5}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+32 more)

### Community 138 - "ChecklistDocumentTest.php"
Cohesion: 0.14
Nodes (19): {closure#2}(), {closure#13}(), {closure#31}(), {closure#11}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}() (+11 more)

### Community 142 - "Devices/DevicesTest.php"
Cohesion: 0.09
Nodes (12): DeviceStatusFilter, Due, Loggable, NeedsClassification, ReadOnly, {closure#4}(), {closure#1}(), {closure#2}() (+4 more)

### Community 152 - "App\Enums\MaintenanceFrequency"
Cohesion: 0.19
Nodes (8): {closure#2}(), {closure#3}(), {closure#3}(), {closure#4}(), {closure#20}(), {closure#21}(), {closure#22}(), {closure#5}()

### Community 154 - "devices/index.blade.php"
Cohesion: 0.29
Nodes (5): clearFilters, devices.record-unregistered, devices.refresh-from-ims, sort, sort

### Community 157 - "2026_11_26_143822_create_telescope_entries_table.php"
Cohesion: 0.38
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), down(), getConnection(), up()

### Community 158 - "RegistrationRequestsFactory"
Cohesion: 0.19
Nodes (3): MaintenanceLogsFactory, RegistrationRequestsFactory, UserFactory

### Community 159 - "TablePdf.php"
Cohesion: 0.20
Nodes (3): {closure#2}(), TablePdf, PdfLimits

### Community 165 - "ChecklistFieldSource"
Cohesion: 0.22
Nodes (6): ChecklistFieldSource, DeviceModel, DeviceSerial, FinishedAt, StartedAt, Text

### Community 167 - "CancelMaintenanceAbuseTest.php"
Cohesion: 0.61
Nodes (7): cancelAsAdmin(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), pendingLogOf()

### Community 172 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.08
Nodes (11): ImsDocumentStatus, Active, Disposed, Draft, Renewed, Returned, Transferred, {closure#1}() (+3 more)

### Community 173 - "Illuminate\Support\Facades\Http"
Cohesion: 0.12
Nodes (9): {closure#3}(), {closure#3}(), {closure#4}(), {closure#11}(), {closure#9}(), {closure#15}(), {closure#17}(), {closure#18}() (+1 more)

### Community 177 - "App\Services\MaintenanceSchedule"
Cohesion: 0.25
Nodes (6): MaintenanceKind, FollowUp, Scheduled, {closure#18}(), {closure#19}(), {closure#21}()

### Community 178 - "ChecklistTemplateItems"
Cohesion: 0.22
Nodes (4): {closure#1}(), {closure#2}(), ChecklistTemplateItems, ChecklistTemplateSections

### Community 183 - "VisitSettlingTest.php"
Cohesion: 0.32
Nodes (15): annualUnservicedDevice(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+7 more)

### Community 185 - "App\Models\MaintenanceLogs"
Cohesion: 0.16
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), MaintenanceLogForm

### Community 186 - "MaintenanceWorkListTest.php"
Cohesion: 0.30
Nodes (9): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), listedDevice(), listedNames() (+1 more)

### Community 190 - "PendingReasonPreset"
Cohesion: 0.15
Nodes (10): PendingReasonPreset, AwaitingParts, CustodianUnavailable, InUse, NeedsRepair, NoPower, NotLocated, NoUtilities (+2 more)

### Community 194 - "ComputerMaintenanceChecklistSeederTest.php"
Cohesion: 0.06
Nodes (11): DocumentBody, ComputerMaintenanceLegacy, {closure#9}(), {closure#1}(), ComputerMaintenanceChecklistSeeder, DatabaseSeeder, DemoDataSeeder, EquipmentTypesSeeder (+3 more)

### Community 195 - "Database\Factories\MaintenanceLogsFactory"
Cohesion: 0.14
Nodes (5): DeviceCondition, NeedsRepair, Serviceable, Unserviceable, {closure#1}()

### Community 196 - "Closure"
Cohesion: 0.20
Nodes (8): {closure#1}(), ValidatesAdministrativeArea, {closure#1}(), {closure#10}(), {closure#8}(), {closure#9}(), {closure#19}(), {closure#8}()

### Community 197 - ".logoDataUri"
Cohesion: 0.67
Nodes (3): {closure#2}(), {closure#8}(), defaultLogoDataUri()

### Community 199 - ".sections"
Cohesion: 0.31
Nodes (6): {closure#2}(), {closure#10}(), {closure#14}(), {closure#15}(), {closure#3}(), {closure#34}()

### Community 200 - "Livewire\Form"
Cohesion: 0.09
Nodes (6): Edit, FieldEdit, SectionEdit, ChecklistTemplateFieldForm, ChecklistTemplateForm, ChecklistTemplateSectionForm

### Community 201 - "checklistState"
Cohesion: 0.33
Nodes (8): checklistState(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#35}(), {closure#43}(), {closure#5}(), ownAndForeignChecklist()

### Community 205 - "MaintenanceVisitStatus"
Cohesion: 0.25
Nodes (5): MaintenanceVisitStatus, Closed, Done, Missed, Planned

### Community 206 - "MaintenanceVisits"
Cohesion: 0.16
Nodes (5): {closure#2}(), {closure#3}(), {closure#4}(), {closure#3}(), {closure#46}()

### Community 207 - "TelescopeServiceProvider.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 209 - "ComponentsTest.php"
Cohesion: 0.10
Nodes (7): Breadcrumbs, {closure#2}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#3}(), PickerTestPage

### Community 210 - "ChecklistAnswer"
Cohesion: 0.12
Nodes (12): ChecklistAnswer, Done, Fail, Functional, NeedsReplacement, No, NonFunctional, NotApplicable (+4 more)

### Community 211 - "App\Services\RegistrationOutbox"
Cohesion: 0.11
Nodes (4): SubmitRegistrationRequest, {closure#4}(), {closure#7}(), {closure#8}()

### Community 212 - ".render"
Cohesion: 0.29
Nodes (4): ChecklistTemplateDocumentController, Controller, MaintenanceLogDocumentController, ChecklistDocument

### Community 214 - "App\Services\MaintenanceSchedule"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#3}(), {closure#4}()

### Community 219 - "RegistrationStatus"
Cohesion: 0.20
Nodes (7): RegistrationStatus, Failed, Linked, NotRequired, Pending, Rejected, Submitted

### Community 220 - "ExportColumnType"
Cohesion: 0.18
Nodes (8): ExportColumnType, Date, DateTime, Decimal, Integer, Money, SignedInteger, Text

### Community 225 - "MaintenanceActionType"
Cohesion: 0.20
Nodes (7): MaintenanceActionType, Cleaned, Escalated, Other, PartReplaced, Repaired, SoftwareUpdated

### Community 226 - "PasswordValidationRules"
Cohesion: 0.09
Nodes (7): ResetUserPassword, PasswordValidationRules, ProfileValidationRules, Logout, DeleteUserForm, Profile, Security

### Community 227 - "MaintenanceLogPageTest.php"
Cohesion: 0.22
Nodes (3): {closure#15}(), {closure#4}(), {closure#6}()

### Community 238 - "App\Models\ChecklistTemplates"
Cohesion: 0.10
Nodes (8): {closure#8}(), ChecklistTemplateFields, ImsItemTypeMappings, MaintenanceActions, MaintenanceLogFields, MaintenanceVisitDevices, {closure#1}(), {closure#6}()

### Community 245 - "templateWithLogo"
Cohesion: 0.29
Nodes (10): {closure#19}(), {closure#20}(), {closure#21}(), {closure#24}(), {closure#28}(), {closure#34}(), {closure#7}(), {closure#9}() (+2 more)

### Community 247 - "typeEvery"
Cohesion: 0.43
Nodes (8): {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), dueDate(), typeEvery()

### Community 252 - "MaintenanceWorkFilter"
Cohesion: 0.09
Nodes (11): MaintenanceWorkFilter, All, DueSoon, InProgress, NeverServiced, Overdue, Pending, ShowsDeviceHistory (+3 more)

### Community 253 - "MaintenanceWorkflowAbuseTest.php"
Cohesion: 0.43
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}(), targetDevice()

### Community 259 - "Livewire\Livewire"
Cohesion: 0.28
Nodes (3): cancellableDevice(), {closure#6}(), {closure#7}()

### Community 260 - "AppServiceProvider.php"
Cohesion: 0.38
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 269 - "ImsItemMappingsTest.php"
Cohesion: 0.36
Nodes (6): {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), fakeImsItems()

### Community 278 - "schedule/index.blade.php"
Cohesion: 0.22
Nodes (7): goToToday, livewire.schedule.partials.device-action, livewire.schedule.partials.month-panel, nextMonth, previousMonth, openDay, schedule.visit-edit

### Community 285 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.09
Nodes (11): PrintColumn, Left, Right, ChecklistTemplateFieldsFactory, ChecklistTemplateSectionsFactory, DocumentTemplatesFactory, ImsItemTypeMappingsFactory, MaintenanceActionsFactory (+3 more)

## Knowledge Gaps
- **148 isolated node(s):** `openDay`, `Left`, `Right`, `SendRegistrationRequests`, `Ims` (+143 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 972 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **176 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `MaintenanceLogs` connect `MaintenanceLogs` to `Create`, `Database\Factories\MaintenanceLogsFactory`, `ImsItemMappings/Index.php`, `.copyFields`, `ChecklistDocumentTest.php`, `App\Services\Documents\ChecklistDocument`, `Illuminate\Database\Eloquent\Relations\HasMany`, `App\Models\ChecklistTemplates`, `Edit`, `Show`, `App\Services\RegistrationOutbox`, `.render`, `.render`, `App\Models\MaintenanceLogs`, `App\Models\MaintenanceLogItems`, `MaintenanceWorkFilter`, `Illuminate\Database\Eloquent\Factories\Factory`, `RegistrationRequestsFactory`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Are the 71 inferred relationships involving `serviceableDevice()` (e.g. with `{closure#11}()` and `{closure#13}()`) actually correct?**
  _`serviceableDevice()` has 71 INFERRED edges - model-reasoned connections that need verification._
- **What connects `openDay`, `Left`, `Right` to the rest of the system?**
  _148 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `ChecklistTemplates` be split into smaller, more focused modules?**
  _Cohesion score 0.053923541247484906 - nodes in this community are weakly interconnected._
- **Why does `Devices` connect `Devices` to `Create`, `.copyFields`, `RefreshFromImsTest.php`, `Models/DevicesTest.php`, `MaintenanceVisitDevicesFactory.php`, `App\Livewire\Concerns\SortsDevices`, `RegistrationRequestsFactory.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Illuminate\Database\Eloquent\Builder`, `Database\Factories\MaintenanceLogsFactory`, `MaintenanceVisits`, `App\Services\RegistrationOutbox`, `App\Services\MaintenanceSchedule`, `MaintenanceVisitsFactory`, `ImsItemMappings/Index.php`, `RegistrationOutbox`, `Devices/Index.php`, `App\Models\ChecklistTemplates`, `MaintenanceWorkFilter`?**
  _High betweenness centrality (0.043) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._
- **Why does `User` connect `App\Models\User` to `PasswordValidationRules`, `Illuminate\Support\Str`, `AppServiceProvider.php`, `Livewire\Form`, `RegistrationSendApiTest.php`, `Livewire\Livewire`, `App\Models\ChecklistTemplates`, `MaintenanceVisitForm`, `TelescopeServiceProvider.php`, `PasswordResetTest.php`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._