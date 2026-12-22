# Graph Report - preventive-maintenance-services-system  (2026-12-22)

## Corpus Check
- 232 files · ~58,425 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 18, .example 1, .neon 1)

## Summary
- 1371 nodes · 2417 edges · 162 communities (39 shown, 123 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 64 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `b36521bc`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Livewire\Component
- scripts
- MaintenanceLogForm
- package.json
- Illuminate\Database\Schema\Blueprint
- datetime-picker.js
- Illuminate\Database\Eloquent\Factories\HasFactory
- Devices.php
- FortifyServiceProvider.php
- PasswordResetTest.php
- MaintenanceFrequency
- require
- require-dev
- EquipmentTypes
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
- App\Livewire\Concerns\ExportsTables
- TableWorkbook.php
- Show
- composer.json
- config
- psr-4
- laravel
- RegistrationRequestsFactory
- ChecklistResponseType
- App\Models\User
- App\Models\EquipmentTypes
- MaintenanceLogsTest.php
- RegistrationStatus
- App\Models\ChecklistTemplates
- Index
- ChecklistTemplatesFactory
- RegistrationOutbox
- web.php
- ImsDocumentStatus
- AppServiceProvider.php
- EquipmentTypesTest.php
- DatabaseSeeder.php
- create.blade.php
- Devices
- Index
- maintenance-logs/edit.blade.php
- MaintenanceActionsFactory.php
- checklist-templates/index.blade.php
- show.blade.php
- equipment-types/index.blade.php
- ims-item-mappings/index.blade.php
- DatabaseSeederTest.php
- App\Models\EquipmentTypes
- Livewire\Form
- SyncImsCommand.php
- Index
- TelescopeServiceProvider.php
- ImsDeviceSync.php
- Database\Factories\DevicesFactory
- App\Livewire\Devices\Index
- Devices/DevicesTest.php
- Edit
- RecordUnregistered
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- Create
- devices/index.blade.php
- clearTypeOverride
- 2026_11_26_143822_create_telescope_entries_table.php
- 0001_01_01_000001_create_cache_table.php
- 2026_12_18_040008_add_external_ref_and_reason_to_registration_requests_table.php
- 2026_12_18_040356_add_is_admin_to_users_table.php
- 2026_12_18_033307_create_checklist_templates_table.php
- 2026_12_18_033309_create_checklist_template_items_table.php
- 2026_12_18_033310_create_maintenance_logs_table.php
- 2026_12_18_033311_create_maintenance_log_items_table.php
- 2026_12_18_033312_create_maintenance_actions_table.php

## God Nodes (most connected - your core abstractions)
1. `Devices` - 50 edges
2. `MaintenanceLogs` - 31 edges
3. `RegistrationOutbox` - 22 edges
4. `ImsClient` - 21 edges
5. `EquipmentTypes` - 21 edges
6. `ChecklistTemplates` - 20 edges
7. `User` - 20 edges
8. `MaintenanceLogForm` - 19 edges
9. `TableWorkbook` - 18 edges
10. `Show` - 18 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `Devices`  [EXTRACTED]
  database/factories/DevicesFactory.php → app/Models/Devices.php
- `{closure#8}()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/MaintenanceLogs/MaintenanceLogsTest.php → app/Enums/MaintenanceFrequency.php
- `{closure#1}()` --references_constant--> `DeviceCondition`  [EXTRACTED]
  database/factories/MaintenanceLogsFactory.php → app/Enums/DeviceCondition.php
- `{closure#1}()` --references--> `ChecklistTemplates`  [EXTRACTED]
  database/factories/ChecklistTemplatesFactory.php → app/Models/ChecklistTemplates.php
- `{closure#1}()` --references_constant--> `DeviceStatusFilter`  [EXTRACTED]
  tests/Feature/Livewire/Devices/DevicesTest.php → app/Enums/DeviceStatusFilter.php

## Import Cycles
- None detected.

## Communities (162 total, 123 thin omitted)

### Community 0 - "Livewire\Component"
Cohesion: 0.14
Nodes (5): ResetUserPassword, PasswordValidationRules, Logout, DeleteUserForm, Security

### Community 1 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 2 - "MaintenanceLogForm"
Cohesion: 0.14
Nodes (3): {closure#2}(), MaintenanceLogForm, MaintenanceLogs

### Community 3 - "package.json"
Cohesion: 0.08
Nodes (33): dependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.7, @tailwindcss/vite@^4.1.11, vite@npm:@voidzero-dev/vite-plus-core@8.4.0, vite-plus@1.9.0, devDependencies (+25 more)

### Community 4 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 5 - "datetime-picker.js"
Cohesion: 0.08
Nodes (28): register(), arcPath(), barPath(), chart(), DATE_KEYS, formatter(), linePath(), num() (+20 more)

### Community 6 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.18
Nodes (4): ChecklistTemplateItems, ImsItemTypeMappings, MaintenanceActions, MaintenanceLogItems

### Community 7 - "Devices.php"
Cohesion: 0.14
Nodes (13): {closure#1}(), {closure#2}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}() (+5 more)

### Community 8 - "FortifyServiceProvider.php"
Cohesion: 0.08
Nodes (7): AppServiceProvider, {closure#5}(), {closure#6}(), FortifyServiceProvider, {closure#1}(), {closure#2}(), {closure#3}()

### Community 10 - "MaintenanceFrequency"
Cohesion: 0.08
Nodes (14): ExportColumnType, Date, DateTime, Decimal, Integer, Money, SignedInteger, Text (+6 more)

### Community 11 - "require"
Cohesion: 0.14
Nodes (14): require, barryvdh/laravel-dompdf, laravel/chisel, laravel/fortify, laravel/framework, laravel/sanctum, laravel/telescope, laravel/tinker (+6 more)

### Community 12 - "require-dev"
Cohesion: 0.15
Nodes (13): require-dev, fakerphp/faker, fruitcake/laravel-debugbar, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint (+5 more)

### Community 14 - "RegistrationOutboxTest.php"
Cohesion: 0.06
Nodes (32): SubmitRegistrationRequest, {closure#3}(), {closure#3}(), {closure#4}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#14}() (+24 more)

### Community 15 - "Running an Agent Team"
Cohesion: 0.22
Nodes (8): Driving the team, Enable it, Limitations, Onboarding, Playbook, Running an Agent Team, Team, subagent or neither?, Team Tips

### Community 16 - "Unreleased"
Cohesion: 0.40
Nodes (4): Added, Changed, Changelog, Unreleased

### Community 63 - "App\Livewire\Concerns\ExportsTables"
Cohesion: 0.06
Nodes (7): {closure#2}(), ExportsTables, {closure#2}(), TablePdf, PdfLimits, PdfPageNumbers, ExportingTestPage

### Community 64 - "TableWorkbook.php"
Cohesion: 0.05
Nodes (3): TableWorkbook, {closure#4}(), {closure#4}()

### Community 65 - "Show"
Cohesion: 0.15
Nodes (6): MaintenanceBlocker, InactiveType, NeedsClassification, NoChecklist, NotActive, Show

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
Cohesion: 0.17
Nodes (6): ChecklistResponseType, Number, PassFail, Text, YesNo, ChecklistTemplateItemsFactory

### Community 102 - "App\Models\EquipmentTypes"
Cohesion: 0.18
Nodes (4): Edit, Edit, ChecklistTemplateForm, EquipmentTypeForm

### Community 103 - "MaintenanceLogsTest.php"
Cohesion: 0.05
Nodes (36): ChecklistAnswer, Fail, No, Pass, Yes, DeviceCondition, NeedsRepair, Serviceable (+28 more)

### Community 104 - "RegistrationStatus"
Cohesion: 0.17
Nodes (7): RegistrationStatus, Failed, Linked, NotRequired, Pending, Rejected, Submitted

### Community 107 - "App\Models\ChecklistTemplates"
Cohesion: 0.08
Nodes (16): {closure#1}(), {closure#2}(), {closure#4}(), Show, ChecklistTemplates, {closure#2}(), {closure#1}(), {closure#2}() (+8 more)

### Community 111 - "RegistrationOutbox"
Cohesion: 0.08
Nodes (6): RegistrationsCommand, RegistrationRequests, ImsClient, ImsDeviceSync, {closure#3}(), RegistrationOutbox

### Community 113 - "ImsDocumentStatus"
Cohesion: 0.17
Nodes (8): ImsDocumentStatus, Active, Disposed, Draft, Renewed, Returned, Transferred, DevicesFactory

### Community 115 - "EquipmentTypesTest.php"
Cohesion: 0.06
Nodes (12): Breadcrumbs, {closure#2}(), {closure#4}(), {closure#1}(), {closure#2}(), PickerTestPage, {closure#2}(), {closure#4}() (+4 more)

### Community 118 - "Devices"
Cohesion: 0.14
Nodes (3): {closure#3}(), Devices, {closure#1}()

### Community 122 - "MaintenanceActionsFactory.php"
Cohesion: 0.18
Nodes (3): ImsItemTypeMappingsFactory, MaintenanceActionsFactory, MaintenanceLogItemsFactory

### Community 124 - "checklist-templates/index.blade.php"
Cohesion: 0.50
Nodes (3): checklist-templates.edit, activate, deactivate

### Community 126 - "show.blade.php"
Cohesion: 0.33
Nodes (5): checklist-templates.item-edit, moveDown, moveUp, activate, deactivate

### Community 134 - "Livewire\Form"
Cohesion: 0.12
Nodes (4): ItemEdit, ChecklistTemplateItemForm, ImsItemMappingForm, Edit

### Community 137 - "TelescopeServiceProvider.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 139 - "Database\Factories\DevicesFactory"
Cohesion: 0.22
Nodes (4): DeviceSource, Ims, Unregistered, {closure#3}()

### Community 142 - "Devices/DevicesTest.php"
Cohesion: 0.09
Nodes (12): DeviceStatusFilter, Due, Loggable, NeedsClassification, ReadOnly, {closure#4}(), {closure#1}(), {closure#2}() (+4 more)

### Community 157 - "2026_11_26_143822_create_telescope_entries_table.php"
Cohesion: 0.38
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), down(), getConnection(), up()

## Knowledge Gaps
- **79 isolated node(s):** `Date`, `DateTime`, `Decimal`, `Integer`, `Money` (+74 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 564 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **123 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `App\Models\User` to `Livewire\Component`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `TelescopeServiceProvider.php`, `PasswordResetTest.php`, `SecurityTest.php`, `web.php`, `AppServiceProvider.php`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **What connects `Date`, `DateTime`, `Decimal` to the rest of the system?**
  _79 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Livewire\Component` be split into smaller, more focused modules?**
  _Cohesion score 0.1422924901185771 - nodes in this community are weakly interconnected._
- **Why does `Devices` connect `Devices` to `TableWorkbook.php`, `App\Models\EquipmentTypes`, `Livewire\Form`, `MaintenanceLogsTest.php`, `Devices.php`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `ImsDeviceSync.php`, `Database\Factories\DevicesFactory`, `RegistrationStatus`, `EquipmentTypes`, `RegistrationOutbox`, `RecordUnregistered`, `Create`?**
  _High betweenness centrality (0.040) - this node is a cross-community bridge._
- **Should `MaintenanceLogForm` be split into smaller, more focused modules?**
  _Cohesion score 0.1383399209486166 - nodes in this community are weakly interconnected._
- **Why does `MaintenanceLogs` connect `MaintenanceLogForm` to `App\Models\EquipmentTypes`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `MaintenanceLogsTest.php`, `Edit`, `Devices`, `MaintenanceActionsFactory.php`?**
  _High betweenness centrality (0.023) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._