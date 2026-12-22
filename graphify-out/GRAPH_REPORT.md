# Graph Report - preventive-maintenance-services-system  (2026-12-22)

## Corpus Check
- 235 files · ~62,050 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 18, .example 1, .neon 1)

## Summary
- 1434 nodes · 2561 edges · 178 communities (47 shown, 131 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 68 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `f72244eb`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Livewire\Component
- scripts
- MaintenanceLogs
- package.json
- Illuminate\Database\Schema\Blueprint
- datetime-picker.js
- Illuminate\Database\Eloquent\Factories\HasFactory
- Devices.php
- FortifyServiceProvider.php
- Index
- require
- require-dev
- Illuminate\Database\Eloquent\Relations\BelongsTo
- RegistrationOutboxTest.php
- Running an Agent Team
- Unreleased
- profile.blade.php
- Controller.php
- header.blade.php
- partials.head
- card.blade.php
- simple.blade.php
- split.blade.php
- appearance.blade.php
- security.blade.php
- TablePdf.php
- Show
- composer.json
- config
- psr-4
- laravel
- App\Livewire\Concerns\ExportsTables
- ChecklistResponseType
- App\Models\EquipmentTypes
- MaintenanceLogsTest.php
- RegistrationStatus
- Show
- DatabaseSeederTest.php
- Index
- ChecklistTemplatesFactory
- RegistrationOutbox
- web.php
- ImsDocumentStatus
- AppServiceProvider.php
- EquipmentTypesTest.php
- TableWorkbook
- create.blade.php
- Devices
- Index
- maintenance-logs/edit.blade.php
- MaintenanceActionsFactory.php
- checklist-templates/index.blade.php
- show.blade.php
- equipment-types/index.blade.php
- ims-item-mappings/index.blade.php
- ImsClient
- Livewire\Component
- Livewire\Form
- Database\Factories\MaintenanceLogsFactory
- App\Enums\MaintenanceFrequency
- TelescopeServiceProvider.php
- ImsDeviceSync.php
- ChecklistTemplateItemForm
- Devices/DevicesTest.php
- RecordUnregistered
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- ExportsTables
- App\Models\ChecklistTemplates
- TestCase.php
- ChecklistTemplates
- ChecklistAnswer
- devices/index.blade.php
- clearTypeOverride
- 2026_11_26_143822_create_telescope_entries_table.php
- MaintenanceActionType
- SyncImsCommand.php
- MaintenanceBlocker
- Edit
- 0001_01_01_000001_create_cache_table.php
- 2026_12_18_040008_add_external_ref_and_reason_to_registration_requests_table.php
- 2026_12_18_040356_add_is_admin_to_users_table.php
- 2026_12_18_033307_create_checklist_templates_table.php
- 2026_12_18_033309_create_checklist_template_items_table.php
- 2026_12_18_033310_create_maintenance_logs_table.php
- 2026_12_18_033311_create_maintenance_log_items_table.php
- 2026_12_18_033312_create_maintenance_actions_table.php
- Create
- ExportColumnType
- Edit
- FortifyServiceProvider
- Closure
- bootstrap/app.php

## God Nodes (most connected - your core abstractions)
1. `Devices` - 50 edges
2. `MaintenanceLogs` - 31 edges
3. `RegistrationOutbox` - 22 edges
4. `EquipmentTypes` - 21 edges
5. `ImsClient` - 21 edges
6. `User` - 20 edges
7. `ChecklistTemplates` - 20 edges
8. `MaintenanceFrequency` - 19 edges
9. `MaintenanceLogForm` - 19 edges
10. `TableWorkbook` - 18 edges

## Surprising Connections (you probably didn't know these)
- `{closure#19}()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/ColumnSortingTest.php → app/Enums/MaintenanceFrequency.php
- `sortPage()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/ColumnSortingTest.php → app/Enums/MaintenanceFrequency.php
- `{closure#3}()` --references--> `Devices`  [EXTRACTED]
  database/factories/DevicesFactory.php → app/Models/Devices.php
- `{closure#1}()` --references_constant--> `DeviceCondition`  [EXTRACTED]
  database/factories/MaintenanceLogsFactory.php → app/Enums/DeviceCondition.php
- `{closure#1}()` --references_constant--> `DeviceStatusFilter`  [EXTRACTED]
  tests/Feature/Livewire/Devices/DevicesTest.php → app/Enums/DeviceStatusFilter.php

## Import Cycles
- None detected.

## Communities (178 total, 131 thin omitted)

### Community 0 - "Livewire\Component"
Cohesion: 0.17
Nodes (4): ResetUserPassword, PasswordValidationRules, Logout, DeleteUserForm

### Community 1 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 2 - "MaintenanceLogs"
Cohesion: 0.12
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), MaintenanceLogForm, Show, MaintenanceLogs

