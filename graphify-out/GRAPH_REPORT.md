# Graph Report - preventive-maintenance-services-system  (2026-12-23)

## Corpus Check
- 330 files · ~98,243 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 18, .example 1, .neon 1)

## Summary
- 2412 nodes · 5007 edges · 262 communities (84 shown, 178 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 408 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4c7d38dd`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Show
- scripts
- Edit
- package.json
- Illuminate\Database\Schema\Blueprint
- datetime-picker.js
- RefreshFromImsTest.php
- MaintenanceLogsTest.php
- FortifyServiceProvider.php
- MaintenanceBlocker
- Illuminate\Support\Facades\Http
- require
- require-dev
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
- App\Models\Devices
- App\Livewire\Concerns\ExportsTables
- UnregisteredDeviceForm
- composer.json
- config
- psr-4
- laravel
- Edit.php
- MaintenanceSchedule
- ColumnSortingTest.php
- App\Services\Documents\ChecklistDocument
- Illuminate\Database\Eloquent\Factories\HasFactory
- RegistrationOutbox
- Show
- Devices
- Illuminate\Support\Collection
- Index
- RegistrationStatus
- MaintenanceLogs.php
- MaintenanceScheduleTest.php
- Edit
- DocumentSettingsTest.php
- DocumentBuilderTest.php
- create.blade.php
- MaintenanceWorkflowTest.php
- App\Services\Documents\ChecklistDocument
- maintenance-logs/edit.blade.php
- maintenance-logs/show.blade.php
- MaintenanceKind
- checklist-templates/show.blade.php
- items-table.blade.php
- equipment-types/index.blade.php
- ims-item-mappings/index.blade.php
- EquipmentTypesFactory
- Carbon\CarbonImmutable
- RegistrationOutboxTest.php
- DocumentTemplateForm.php
- ShowTest.php
- startDraft
- ChecklistDocumentTest.php
- SortsTable
- DocumentTemplates
- Devices/DevicesTest.php
- ChecklistFieldSource
- ChecklistTemplateItemForm
- Illuminate\Database\Migrations\Migration
- Illuminate\Database\Eloquent\Factories\Factory
- App\Models\EquipmentTypes
- Models/DevicesTest.php
- App\Enums\MaintenanceFrequency
- bootstrap/app.php
- devices/index.blade.php
- clearTypeOverride
- 2026_11_26_143822_create_telescope_entries_table.php
- RegistrationRequestsFactory
- TablePdf.php
- App\Models\MaintenanceLogs
- 0001_01_01_000001_create_cache_table.php
- 2026_12_18_040008_add_external_ref_and_reason_to_registration_requests_table.php
- 2026_12_18_040356_add_is_admin_to_users_table.php
- Illuminate\Support\Carbon
- SubmitRegistrationRequest
- Illuminate\Support\Facades\Schema
- Devices/Index.php
- Livewire\Livewire
- Illuminate\Database\Eloquent\Relations\HasMany
- Devices/Index.php
- App\Models\User
- App\Enums\MaintenanceKind
- App\Enums\DeviceSource
- livewire.maintenance-logs.partials.history
- .sections
- App\Models\MaintenanceLogs
- AppServiceProvider
- 2026_12_22_112251_create_personal_access_tokens_table.php
- 2026_12_22_134040_create_checklist_template_fields_table.php
- refresh
- PendingReasonPreset
- FortifyServiceProvider
- Database\Seeders\ComputerMaintenanceChecklistSeeder
- Database\Factories\MaintenanceLogsFactory
- MaintenanceWorkListTest.php
- .logoDataUri
- App\Models\DocumentTemplates
- 2026_12_22_134047_add_section_columns_to_checklist_template_items_table.php
- MaintenanceSchedule
- Index
- 2026_12_18_033313_create_registration_requests_table.php
- document-settings/index.blade.php
- 2026_12_22_134042_create_maintenance_log_fields_table.php
- ChecklistTemplateSectionForm
- TelescopeServiceProvider.php
- ImsItemMappingsTest.php
- ComponentsTest.php
- ChecklistAnswer
- App\Services\Documents\ChecklistDocument
- document-settings/edit.blade.php
- ChecklistTemplates
- TableWorkbook
- CancelMaintenanceTest.php
- ExportColumnType
- UnregisteredDeviceForm.php
- checklistState
- ImsClient
- 2026_12_18_033309_create_checklist_template_items_table.php
- MaintenanceActionType
- PasswordValidationRules
- Tests\TestCase
- computer-maintenance-checklist.blade.php
- 2026_12_22_134045_add_document_columns_to_checklist_templates_table.php
- MaintenanceLogs
- 2026_12_22_134051_add_position_to_users_table.php
- 2026_12_22_161935_add_cancellation_to_maintenance_logs_table.php
- 2026_12_22_134035_create_document_templates_table.php
- App\Http\Middleware\LimitFailedApiAuthentication
- templateWithLogo
- Closure
- App\Livewire\Concerns\ExportsTables
- 2026_12_18_033311_create_maintenance_log_items_table.php
- 2026_12_22_134038_create_checklist_template_sections_table.php
- ExportsTables
- MaintenanceWorkFilter
- MaintenanceWorkflowAbuseTest.php
- 2026_12_18_033305_create_ims_item_type_mappings_table.php
- Illuminate\Console\Scheduling\Event
- Create
- maintenance-logs/edit.blade.php

## God Nodes (most connected - your core abstractions)
1. `Devices` - 54 edges
2. `startDraft()` - 54 edges
3. `ChecklistTemplates` - 52 edges
4. `MaintenanceLogs` - 46 edges
5. `desktopWithComputerChecklist()` - 41 edges
6. `MaintenanceFrequency` - 34 edges
7. `MaintenanceLogForm` - 33 edges
8. `RegistrationOutbox` - 29 edges
9. `Show` - 28 edges
10. `seededComputerChecklist()` - 26 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `Devices`  [EXTRACTED]
  database/factories/DevicesFactory.php → app/Models/Devices.php
- `{closure#4}()` --calls--> `SubmitRegistrationRequest`  [INFERRED]
  tests/Feature/Api/SendRegistrationRequestsTest.php → app/Jobs/SubmitRegistrationRequest.php
- `{closure#1}()` --references--> `ChecklistTemplates`  [EXTRACTED]
  database/factories/ChecklistTemplatesFactory.php → app/Models/ChecklistTemplates.php
- `{closure#13}()` --references_constant--> `MaintenanceLogStatus`  [EXTRACTED]
  tests/Feature/Livewire/MaintenanceLogs/MaintenanceWorkflowTest.php → app/Enums/MaintenanceLogStatus.php
- `{closure#22}()` --references_constant--> `MaintenanceLogStatus`  [EXTRACTED]
  tests/Feature/Livewire/MaintenanceLogs/MaintenanceWorkflowTest.php → app/Enums/MaintenanceLogStatus.php

## Import Cycles
- None detected.

## Communities (262 total, 178 thin omitted)

### Community 1 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 3 - "package.json"
Cohesion: 0.08
Nodes (33): dependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.7, @tailwindcss/vite@^4.1.11, vite@npm:@voidzero-dev/vite-plus-core@8.4.0, vite-plus@1.9.0, devDependencies (+25 more)

### Community 4 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.16
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}()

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
Cohesion: 0.15
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#3}()

### Community 9 - "MaintenanceBlocker"
Cohesion: 0.33
Nodes (5): MaintenanceBlocker, InactiveType, NeedsClassification, NoChecklist, NotActive

### Community 10 - "Illuminate\Support\Facades\Http"
Cohesion: 0.12
Nodes (9): {closure#3}(), {closure#3}(), {closure#4}(), {closure#11}(), {closure#9}(), {closure#15}(), {closure#17}(), {closure#18}() (+1 more)

### Community 11 - "require"
Cohesion: 0.14
Nodes (14): require, barryvdh/laravel-dompdf, laravel/chisel, laravel/fortify, laravel/framework, laravel/sanctum, laravel/telescope, laravel/tinker (+6 more)

### Community 12 - "require-dev"
Cohesion: 0.15
Nodes (13): require-dev, fakerphp/faker, fruitcake/laravel-debugbar, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint (+5 more)

### Community 14 - "ImsDeviceSyncTest.php"
Cohesion: 0.14
Nodes (20): {closure#10}(), {closure#12}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+12 more)

### Community 15 - "Running an Agent Team"
Cohesion: 0.22
Nodes (8): Driving the team, Enable it, Limitations, Onboarding, Playbook, Running an Agent Team, Team, subagent or neither?, Team Tips

### Community 16 - "Unreleased"
Cohesion: 0.25
Nodes (7): 2026-12-23, Added, Changed, Changed, Changelog, Fixed, Unreleased

### Community 18 - "ChecklistResponseType"
Cohesion: 0.11
Nodes (12): ChecklistResponseType, ComponentStatus, Number, PassFail, TaskDone, Text, YesNo, {closure#1}() (+4 more)

### Community 22 - "RegistrationSendApiTest.php"
Cohesion: 0.06
Nodes (38): IssueApiToken, RefreshDueDatesCommand, RegistrationsCommand, RevokeApiToken, SyncImsCommand, ApiAbility, SendRegistrationRequests, callSend() (+30 more)

### Community 63 - "App\Models\Devices"
Cohesion: 0.12
Nodes (23): {closure#1}(), {closure#2}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+15 more)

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

### Community 70 - "Edit.php"
Cohesion: 0.11
Nodes (3): Index, ShowsDeviceHistory, Index

### Community 100 - "MaintenanceSchedule"
Cohesion: 0.18
Nodes (3): ImsItemMappingForm, Edit, MaintenanceSchedule

### Community 101 - "ColumnSortingTest.php"
Cohesion: 0.15
Nodes (11): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#23}(), {closure#4}(), {closure#9}() (+3 more)

### Community 102 - "App\Services\Documents\ChecklistDocument"
Cohesion: 0.12
Nodes (9): PrintColumn, Left, Right, {closure#9}(), {closure#1}(), {closure#12}(), {closure#4}(), {closure#5}() (+1 more)

### Community 103 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.10
Nodes (8): {closure#8}(), ChecklistTemplateSections, ImsItemTypeMappings, MaintenanceActions, MaintenanceLogFields, RegistrationRequests, {closure#6}(), MaintenanceLogFieldsFactory

### Community 104 - "RegistrationOutbox"
Cohesion: 0.17
Nodes (3): SendRegistrationRequestsController, {closure#4}(), RegistrationOutbox

### Community 108 - "Devices"
Cohesion: 0.08
Nodes (5): {closure#7}(), {closure#1}(), Devices, {closure#2}(), {closure#1}()

### Community 109 - "Illuminate\Support\Collection"
Cohesion: 0.07
Nodes (8): {closure#4}(), Index, Show, {closure#3}(), AdministrativeAreaService, {closure#3}(), {closure#5}(), {closure#6}()

### Community 111 - "RegistrationStatus"
Cohesion: 0.20
Nodes (7): RegistrationStatus, Failed, Linked, NotRequired, Pending, Rejected, Submitted

### Community 112 - "MaintenanceLogs.php"
Cohesion: 0.61
Nodes (7): cancelAsAdmin(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), pendingLogOf()

### Community 113 - "MaintenanceScheduleTest.php"
Cohesion: 0.16
Nodes (20): MaintenanceFrequency, Annual, Monthly, Quarterly, SemiAnnual, {closure#10}(), {closure#12}(), {closure#13}() (+12 more)

### Community 115 - "DocumentSettingsTest.php"
Cohesion: 0.09
Nodes (15): {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}(), {closure#3}(), {closure#32}() (+7 more)

### Community 116 - "DocumentBuilderTest.php"
Cohesion: 0.16
Nodes (15): {closure#12}(), {closure#13}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}(), {closure#2}(), {closure#20}() (+7 more)

### Community 118 - "MaintenanceWorkflowTest.php"
Cohesion: 0.08
Nodes (26): MaintenanceLogStatus, Cancelled, Completed, Draft, Pending, {closure#10}(), {closure#12}(), {closure#13}() (+18 more)

### Community 119 - "App\Services\Documents\ChecklistDocument"
Cohesion: 0.16
Nodes (3): {closure#3}(), {closure#5}(), {closure#14}()

### Community 122 - "MaintenanceKind"
Cohesion: 0.20
Nodes (5): MaintenanceKind, FollowUp, Scheduled, {closure#18}(), {closure#21}()

### Community 124 - "checklist-templates/show.blade.php"
Cohesion: 0.12
Nodes (14): activate, checklist-templates.edit, checklist-templates.field-edit, checklist-templates.item-edit, checklist-templates.section-edit, deactivate, livewire.checklist-templates.items-table, moveFieldDown (+6 more)

### Community 128 - "equipment-types/index.blade.php"
Cohesion: 0.50
Nodes (3): equipment-types.edit, sort, toggleActive

### Community 130 - "ims-item-mappings/index.blade.php"
Cohesion: 0.50
Nodes (3): ims-item-mappings.edit, devices.refresh-from-ims, sort

### Community 134 - "RegistrationOutboxTest.php"
Cohesion: 0.20
Nodes (14): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#19}(), {closure#2}(), {closure#4}() (+6 more)

### Community 136 - "ShowTest.php"
Cohesion: 0.29
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}(), itemLabels() (+1 more)

### Community 137 - "startDraft"
Cohesion: 0.09
Nodes (45): {closure#5}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+37 more)

### Community 138 - "ChecklistDocumentTest.php"
Cohesion: 0.17
Nodes (15): {closure#11}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}() (+7 more)

### Community 142 - "Devices/DevicesTest.php"
Cohesion: 0.09
Nodes (12): DeviceStatusFilter, Due, Loggable, NeedsClassification, ReadOnly, {closure#4}(), {closure#1}(), {closure#2}() (+4 more)

### Community 144 - "ChecklistFieldSource"
Cohesion: 0.14
Nodes (8): ChecklistFieldSource, DeviceModel, DeviceSerial, FinishedAt, StartedAt, Text, ChecklistTemplateFields, ChecklistTemplateFieldsFactory

### Community 146 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 147 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.13
Nodes (5): ChecklistTemplateSectionsFactory, DocumentTemplatesFactory, ImsItemTypeMappingsFactory, MaintenanceActionsFactory, MaintenanceLogItemsFactory

### Community 152 - "App\Enums\MaintenanceFrequency"
Cohesion: 0.17
Nodes (8): {closure#2}(), {closure#3}(), {closure#3}(), {closure#4}(), {closure#20}(), {closure#21}(), {closure#22}(), {closure#5}()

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
Cohesion: 0.15
Nodes (3): MaintenanceLogsFactory, RegistrationRequestsFactory, UserFactory

### Community 159 - "TablePdf.php"
Cohesion: 0.20
Nodes (3): {closure#2}(), TablePdf, PdfLimits

### Community 160 - "App\Models\MaintenanceLogs"
Cohesion: 0.23
Nodes (5): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 165 - "Illuminate\Support\Carbon"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#3}(), {closure#1}(), {closure#3}()

### Community 172 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.06
Nodes (13): ImsDocumentStatus, Active, Disposed, Draft, Renewed, Returned, Transferred, {closure#1}() (+5 more)

### Community 173 - "Devices/Index.php"
Cohesion: 0.13
Nodes (3): RefreshFromIms, Appearance, ImsSyncAlreadyRunning

### Community 177 - "App\Enums\MaintenanceKind"
Cohesion: 0.39
Nodes (7): {closure#14}(), {closure#16}(), {closure#17}(), {closure#20}(), {closure#22}(), deviceInCycle(), serviceOn()

### Community 178 - "App\Enums\DeviceSource"
Cohesion: 0.25
Nodes (6): DeviceSource, Ims, Unregistered, {closure#3}(), {closure#5}(), {closure#6}()

### Community 183 - ".sections"
Cohesion: 0.31
Nodes (6): {closure#2}(), {closure#10}(), {closure#14}(), {closure#15}(), {closure#3}(), {closure#34}()

### Community 190 - "PendingReasonPreset"
Cohesion: 0.15
Nodes (10): PendingReasonPreset, AwaitingParts, CustodianUnavailable, InUse, NeedsRepair, NoPower, NotLocated, NoUtilities (+2 more)

### Community 194 - "Database\Seeders\ComputerMaintenanceChecklistSeeder"
Cohesion: 0.11
Nodes (5): {closure#1}(), ComputerMaintenanceChecklistSeeder, DatabaseSeeder, DemoDataSeeder, EquipmentTypesSeeder

### Community 195 - "Database\Factories\MaintenanceLogsFactory"
Cohesion: 0.18
Nodes (5): DeviceCondition, NeedsRepair, Serviceable, Unserviceable, {closure#1}()

### Community 196 - "MaintenanceWorkListTest.php"
Cohesion: 0.30
Nodes (9): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), listedDevice(), listedNames() (+1 more)

### Community 197 - ".logoDataUri"
Cohesion: 0.67
Nodes (3): {closure#2}(), {closure#8}(), defaultLogoDataUri()

### Community 198 - "App\Models\DocumentTemplates"
Cohesion: 0.25
Nodes (4): {closure#25}(), {closure#26}(), {closure#27}(), uploadLogo()

### Community 200 - "MaintenanceSchedule"
Cohesion: 0.09
Nodes (7): DocumentBody, ComputerMaintenanceLegacy, Edit, FieldEdit, ChecklistTemplateFieldForm, ChecklistTemplateForm, DocumentTemplateForm

### Community 207 - "TelescopeServiceProvider.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 208 - "ImsItemMappingsTest.php"
Cohesion: 0.36
Nodes (6): {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), fakeImsItems()

### Community 209 - "ComponentsTest.php"
Cohesion: 0.10
Nodes (7): Breadcrumbs, {closure#2}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#3}(), PickerTestPage

### Community 210 - "ChecklistAnswer"
Cohesion: 0.14
Nodes (11): ChecklistAnswer, Done, Fail, Functional, NeedsReplacement, No, NonFunctional, NotApplicable (+3 more)

### Community 212 - "App\Services\Documents\ChecklistDocument"
Cohesion: 0.18
Nodes (6): ChecklistTemplateDocumentController, Controller, MaintenanceLogDocumentController, ChecklistDocument, {closure#2}(), PdfPageNumbers

### Community 214 - "ChecklistTemplates"
Cohesion: 0.14
Nodes (6): {closure#1}(), {closure#13}(), {closure#2}(), {closure#5}(), {closure#9}(), ChecklistTemplates

### Community 219 - "CancelMaintenanceTest.php"
Cohesion: 0.27
Nodes (4): cancellableDevice(), {closure#2}(), {closure#6}(), {closure#7}()

### Community 220 - "ExportColumnType"
Cohesion: 0.18
Nodes (8): ExportColumnType, Date, DateTime, Decimal, Integer, Money, SignedInteger, Text

### Community 222 - "checklistState"
Cohesion: 0.33
Nodes (8): checklistState(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#35}(), {closure#43}(), {closure#5}(), ownAndForeignChecklist()

### Community 225 - "MaintenanceActionType"
Cohesion: 0.20
Nodes (7): MaintenanceActionType, Cleaned, Escalated, Other, PartReplaced, Repaired, SoftwareUpdated

### Community 226 - "PasswordValidationRules"
Cohesion: 0.16
Nodes (4): ResetUserPassword, PasswordValidationRules, Logout, DeleteUserForm

### Community 238 - "MaintenanceLogs"
Cohesion: 0.10
Nodes (4): MaintenanceLogItems, {closure#1}(), {closure#2}(), MaintenanceLogs

### Community 245 - "templateWithLogo"
Cohesion: 0.29
Nodes (10): {closure#20}(), {closure#21}(), {closure#24}(), {closure#28}(), {closure#34}(), {closure#5}(), {closure#6}(), {closure#9}() (+2 more)

### Community 246 - "Closure"
Cohesion: 0.20
Nodes (7): {closure#1}(), ValidatesAdministrativeArea, {closure#1}(), {closure#10}(), {closure#8}(), {closure#9}(), {closure#19}()

### Community 252 - "MaintenanceWorkFilter"
Cohesion: 0.20
Nodes (7): MaintenanceWorkFilter, All, DueSoon, InProgress, NeverServiced, Overdue, Pending

### Community 253 - "MaintenanceWorkflowAbuseTest.php"
Cohesion: 0.43
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}(), targetDevice()

## Knowledge Gaps
- **137 isolated node(s):** `Left`, `Right`, `Failed`, `Linked`, `NotRequired` (+132 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 889 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **178 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `MaintenanceLogs` connect `MaintenanceLogs` to `App\Models\MaintenanceLogs`, `Create`, `Database\Factories\MaintenanceLogsFactory`, `Edit.php`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `startDraft`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Devices/Index.php`, `Illuminate\Support\Collection`, `Devices`, `Edit`, `App\Services\RegistrationOutbox`, `App\Services\Documents\ChecklistDocument`, `Illuminate\Database\Eloquent\Factories\Factory`, `App\Services\Documents\ChecklistDocument`, `RegistrationRequestsFactory`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **What connects `Left`, `Right`, `Failed` to the rest of the system?**
  _137 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._
- **Why does `ChecklistTemplates` connect `ChecklistTemplates` to `Show`, `Create`, `ShowTest.php`, `ChecklistFieldSource`, `ChecklistTemplateItemForm`, `ChecklistResponseType`, `Illuminate\Database\Eloquent\Factories\Factory`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Devices/Index.php`, `.sections`, `Database\Seeders\ComputerMaintenanceChecklistSeeder`, `MaintenanceSchedule`, `ChecklistTemplateSectionForm`, `App\Services\Documents\ChecklistDocument`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `Devices`, `MaintenanceLogs`, `DocumentBuilderTest.php`, `App\Services\Documents\ChecklistDocument`?**
  _High betweenness centrality (0.031) - this node is a cross-community bridge._
- **Should `datetime-picker.js` be split into smaller, more focused modules?**
  _Cohesion score 0.07246376811594203 - nodes in this community are weakly interconnected._
- **Why does `Devices` connect `Devices` to `Create`, `MaintenanceSchedule`, `Carbon\CarbonImmutable`, `RefreshFromImsTest.php`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `RegistrationOutbox`, `Devices/Index.php`, `Show`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Devices/Index.php`, `Index`, `App\Services\RegistrationOutbox`, `Models/DevicesTest.php`, `App\Services\Documents\ChecklistDocument`, `MaintenanceKind`, `RegistrationRequestsFactory`, `App\Models\Devices`?**
  _High betweenness centrality (0.024) - this node is a cross-community bridge._
- **Should `RefreshFromImsTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05955734406438632 - nodes in this community are weakly interconnected._