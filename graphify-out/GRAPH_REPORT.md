# Graph Report - preventive-maintenance-services-system  (2026-12-22)

## Corpus Check
- 330 files · ~97,898 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 18, .example 1, .neon 1)

## Summary
- 2405 nodes · 4989 edges · 253 communities (81 shown, 172 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 401 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `5a90ca10`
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
- MaintenanceLogsTest.php
- FortifyServiceProvider.php
- .resolvedEquipmentType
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
- TableWorkbook.php
- ChecklistTemplateItems
- composer.json
- config
- psr-4
- laravel
- Edit.php
- ImsItemMappings/Index.php
- ColumnSortingTest.php
- App\Services\Documents\ChecklistDocument
- App\Livewire\Forms\MaintenanceLogForm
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
- ImsDocumentStatus
- maintenance-logs/edit.blade.php
- maintenance-logs/show.blade.php
- Carbon\CarbonImmutable
- checklist-templates/show.blade.php
- items-table.blade.php
- equipment-types/index.blade.php
- ims-item-mappings/index.blade.php
- MaintenanceFrequency
- SubmitRegistrationRequest
- RegistrationOutboxTest.php
- DocumentTemplateForm.php
- ShowTest.php
- startDraft
- Index
- SortsTable
- DocumentTemplates
- Devices/DevicesTest.php
- ChecklistFieldSource
- App\Livewire\ChecklistTemplates\Show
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
- Show
- 0001_01_01_000001_create_cache_table.php
- 2026_12_18_040008_add_external_ref_and_reason_to_registration_requests_table.php
- 2026_12_18_040356_add_is_admin_to_users_table.php
- 2026_12_22_160036_add_maintenance_cycle_started_on_to_devices_table.php
- checklistState
- 2026_12_18_033312_create_maintenance_actions_table.php
- Illuminate\Support\Facades\Schema
- Devices/Index.php
- Illuminate\Database\Eloquent\Relations\HasMany
- Devices/Index.php
- App\Models\User
- .render
- App\Services\RegistrationOutbox
- livewire.maintenance-logs.partials.history
- 2026_12_22_160035_add_work_list_columns_to_maintenance_logs_table.php
- App\Models\MaintenanceLogs
- AppServiceProvider.php
- 2026_12_22_112251_create_personal_access_tokens_table.php
- 2026_12_22_134040_create_checklist_template_fields_table.php
- refresh
- PendingReasonPreset
- FortifyServiceProvider
- Database\Seeders\ComputerMaintenanceChecklistSeeder
- Database\Factories\MaintenanceLogsFactory
- MaintenanceWorkListTest.php
- .logoDataUri
- IssueApiToken.php
- 2026_12_22_134047_add_section_columns_to_checklist_template_items_table.php
- Edit
- Index
- 2026_12_18_033313_create_registration_requests_table.php
- document-settings/index.blade.php
- 2026_12_22_134042_create_maintenance_log_fields_table.php
- Livewire\Form
- TelescopeServiceProvider.php
- ImsItemMappingsTest.php
- ComponentsTest.php
- ChecklistAnswer
- ChecklistDocument
- document-settings/edit.blade.php
- CancelMaintenanceTest.php
- ExportColumnType
- UnregisteredDeviceForm.php
- 2026_12_18_033309_create_checklist_template_items_table.php
- MaintenanceActionType
- PasswordValidationRules
- App\Services\Documents\ChecklistDocument
- Tests\TestCase
- computer-maintenance-checklist.blade.php
- 2026_12_22_134045_add_document_columns_to_checklist_templates_table.php
- MaintenanceLogs
- 2026_12_22_134051_add_position_to_users_table.php
- 2026_12_22_161935_add_cancellation_to_maintenance_logs_table.php
- 2026_12_22_134035_create_document_templates_table.php
- templateWithLogo
- Closure
- Index
- 2026_12_18_033311_create_maintenance_log_items_table.php
- 2026_12_22_134038_create_checklist_template_sections_table.php
- DatabaseSeederTest.php
- ChecklistTemplateForm
- Create
- maintenance-logs/edit.blade.php

## God Nodes (most connected - your core abstractions)
1. `Devices` - 54 edges
2. `ChecklistTemplates` - 52 edges
3. `startDraft()` - 52 edges
4. `MaintenanceLogs` - 46 edges
5. `desktopWithComputerChecklist()` - 39 edges
6. `MaintenanceFrequency` - 34 edges
7. `MaintenanceLogForm` - 33 edges
8. `RegistrationOutbox` - 29 edges
9. `Show` - 28 edges
10. `seededComputerChecklist()` - 26 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Services/MaintenanceScheduleTest.php → app/Enums/MaintenanceFrequency.php
- `{closure#4}()` --calls--> `SubmitRegistrationRequest`  [INFERRED]
  tests/Feature/Api/SendRegistrationRequestsTest.php → app/Jobs/SubmitRegistrationRequest.php
- `{closure#3}()` --references--> `Devices`  [EXTRACTED]
  database/factories/DevicesFactory.php → app/Models/Devices.php
- `{closure#18}()` --references_constant--> `MaintenanceKind`  [EXTRACTED]
  tests/Feature/Services/MaintenanceScheduleTest.php → app/Enums/MaintenanceKind.php
- `{closure#13}()` --references_constant--> `MaintenanceLogStatus`  [EXTRACTED]
  tests/Feature/Livewire/MaintenanceLogs/MaintenanceWorkflowTest.php → app/Enums/MaintenanceLogStatus.php

## Import Cycles
- None detected.

## Communities (253 total, 172 thin omitted)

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
Cohesion: 0.07
Nodes (48): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+40 more)