### Community 3 - "package.json"
Cohesion: 0.08
Nodes (33): dependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.7, @tailwindcss/vite@^4.1.11, vite@npm:@voidzero-dev/vite-plus-core@8.4.0, vite-plus@1.9.0, devDependencies (+25 more)

### Community 4 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 5 - "datetime-picker.js"
Cohesion: 0.08
Nodes (28): register(), arcPath(), barPath(), chart(), DATE_KEYS, formatter(), linePath(), num() (+20 more)

### Community 7 - "Devices.php"
Cohesion: 0.25
Nodes (12): {closure#1}(), {closure#2}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+4 more)

### Community 8 - "FortifyServiceProvider.php"
Cohesion: 0.18
Nodes (3): {closure#5}(), {closure#6}(), {closure#3}()

### Community 11 - "require"
Cohesion: 0.14
Nodes (14): require, barryvdh/laravel-dompdf, laravel/chisel, laravel/fortify, laravel/framework, laravel/sanctum, laravel/telescope, laravel/tinker (+6 more)

### Community 12 - "require-dev"
Cohesion: 0.15
Nodes (13): require-dev, fakerphp/faker, fruitcake/laravel-debugbar, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint (+5 more)

### Community 14 - "RegistrationOutboxTest.php"
Cohesion: 0.05
Nodes (38): DeviceSource, Ims, Unregistered, SubmitRegistrationRequest, {closure#3}(), {closure#5}(), {closure#6}(), {closure#3}() (+30 more)

### Community 15 - "Running an Agent Team"
Cohesion: 0.22
Nodes (8): Driving the team, Enable it, Limitations, Onboarding, Playbook, Running an Agent Team, Team, subagent or neither?, Team Tips

### Community 16 - "Unreleased"
Cohesion: 0.33
Nodes (5): Added, Changed, Changelog, Fixed, Unreleased

### Community 63 - "TablePdf.php"
Cohesion: 0.16
Nodes (4): {closure#2}(), TablePdf, PdfLimits, PdfPageNumbers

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

### Community 100 - "ChecklistResponseType"
Cohesion: 0.14
Nodes (7): ChecklistResponseType, Number, PassFail, Text, YesNo, ChecklistTemplateItems, ChecklistTemplateItemsFactory

### Community 103 - "MaintenanceLogsTest.php"
Cohesion: 0.08
Nodes (20): MaintenanceFrequency, Annual, Monthly, Quarterly, SemiAnnual, EquipmentTypes, EquipmentTypesFactory, {closure#1}() (+12 more)

### Community 104 - "RegistrationStatus"
Cohesion: 0.17
Nodes (7): RegistrationStatus, Failed, Linked, NotRequired, Pending, Rejected, Submitted

### Community 107 - "Show"
Cohesion: 0.18
Nodes (4): {closure#1}(), {closure#2}(), {closure#4}(), Show

### Community 108 - "DatabaseSeederTest.php"
Cohesion: 0.07
Nodes (5): RegistrationRequestsFactory, UserFactory, DatabaseSeeder, DemoDataSeeder, EquipmentTypesSeeder

### Community 109 - "Index"
Cohesion: 0.14
Nodes (3): SortsTable, {closure#4}(), Index

### Community 111 - "RegistrationOutbox"
Cohesion: 0.20
Nodes (3): RegistrationRequests, {closure#3}(), RegistrationOutbox

### Community 113 - "ImsDocumentStatus"
Cohesion: 0.17
Nodes (8): ImsDocumentStatus, Active, Disposed, Draft, Renewed, Returned, Transferred, DevicesFactory

### Community 114 - "AppServiceProvider.php"
Cohesion: 0.23
Nodes (3): AppServiceProvider, {closure#1}(), {closure#2}()

### Community 115 - "EquipmentTypesTest.php"
Cohesion: 0.06
Nodes (12): Breadcrumbs, {closure#2}(), {closure#4}(), {closure#1}(), {closure#2}(), PickerTestPage, {closure#2}(), {closure#4}() (+4 more)

### Community 118 - "Devices"
Cohesion: 0.10
Nodes (3): {closure#1}(), Devices, {closure#3}()

### Community 122 - "MaintenanceActionsFactory.php"
Cohesion: 0.21
Nodes (3): ImsItemTypeMappings, ImsItemTypeMappingsFactory, MaintenanceActionsFactory

### Community 124 - "checklist-templates/index.blade.php"
Cohesion: 0.40
Nodes (4): checklist-templates.edit, activate, deactivate, sort

### Community 126 - "show.blade.php"
Cohesion: 0.33
Nodes (5): activate, checklist-templates.item-edit, deactivate, moveDown, moveUp

### Community 128 - "equipment-types/index.blade.php"
Cohesion: 0.50
Nodes (3): equipment-types.edit, sort, toggleActive

### Community 130 - "ims-item-mappings/index.blade.php"
Cohesion: 0.50
Nodes (3): ims-item-mappings.edit, sort, syncNow

### Community 135 - "Database\Factories\MaintenanceLogsFactory"
Cohesion: 0.13
Nodes (9): DeviceCondition, NeedsRepair, Serviceable, Unserviceable, MaintenanceLogStatus, Completed, Draft, {closure#1}() (+1 more)

### Community 136 - "App\Enums\MaintenanceFrequency"
Cohesion: 0.19
Nodes (8): {closure#2}(), {closure#3}(), {closure#3}(), {closure#4}(), {closure#20}(), {closure#21}(), {closure#22}(), {closure#5}()

### Community 137 - "TelescopeServiceProvider.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 142 - "Devices/DevicesTest.php"
Cohesion: 0.06
Nodes (23): DeviceStatusFilter, Due, Loggable, NeedsClassification, ReadOnly, {closure#4}(), {closure#10}(), {closure#11}() (+15 more)

### Community 150 - "App\Models\ChecklistTemplates"
Cohesion: 0.35
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}(), itemLabels() (+1 more)

### Community 152 - "ChecklistTemplates"
Cohesion: 0.19
Nodes (3): ChecklistTemplates, {closure#2}(), {closure#1}()

### Community 153 - "ChecklistAnswer"
Cohesion: 0.22
Nodes (6): ChecklistAnswer, Fail, No, Pass, Yes, {closure#5}()

### Community 154 - "devices/index.blade.php"
Cohesion: 0.50
Nodes (3): clearFilters, devices.record-unregistered, sort

### Community 157 - "2026_11_26_143822_create_telescope_entries_table.php"
Cohesion: 0.38
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), down(), getConnection(), up()

### Community 158 - "MaintenanceActionType"
Cohesion: 0.22
Nodes (7): MaintenanceActionType, Cleaned, Escalated, Other, PartReplaced, Repaired, SoftwareUpdated

### Community 160 - "MaintenanceBlocker"
Cohesion: 0.20
Nodes (6): MaintenanceBlocker, InactiveType, NeedsClassification, NoChecklist, NotActive, {closure#1}()

### Community 171 - "ExportColumnType"
Cohesion: 0.15
Nodes (8): ExportColumnType, Date, DateTime, Decimal, Integer, Money, SignedInteger, Text

### Community 175 - "Closure"
Cohesion: 0.40
Nodes (3): {closure#19}(), {closure#4}(), {closure#4}()

## Knowledge Gaps
- **83 isolated node(s):** `checklist-templates.item-edit`, `deactivate`, `activate`, `moveUp`, `moveDown` (+78 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 587 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **131 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Devices` connect `Devices` to `MaintenanceBlocker`, `MaintenanceLogs`, `Livewire\Component`, `Livewire\Form`, `Devices.php`, `MaintenanceLogsTest.php`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `Create`, `ImsDeviceSync.php`, `Database\Factories\MaintenanceLogsFactory`, `RegistrationStatus`, `Models/DevicesTest.php`, `RegistrationOutbox`, `App\Services\RegistrationOutbox`, `RecordUnregistered`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **What connects `checklist-templates.item-edit`, `deactivate`, `activate` to the rest of the system?**
  _83 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `MaintenanceLogs` be split into smaller, more focused modules?**
  _Cohesion score 0.12307692307692308 - nodes in this community are weakly interconnected._
- **Why does `TableWorkbook` connect `TableWorkbook` to `TableWorkbook.php`, `App\Livewire\Concerns\ExportsTables`, `ExportColumnType`, `TableExportTest.php`, `Closure`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._
- **Why does `User` connect `Illuminate\Database\Eloquent\Factories\HasFactory` to `Livewire\Component`, `DashboardTest.php`, `TelescopeServiceProvider.php`, `PasswordResetTest.php`, `DatabaseSeederTest.php`, `web.php`, `AppServiceProvider.php`?**
  _High betweenness centrality (0.025) - this node is a cross-community bridge._
- **Should `datetime-picker.js` be split into smaller, more focused modules?**
  _Cohesion score 0.07610993657505286 - nodes in this community are weakly interconnected._