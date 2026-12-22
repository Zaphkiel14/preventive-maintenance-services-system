# Graph Report - preventive-maintenance-services-system  (2026-12-22)

## Corpus Check
- 299 files · ~86,820 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 18, .example 1, .neon 1)

## Summary
- 2125 nodes · 4262 edges · 228 communities (74 shown, 154 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 337 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `b3baf33e`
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
- App\Models\Devices
- FortifyServiceProvider.php
- ChecklistFieldSource
- Illuminate\Http\Client\Request
- require
- require-dev
- App\Services\Documents\ChecklistDocument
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
- SendRegistrationRequestsTest.php
- TableWorkbook.php
- Carbon\CarbonImmutable
- composer.json
- config
- psr-4
- laravel
- App\Livewire\ImsItemMappings\Index
- PasswordValidationRules
- ColumnSortingTest.php
- templateWithLogo
- Illuminate\Database\Eloquent\Factories\HasFactory
- RegistrationOutbox
- ChecklistTemplates
- Devices
- Illuminate\Support\Collection
- Database\Seeders\ComputerMaintenanceChecklistSeeder
- RegistrationStatus
- Breadcrumbs
- ImsDocumentStatus
- Illuminate\Database\Eloquent\Collection
- DocumentSettingsTest.php
- DocumentBuilderTest.php
- create.blade.php
- MaintenanceLogItems
- Index
- maintenance-logs/edit.blade.php
- ChecklistTemplateItems
- checklist-templates/show.blade.php
- items-table.blade.php
- equipment-types/index.blade.php
- ims-item-mappings/index.blade.php
- Illuminate\Database\Eloquent\Factories\Factory
- Index
- MaintenanceActionType
- MaintenanceLogForm.php
- DocumentTemplateForm.php
- ShowTest.php
- ComputerChecklistLogTest.php
- Livewire\Livewire
- App\Models\MaintenanceLogs
- AppServiceProvider.php
- Devices/DevicesTest.php
- App\Support\Breadcrumbs
- App\Livewire\Devices\Index
- Illuminate\Support\Facades\Schema
- 2026_12_18_033305_create_ims_item_type_mappings_table.php
- App\Livewire\Forms\ImsItemMappingForm
- SubmitRegistrationRequest
- bootstrap/app.php
- devices/index.blade.php
- clearTypeOverride
- 2026_11_26_143822_create_telescope_entries_table.php
- RegistrationRequestsFactory
- TablePdf.php
- Show
- App\Enums\MaintenanceFrequency
- 0001_01_01_000001_create_cache_table.php
- 2026_12_18_040008_add_external_ref_and_reason_to_registration_requests_table.php
- 2026_12_18_040356_add_is_admin_to_users_table.php
- 2026_12_18_033307_create_checklist_templates_table.php
- 2026_12_18_033309_create_checklist_template_items_table.php
- 2026_12_18_033310_create_maintenance_logs_table.php
- Illuminate\Database\Migrations\Migration
- 2026_12_18_033312_create_maintenance_actions_table.php
- Breadcrumbs
- Illuminate\Database\Eloquent\Relations\HasMany
- .logoDataUri
- App\Models\User
- App\Services\RegistrationOutbox
- IssueApiToken.php
- DatabaseSeederTest.php
- ChecklistDocumentAbuseTest.php
- ImsClient
- ImsItemMappingsTest.php
- DocumentTemplates
- refresh
- App\Livewire\EquipmentTypes\Edit
- FortifyServiceProvider
- ComputerMaintenanceChecklistSeederTest.php
- Closure
- 2026_12_22_134035_create_document_templates_table.php
- 2026_12_22_134045_add_document_columns_to_checklist_templates_table.php
- 2026_12_22_134047_add_section_columns_to_checklist_template_items_table.php
- 2026_12_22_134049_add_checklist_document_columns_to_maintenance_logs_table.php
- 2026_12_22_134051_add_position_to_users_table.php
- 2026_12_18_033306_create_devices_table.php
- 2026_12_18_033313_create_registration_requests_table.php
- document-settings/index.blade.php
- 2026_12_22_134042_create_maintenance_log_fields_table.php
- Database\Factories\MaintenanceLogsFactory
- TelescopeServiceProvider.php
- ChecklistTemplatesFactory
- ChecklistAnswer
- ChecklistDocument
- document-settings/edit.blade.php
- ExportColumnType
- ChecklistTemplateItemForm
- App\Livewire\Concerns\SortsTable
- SortsTable
- Tests\TestCase
- computer-maintenance-checklist.blade.php
- MaintenanceLogs

## God Nodes (most connected - your core abstractions)
1. `ChecklistTemplates` - 48 edges
2. `Devices` - 39 edges
3. `startDraft()` - 35 edges
4. `desktopWithComputerChecklist()` - 31 edges
5. `RegistrationOutbox` - 29 edges
6. `MaintenanceLogs` - 29 edges
7. `Show` - 28 edges
8. `seededComputerChecklist()` - 26 edges
9. `AdministrativeAreaService` - 23 edges
10. `User` - 23 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `ChecklistTemplates`  [EXTRACTED]
  database/factories/ChecklistTemplatesFactory.php → app/Models/ChecklistTemplates.php
- `{closure#3}()` --references--> `Devices`  [EXTRACTED]
  database/factories/DevicesFactory.php → app/Models/Devices.php
- `{closure#4}()` --calls--> `SubmitRegistrationRequest`  [INFERRED]
  tests/Feature/Api/SendRegistrationRequestsTest.php → app/Jobs/SubmitRegistrationRequest.php
- `{closure#8}()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/MaintenanceLogs/MaintenanceLogsTest.php → app/Enums/MaintenanceFrequency.php
- `{closure#1}()` --references_constant--> `DeviceStatusFilter`  [EXTRACTED]
  tests/Feature/Livewire/Devices/DevicesTest.php → app/Enums/DeviceStatusFilter.php

## Import Cycles
- None detected.

## Communities (228 total, 154 thin omitted)

### Community 0 - "UnregisteredDeviceForm"
Cohesion: 0.17
Nodes (3): ValidatesAdministrativeArea, RecordUnregistered, UnregisteredDeviceForm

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
Cohesion: 0.08
Nodes (28): register(), arcPath(), barPath(), chart(), DATE_KEYS, formatter(), linePath(), num() (+20 more)

### Community 6 - "RefreshFromImsTest.php"
Cohesion: 0.07
Nodes (46): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+38 more)

### Community 7 - "App\Models\Devices"
Cohesion: 0.14
Nodes (14): {closure#1}(), {closure#2}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#2}(), {closure#3}() (+6 more)

### Community 8 - "FortifyServiceProvider.php"
Cohesion: 0.17
Nodes (3): LimitFailedApiAuthentication, {closure#5}(), {closure#6}()

### Community 9 - "ChecklistFieldSource"
Cohesion: 0.22
Nodes (6): ChecklistFieldSource, DeviceModel, DeviceSerial, FinishedAt, StartedAt, Text

### Community 10 - "Illuminate\Http\Client\Request"
Cohesion: 0.09
Nodes (23): {closure#3}(), {closure#3}(), {closure#4}(), {closure#11}(), {closure#9}(), {closure#10}(), {closure#11}(), {closure#12}() (+15 more)

### Community 11 - "require"
Cohesion: 0.14
Nodes (14): require, barryvdh/laravel-dompdf, laravel/chisel, laravel/fortify, laravel/framework, laravel/sanctum, laravel/telescope, laravel/tinker (+6 more)

### Community 12 - "require-dev"
Cohesion: 0.15
Nodes (13): require-dev, fakerphp/faker, fruitcake/laravel-debugbar, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint (+5 more)

### Community 13 - "App\Services\Documents\ChecklistDocument"
Cohesion: 0.18
Nodes (3): {closure#2}(), {closure#3}(), {closure#5}()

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
Cohesion: 0.13
Nodes (11): ChecklistResponseType, ComponentStatus, Number, PassFail, TaskDone, Text, YesNo, {closure#8}() (+3 more)

### Community 22 - "RegistrationSendApiTest.php"
Cohesion: 0.27
Nodes (15): {closure#10}(), {closure#11}(), {closure#12}(), {closure#14}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+7 more)

### Community 63 - "SendRegistrationRequestsTest.php"
Cohesion: 0.24
Nodes (14): callSend(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+6 more)

### Community 64 - "TableWorkbook.php"
Cohesion: 0.05
Nodes (4): {closure#2}(), ExportsTables, TableWorkbook, ExportingTestPage

### Community 65 - "Carbon\CarbonImmutable"
Cohesion: 0.16
Nodes (4): SyncImsCommand, RefreshFromIms, {closure#2}(), ImsDeviceSync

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

### Community 100 - "PasswordValidationRules"
Cohesion: 0.13
Nodes (5): ResetUserPassword, PasswordValidationRules, Logout, DeleteUserForm, Security

### Community 101 - "ColumnSortingTest.php"
Cohesion: 0.08
Nodes (18): MaintenanceFrequency, Annual, Monthly, Quarterly, SemiAnnual, EquipmentTypesFactory, {closure#10}(), {closure#11}() (+10 more)

### Community 102 - "templateWithLogo"
Cohesion: 0.29
Nodes (10): {closure#19}(), {closure#20}(), {closure#21}(), {closure#24}(), {closure#28}(), {closure#34}(), {closure#7}(), {closure#9}() (+2 more)

### Community 103 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.14
Nodes (5): ChecklistTemplateFields, ImsItemTypeMappings, MaintenanceActions, MaintenanceLogFields, RegistrationRequests

### Community 104 - "RegistrationOutbox"
Cohesion: 0.15
Nodes (3): SendRegistrationRequestsController, {closure#4}(), RegistrationOutbox

### Community 107 - "ChecklistTemplates"
Cohesion: 0.07
Nodes (8): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#9}(), Show, ChecklistTemplates

### Community 109 - "Illuminate\Support\Collection"
Cohesion: 0.09
Nodes (6): {closure#4}(), Index, AdministrativeAreaService, {closure#3}(), {closure#5}(), {closure#6}()

### Community 110 - "Database\Seeders\ComputerMaintenanceChecklistSeeder"
Cohesion: 0.22
Nodes (4): DocumentBody, ComputerMaintenanceLegacy, {closure#1}(), ComputerMaintenanceChecklistSeeder

### Community 111 - "RegistrationStatus"
Cohesion: 0.22
Nodes (7): RegistrationStatus, Failed, Linked, NotRequired, Pending, Rejected, Submitted

### Community 112 - "Breadcrumbs"
Cohesion: 0.10
Nodes (4): ProfileValidationRules, ApiAbility, SendRegistrationRequests, Profile

### Community 113 - "ImsDocumentStatus"
Cohesion: 0.16
Nodes (8): ImsDocumentStatus, Active, Disposed, Draft, Renewed, Returned, Transferred, DevicesFactory

### Community 115 - "DocumentSettingsTest.php"
Cohesion: 0.08
Nodes (19): {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#25}(), {closure#26}(), {closure#27}() (+11 more)

### Community 116 - "DocumentBuilderTest.php"
Cohesion: 0.12
Nodes (21): {closure#2}(), {closure#10}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}() (+13 more)

### Community 118 - "MaintenanceLogItems"
Cohesion: 0.20
Nodes (3): MaintenanceLogItems, {closure#1}(), MaintenanceLogItemsFactory

### Community 122 - "ChecklistTemplateItems"
Cohesion: 0.22
Nodes (4): {closure#1}(), {closure#2}(), ChecklistTemplateItems, ChecklistTemplateSections

### Community 124 - "checklist-templates/show.blade.php"
Cohesion: 0.12
Nodes (14): activate, checklist-templates.edit, checklist-templates.field-edit, checklist-templates.item-edit, checklist-templates.section-edit, deactivate, livewire.checklist-templates.items-table, moveFieldDown (+6 more)

### Community 128 - "equipment-types/index.blade.php"
Cohesion: 0.50
Nodes (3): equipment-types.edit, sort, toggleActive

### Community 130 - "ims-item-mappings/index.blade.php"
Cohesion: 0.50
Nodes (3): ims-item-mappings.edit, devices.refresh-from-ims, sort

### Community 131 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.17
Nodes (5): ChecklistTemplateFieldsFactory, ChecklistTemplateSectionsFactory, DocumentTemplatesFactory, ImsItemTypeMappingsFactory, MaintenanceLogFieldsFactory

### Community 132 - "Index"
Cohesion: 0.15
Nodes (3): Edit, Index, ChecklistTemplateForm

### Community 133 - "MaintenanceActionType"
Cohesion: 0.14
Nodes (8): MaintenanceActionType, Cleaned, Escalated, Other, PartReplaced, Repaired, SoftwareUpdated, MaintenanceActionsFactory

### Community 134 - "MaintenanceLogForm.php"
Cohesion: 0.15
Nodes (4): FieldEdit, SectionEdit, ChecklistTemplateFieldForm, ChecklistTemplateSectionForm

### Community 136 - "ShowTest.php"
Cohesion: 0.35
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}(), itemLabels() (+1 more)

### Community 137 - "ComputerChecklistLogTest.php"
Cohesion: 0.07
Nodes (51): {closure#6}(), {closure#5}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+43 more)

### Community 138 - "Livewire\Livewire"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#2}(), PickerTestPage

### Community 139 - "App\Models\MaintenanceLogs"
Cohesion: 0.05
Nodes (26): MaintenanceBlocker, InactiveType, NeedsClassification, NoChecklist, NotActive, {closure#2}(), {closure#3}(), {closure#4}() (+18 more)

### Community 140 - "AppServiceProvider.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 142 - "Devices/DevicesTest.php"
Cohesion: 0.09
Nodes (12): DeviceStatusFilter, Due, Loggable, NeedsClassification, ReadOnly, {closure#4}(), {closure#1}(), {closure#2}() (+4 more)

### Community 145 - "App\Livewire\Devices\Index"
Cohesion: 0.17
Nodes (7): DeviceSource, Ims, Unregistered, {closure#3}(), {closure#5}(), {closure#6}(), {closure#3}()

### Community 152 - "SubmitRegistrationRequest"
Cohesion: 0.21
Nodes (3): SubmitRegistrationRequest, {closure#1}(), {closure#7}()

### Community 153 - "bootstrap/app.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 154 - "devices/index.blade.php"
Cohesion: 0.40
Nodes (4): clearFilters, devices.record-unregistered, devices.refresh-from-ims, sort

### Community 157 - "2026_11_26_143822_create_telescope_entries_table.php"
Cohesion: 0.38
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), down(), getConnection(), up()

### Community 159 - "TablePdf.php"
Cohesion: 0.16
Nodes (4): {closure#2}(), TablePdf, PdfLimits, PdfPageNumbers

### Community 161 - "App\Enums\MaintenanceFrequency"
Cohesion: 0.19
Nodes (8): {closure#2}(), {closure#3}(), {closure#3}(), {closure#4}(), {closure#20}(), {closure#21}(), {closure#22}(), {closure#5}()

### Community 168 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.15
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 173 - ".logoDataUri"
Cohesion: 0.67
Nodes (3): {closure#2}(), {closure#8}(), defaultLogoDataUri()

### Community 181 - "IssueApiToken.php"
Cohesion: 0.19
Nodes (5): IssueApiToken, RegistrationsCommand, RevokeApiToken, {closure#13}(), {closure#15}()

### Community 183 - "DatabaseSeederTest.php"
Cohesion: 0.14
Nodes (3): DatabaseSeeder, DemoDataSeeder, EquipmentTypesSeeder

### Community 184 - "ChecklistDocumentAbuseTest.php"
Cohesion: 0.07
Nodes (8): checklistState(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#35}(), {closure#43}(), {closure#5}(), ownAndForeignChecklist()

### Community 187 - "ImsItemMappingsTest.php"
Cohesion: 0.36
Nodes (6): {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), fakeImsItems()

### Community 188 - "DocumentTemplates"
Cohesion: 0.24
Nodes (3): {closure#1}(), DocumentTemplates, {closure#29}()

### Community 194 - "ComputerMaintenanceChecklistSeederTest.php"
Cohesion: 0.12
Nodes (9): PrintColumn, Left, Right, {closure#9}(), {closure#1}(), {closure#12}(), {closure#4}(), {closure#5}() (+1 more)

### Community 195 - "Closure"
Cohesion: 0.40
Nodes (4): {closure#1}(), {closure#1}(), {closure#5}(), {closure#4}()

### Community 206 - "Database\Factories\MaintenanceLogsFactory"
Cohesion: 0.13
Nodes (9): DeviceCondition, NeedsRepair, Serviceable, Unserviceable, MaintenanceLogStatus, Completed, Draft, {closure#1}() (+1 more)

### Community 207 - "TelescopeServiceProvider.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 210 - "ChecklistAnswer"
Cohesion: 0.12
Nodes (12): ChecklistAnswer, Done, Fail, Functional, NeedsReplacement, No, NonFunctional, NotApplicable (+4 more)

### Community 212 - "ChecklistDocument"
Cohesion: 0.33
Nodes (4): ChecklistTemplateDocumentController, Controller, MaintenanceLogDocumentController, ChecklistDocument

### Community 214 - "ExportColumnType"
Cohesion: 0.18
Nodes (8): ExportColumnType, Date, DateTime, Decimal, Integer, Money, SignedInteger, Text

## Knowledge Gaps
- **113 isolated node(s):** `document-settings.edit`, `duplicate`, `Annual`, `Monthly`, `Quarterly` (+108 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 798 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **154 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `ChecklistTemplates` connect `ChecklistTemplates` to `Illuminate\Database\Eloquent\Factories\Factory`, `Index`, `MaintenanceLogForm.php`, `App\Livewire\ImsItemMappings\Index`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `ShowTest.php`, `App\Models\MaintenanceLogs`, `App\Services\Documents\ChecklistDocument`, `Database\Factories\MaintenanceLogsFactory`, `Database\Seeders\ComputerMaintenanceChecklistSeeder`, `ChecklistTemplatesFactory`, `ChecklistResponseType`, `App\Models\EquipmentTypes`, `ChecklistDocument`, `DocumentBuilderTest.php`, `ChecklistTemplateItems`, `TablePdf.php`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._
- **What connects `document-settings.edit`, `duplicate`, `Annual` to the rest of the system?**
  _113 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._
- **Why does `User` connect `App\Models\User` to `PasswordValidationRules`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `AppServiceProvider.php`, `TelescopeServiceProvider.php`, `Breadcrumbs`, `IssueApiToken.php`, `PasswordResetTest.php`, `SecurityTest.php`?**
  _High betweenness centrality (0.031) - this node is a cross-community bridge._
- **Should `datetime-picker.js` be split into smaller, more focused modules?**
  _Cohesion score 0.07610993657505286 - nodes in this community are weakly interconnected._
- **Why does `ImsClient` connect `ImsClient` to `RegistrationOutbox`, `Carbon\CarbonImmutable`, `Illuminate\Http\Client\Request`, `App\Livewire\ImsItemMappings\Index`?**
  _High betweenness centrality (0.023) - this node is a cross-community bridge._
- **Should `RefreshFromImsTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.06696428571428571 - nodes in this community are weakly interconnected._