### Community 7 - "MaintenanceLogsTest.php"
Cohesion: 0.22
Nodes (14): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#15}(), {closure#2}(), {closure#3}() (+6 more)

### Community 8 - "FortifyServiceProvider.php"
Cohesion: 0.17
Nodes (3): LimitFailedApiAuthentication, {closure#5}(), {closure#6}()

### Community 9 - ".resolvedEquipmentType"
Cohesion: 0.17
Nodes (6): MaintenanceBlocker, InactiveType, NeedsClassification, NoChecklist, NotActive, {closure#7}()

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
Cohesion: 0.12
Nodes (22): {closure#10}(), {closure#12}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+14 more)

### Community 15 - "Running an Agent Team"
Cohesion: 0.22
Nodes (8): Driving the team, Enable it, Limitations, Onboarding, Playbook, Running an Agent Team, Team, subagent or neither?, Team Tips

### Community 16 - "Unreleased"
Cohesion: 0.33
Nodes (5): Added, Changed, Changelog, Fixed, Unreleased

### Community 18 - "ChecklistResponseType"
Cohesion: 0.12
Nodes (11): ChecklistResponseType, ComponentStatus, Number, PassFail, TaskDone, Text, YesNo, {closure#8}() (+3 more)

### Community 22 - "RegistrationSendApiTest.php"
Cohesion: 0.22
Nodes (17): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+9 more)

### Community 63 - "App\Models\Devices"
Cohesion: 0.15
Nodes (21): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#10}() (+13 more)

### Community 64 - "TableWorkbook.php"
Cohesion: 0.05
Nodes (4): {closure#2}(), ExportsTables, TableWorkbook, ExportingTestPage

### Community 65 - "ChecklistTemplateItems"
Cohesion: 0.22
Nodes (4): {closure#1}(), {closure#2}(), ChecklistTemplateItems, ChecklistTemplateSections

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

### Community 100 - "ImsItemMappings/Index.php"
Cohesion: 0.10
Nodes (5): RefreshFromIms, {closure#4}(), {closure#5}(), {closure#6}(), ImsSyncAlreadyRunning

### Community 101 - "ColumnSortingTest.php"
Cohesion: 0.15
Nodes (11): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#23}(), {closure#4}(), {closure#9}() (+3 more)

### Community 102 - "App\Services\Documents\ChecklistDocument"
Cohesion: 0.12
Nodes (9): PrintColumn, Left, Right, {closure#9}(), {closure#1}(), {closure#12}(), {closure#4}(), {closure#5}() (+1 more)

### Community 103 - "App\Livewire\Forms\MaintenanceLogForm"
Cohesion: 0.10
Nodes (7): ChecklistTemplateFields, ImsItemTypeMappings, MaintenanceActions, MaintenanceLogFields, MaintenanceLogItems, {closure#2}(), RegistrationRequests

### Community 104 - "RegistrationOutbox"
Cohesion: 0.06
Nodes (6): SendRegistrationRequestsController, ImsClient, {closure#2}(), ImsDeviceSync, {closure#4}(), RegistrationOutbox

### Community 108 - "Devices"
Cohesion: 0.08
Nodes (5): {closure#1}(), Devices, {closure#2}(), {closure#1}(), {closure#3}()

### Community 109 - "Illuminate\Support\Collection"
Cohesion: 0.24
Nodes (3): {closure#3}(), AdministrativeAreaService, {closure#3}()

### Community 110 - "Index"
Cohesion: 0.12
Nodes (8): MaintenanceWorkFilter, All, DueSoon, InProgress, NeverServiced, Overdue, Pending, Index

### Community 111 - "RegistrationStatus"
Cohesion: 0.17
Nodes (7): RegistrationStatus, Failed, Linked, NotRequired, Pending, Rejected, Submitted

### Community 112 - "MaintenanceLogs.php"
Cohesion: 0.61
Nodes (7): cancelAsAdmin(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), pendingLogOf()

### Community 113 - "MaintenanceScheduleTest.php"
Cohesion: 0.13
Nodes (26): MaintenanceKind, FollowUp, Scheduled, {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+18 more)

### Community 115 - "DocumentSettingsTest.php"
Cohesion: 0.09
Nodes (20): {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#25}(), {closure#26}(), {closure#27}() (+12 more)

### Community 116 - "DocumentBuilderTest.php"
Cohesion: 0.13
Nodes (20): {closure#10}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}() (+12 more)

### Community 118 - "MaintenanceWorkflowTest.php"
Cohesion: 0.09
Nodes (24): MaintenanceLogStatus, Cancelled, Completed, Draft, Pending, {closure#10}(), {closure#12}(), {closure#13}() (+16 more)

### Community 119 - "ImsDocumentStatus"
Cohesion: 0.16
Nodes (8): ImsDocumentStatus, Active, Disposed, Draft, Renewed, Returned, Transferred, DevicesFactory

### Community 124 - "checklist-templates/show.blade.php"
Cohesion: 0.12
Nodes (14): activate, checklist-templates.edit, checklist-templates.field-edit, checklist-templates.item-edit, checklist-templates.section-edit, deactivate, livewire.checklist-templates.items-table, moveFieldDown (+6 more)

### Community 128 - "equipment-types/index.blade.php"
Cohesion: 0.50
Nodes (3): equipment-types.edit, sort, toggleActive

### Community 130 - "ims-item-mappings/index.blade.php"
Cohesion: 0.50
Nodes (3): ims-item-mappings.edit, devices.refresh-from-ims, sort

### Community 131 - "MaintenanceFrequency"
Cohesion: 0.18
Nodes (7): MaintenanceFrequency, Annual, Monthly, Quarterly, SemiAnnual, EquipmentTypesFactory, {closure#12}()

### Community 134 - "RegistrationOutboxTest.php"
Cohesion: 0.20
Nodes (14): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#19}(), {closure#2}(), {closure#4}() (+6 more)

### Community 136 - "ShowTest.php"
Cohesion: 0.28
Nodes (10): {closure#2}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}() (+2 more)

### Community 137 - "startDraft"
Cohesion: 0.05
Nodes (65): {closure#5}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+57 more)

### Community 142 - "Devices/DevicesTest.php"
Cohesion: 0.09
Nodes (12): DeviceStatusFilter, Due, Loggable, NeedsClassification, ReadOnly, {closure#4}(), {closure#1}(), {closure#2}() (+4 more)

### Community 144 - "ChecklistFieldSource"
Cohesion: 0.22
Nodes (6): ChecklistFieldSource, DeviceModel, DeviceSerial, FinishedAt, StartedAt, Text

### Community 145 - "App\Livewire\ChecklistTemplates\Show"
Cohesion: 0.05
Nodes (12): ItemEdit, {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#9}(), Show (+4 more)

### Community 146 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 147 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.08
Nodes (9): DocumentBody, ComputerMaintenanceLegacy, ChecklistTemplateFieldsFactory, ChecklistTemplateSectionsFactory, DocumentTemplatesFactory, ImsItemTypeMappingsFactory, MaintenanceActionsFactory, MaintenanceLogFieldsFactory (+1 more)

### Community 152 - "App\Enums\MaintenanceFrequency"
Cohesion: 0.19
Nodes (8): {closure#2}(), {closure#3}(), {closure#3}(), {closure#4}(), {closure#20}(), {closure#21}(), {closure#22}(), {closure#5}()

### Community 153 - "bootstrap/app.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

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

### Community 166 - "checklistState"
Cohesion: 0.33
Nodes (8): checklistState(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#35}(), {closure#43}(), {closure#5}(), ownAndForeignChecklist()

### Community 169 - "Devices/Index.php"
Cohesion: 0.16
Nodes (8): DeviceSource, Ims, Unregistered, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}()

### Community 178 - "App\Services\RegistrationOutbox"
Cohesion: 0.10
Nodes (15): {closure#3}(), callSend(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+7 more)

### Community 185 - "App\Models\MaintenanceLogs"
Cohesion: 0.15
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), MaintenanceLogForm

### Community 186 - "AppServiceProvider.php"
Cohesion: 0.17
Nodes (4): AppServiceProvider, {closure#1}(), {closure#2}(), {closure#3}()

### Community 190 - "PendingReasonPreset"
Cohesion: 0.15
Nodes (10): PendingReasonPreset, AwaitingParts, CustodianUnavailable, InUse, NeedsRepair, NoPower, NotLocated, NoUtilities (+2 more)

### Community 194 - "Database\Seeders\ComputerMaintenanceChecklistSeeder"
Cohesion: 0.20
Nodes (4): {closure#1}(), ComputerMaintenanceChecklistSeeder, DemoDataSeeder, EquipmentTypesSeeder

### Community 195 - "Database\Factories\MaintenanceLogsFactory"
Cohesion: 0.18
Nodes (5): DeviceCondition, NeedsRepair, Serviceable, Unserviceable, {closure#1}()

### Community 196 - "MaintenanceWorkListTest.php"
Cohesion: 0.30
Nodes (9): {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), listedDevice(), listedNames() (+1 more)

### Community 197 - ".logoDataUri"
Cohesion: 0.67
Nodes (3): {closure#2}(), {closure#8}(), defaultLogoDataUri()

### Community 198 - "IssueApiToken.php"
Cohesion: 0.13
Nodes (5): IssueApiToken, RefreshDueDatesCommand, RegistrationsCommand, RevokeApiToken, SyncImsCommand

### Community 206 - "Livewire\Form"
Cohesion: 0.15
Nodes (4): FieldEdit, SectionEdit, ChecklistTemplateFieldForm, ChecklistTemplateSectionForm

### Community 207 - "TelescopeServiceProvider.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 208 - "ImsItemMappingsTest.php"
Cohesion: 0.36
Nodes (6): {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), fakeImsItems()

### Community 209 - "ComponentsTest.php"
Cohesion: 0.07
Nodes (9): ApiAbility, SendRegistrationRequests, Breadcrumbs, {closure#2}(), {closure#4}(), {closure#1}(), {closure#2}(), {closure#3}() (+1 more)

### Community 210 - "ChecklistAnswer"
Cohesion: 0.12
Nodes (12): ChecklistAnswer, Done, Fail, Functional, NeedsReplacement, No, NonFunctional, NotApplicable (+4 more)

### Community 212 - "ChecklistDocument"
Cohesion: 0.26
Nodes (5): ChecklistTemplateDocumentController, Controller, MaintenanceLogDocumentController, ChecklistDocument, {closure#2}()

### Community 219 - "CancelMaintenanceTest.php"
Cohesion: 0.27
Nodes (4): cancellableDevice(), {closure#2}(), {closure#6}(), {closure#7}()

### Community 220 - "ExportColumnType"
Cohesion: 0.18
Nodes (8): ExportColumnType, Date, DateTime, Decimal, Integer, Money, SignedInteger, Text

### Community 221 - "UnregisteredDeviceForm.php"
Cohesion: 0.13
Nodes (3): ProfileValidationRules, Profile, Security

### Community 225 - "MaintenanceActionType"
Cohesion: 0.20
Nodes (7): MaintenanceActionType, Cleaned, Escalated, Other, PartReplaced, Repaired, SoftwareUpdated

### Community 226 - "PasswordValidationRules"
Cohesion: 0.16
Nodes (4): ResetUserPassword, PasswordValidationRules, Logout, DeleteUserForm

### Community 245 - "templateWithLogo"
Cohesion: 0.31
Nodes (9): {closure#19}(), {closure#20}(), {closure#21}(), {closure#24}(), {closure#28}(), {closure#34}(), {closure#9}(), logoFiles() (+1 more)

### Community 246 - "Closure"
Cohesion: 0.22
Nodes (7): {closure#1}(), ValidatesAdministrativeArea, {closure#1}(), {closure#10}(), {closure#8}(), {closure#9}(), {closure#19}()

## Knowledge Gaps
- **137 isolated node(s):** `Left`, `Right`, `All`, `DueSoon`, `InProgress` (+132 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 888 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **172 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Devices` connect `Devices` to `Create`, `Database\Seeders\ComputerMaintenanceChecklistSeeder`, `ImsItemMappings/Index.php`, `App\Livewire\Forms\MaintenanceLogForm`, `Edit`, `Devices/Index.php`, `.resolvedEquipmentType`, `RegistrationOutbox`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Devices/Index.php`, `RegistrationStatus`, `App\Services\RegistrationOutbox`, `Models/DevicesTest.php`, `Index`, `Carbon\CarbonImmutable`, `App\Models\Devices`?**
  _High betweenness centrality (0.044) - this node is a cross-community bridge._
- **What connects `Left`, `Right`, `All` to the rest of the system?**
  _137 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._
- **Why does `ChecklistTemplates` connect `App\Livewire\ChecklistTemplates\Show` to `ChecklistTemplateItems`, `Create`, `App\Services\Documents\ChecklistDocument`, `Database\Seeders\ComputerMaintenanceChecklistSeeder`, `App\Livewire\Forms\MaintenanceLogForm`, `ShowTest.php`, `.resolvedEquipmentType`, `Devices/Index.php`, `Livewire\Form`, `.render`, `ChecklistResponseType`, `Illuminate\Database\Eloquent\Factories\Factory`, `ChecklistDocument`, `DocumentBuilderTest.php`, `ChecklistTemplateForm`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **Should `datetime-picker.js` be split into smaller, more focused modules?**
  _Cohesion score 0.07246376811594203 - nodes in this community are weakly interconnected._
- **Why does `RecordUnregistered` connect `UnregisteredDeviceForm` to `Devices/Index.php`?**
  _High betweenness centrality (0.019) - this node is a cross-community bridge._
- **Should `RefreshFromImsTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.06526806526806526 - nodes in this community are weakly interconnected._