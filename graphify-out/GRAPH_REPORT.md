# Graph Report - preventive-maintenance-services-system  (2026-12-22)

## Corpus Check
- 239 files · ~65,862 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 18, .example 1, .neon 1)

## Summary
- 1524 nodes · 2759 edges · 190 communities (52 shown, 138 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 83 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `7b885d7f`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- AppServiceProvider.php
- scripts
- MaintenanceLogs
- package.json
- Illuminate\Database\Schema\Blueprint
- datetime-picker.js
- AdministrativeAreaServiceTest.php
- Devices.php
- FortifyServiceProvider.php
- Index
- require
- require-dev
- MaintenanceFrequency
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
- Index
- composer.json
- config
- psr-4
- laravel
- App\Livewire\Concerns\ExportsTables
- PasswordValidationRules
- ColumnSortingTest.php
- ChecklistAnswer
- App\Models\EquipmentTypes
- RegistrationOutbox
- App\Models\ChecklistTemplates
- RegistrationRequestsFactory
- AdministrativeAreaService
- App\Livewire\Devices\Index
- Show
- RecordUnregisteredLocationTest.php
- ImsDocumentStatus
- web.php
- TableWorkbook
- create.blade.php
- Devices
- RegistrationOutboxTest.php
- maintenance-logs/edit.blade.php
- Illuminate\Database\Eloquent\Factories\Factory
- checklist-templates/index.blade.php
- show.blade.php
- equipment-types/index.blade.php
- ims-item-mappings/index.blade.php
- Profile.php
- Livewire\Component
- Edit
- Database\Factories\MaintenanceLogsFactory
- App\Enums\MaintenanceFrequency
- TelescopeServiceProvider.php
- DatabaseSeeder.php
- MaintenanceLogsTest.php
- ChecklistResponseType
- Devices/DevicesTest.php
- Illuminate\Contracts\View\View
- UnregisteredDeviceForm
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- ExportsTables
- ChecklistTemplates
- TestCase.php
- DatabaseSeederTest.php
- Livewire\Form
- devices/index.blade.php
- clearTypeOverride
- 2026_11_26_143822_create_telescope_entries_table.php
- Index
- RegistrationStatus
- MaintenanceLogForm
- 0001_01_01_000001_create_cache_table.php
- 2026_12_18_040008_add_external_ref_and_reason_to_registration_requests_table.php
- 2026_12_18_040356_add_is_admin_to_users_table.php
- 2026_12_18_033307_create_checklist_templates_table.php
- 2026_12_18_033309_create_checklist_template_items_table.php
- 2026_12_18_033310_create_maintenance_logs_table.php
- 2026_12_18_033311_create_maintenance_log_items_table.php
- 2026_12_18_033312_create_maintenance_actions_table.php
- ChecklistTemplatesFactory
- DeviceStatusFilter
- ShowTest.php
- App\Models\User
- Closure
- bootstrap/app.php
- EquipmentTypes
- Edit
- RegistrationOutbox.php
- Create
- App\Livewire\Forms\ChecklistTemplateItemForm
- ImsItemMappingsTest.php
- AppServiceProvider
- FortifyServiceProvider
- MaintenanceBlocker

## God Nodes (most connected - your core abstractions)
1. `Devices` - 40 edges
2. `MaintenanceLogs` - 31 edges
3. `AdministrativeAreaService` - 23 edges
4. `RegistrationOutbox` - 22 edges
5. `ImsClient` - 21 edges
6. `EquipmentTypes` - 21 edges
7. `ChecklistTemplates` - 20 edges
8. `MaintenanceFrequency` - 19 edges
9. `MaintenanceLogForm` - 19 edges
10. `Show` - 18 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `Devices`  [EXTRACTED]
  database/factories/DevicesFactory.php → app/Models/Devices.php
- `{closure#19}()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/ColumnSortingTest.php → app/Enums/MaintenanceFrequency.php
- `sortPage()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/ColumnSortingTest.php → app/Enums/MaintenanceFrequency.php
- `{closure#8}()` --references_constant--> `MaintenanceFrequency`  [EXTRACTED]
  tests/Feature/Livewire/MaintenanceLogs/MaintenanceLogsTest.php → app/Enums/MaintenanceFrequency.php
- `{closure#1}()` --references_constant--> `DeviceCondition`  [EXTRACTED]
  database/factories/MaintenanceLogsFactory.php → app/Enums/DeviceCondition.php

## Import Cycles
- None detected.

## Communities (190 total, 138 thin omitted)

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

### Community 6 - "AdministrativeAreaServiceTest.php"
Cohesion: 0.21
Nodes (10): {closure#7}(), areaNamesInNewRequest(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#4}(), {closure#6}(), {closure#7}() (+2 more)

### Community 7 - "Devices.php"
Cohesion: 0.20
Nodes (11): {closure#10}(), {closure#11}(), {closure#12}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+3 more)

### Community 8 - "FortifyServiceProvider.php"
Cohesion: 0.18
Nodes (3): {closure#5}(), {closure#6}(), {closure#3}()

### Community 11 - "require"
Cohesion: 0.14
Nodes (14): require, barryvdh/laravel-dompdf, laravel/chisel, laravel/fortify, laravel/framework, laravel/sanctum, laravel/telescope, laravel/tinker (+6 more)

### Community 12 - "require-dev"
Cohesion: 0.15
Nodes (13): require-dev, fakerphp/faker, fruitcake/laravel-debugbar, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint (+5 more)

### Community 13 - "MaintenanceFrequency"
Cohesion: 0.19
Nodes (6): MaintenanceFrequency, Annual, Monthly, Quarterly, SemiAnnual, EquipmentTypesFactory

### Community 14 - "RegistrationOutboxTest.php"
Cohesion: 0.12
Nodes (22): {closure#10}(), {closure#11}(), {closure#12}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}() (+14 more)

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

### Community 100 - "PasswordValidationRules"
Cohesion: 0.17
Nodes (4): ResetUserPassword, PasswordValidationRules, Logout, DeleteUserForm

### Community 101 - "ColumnSortingTest.php"
Cohesion: 0.12
Nodes (14): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#21}(), {closure#22}(), {closure#23}() (+6 more)

### Community 102 - "ChecklistAnswer"
Cohesion: 0.15
Nodes (7): ChecklistAnswer, Fail, No, Pass, Yes, {closure#4}(), {closure#5}()

### Community 103 - "App\Models\EquipmentTypes"
Cohesion: 0.11
Nodes (5): ImsItemTypeMappings, MaintenanceActions, MaintenanceLogItems, RegistrationRequests, MaintenanceLogItemsFactory

### Community 104 - "RegistrationOutbox"
Cohesion: 0.06
Nodes (15): RegistrationsCommand, SyncImsCommand, ExportColumnType, Date, DateTime, Decimal, Integer, Money (+7 more)

### Community 107 - "App\Models\ChecklistTemplates"
Cohesion: 0.16
Nodes (4): {closure#1}(), {closure#2}(), {closure#4}(), Show

### Community 109 - "AdministrativeAreaService"
Cohesion: 0.07
Nodes (7): SortsTable, {closure#4}(), Index, AdministrativeAreaService, {closure#3}(), {closure#5}(), {closure#6}()

### Community 110 - "App\Livewire\Devices\Index"
Cohesion: 0.16
Nodes (8): DeviceSource, Ims, Unregistered, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}()

### Community 112 - "RecordUnregisteredLocationTest.php"
Cohesion: 0.25
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#8}(), filledUnregisteredModal() (+4 more)

### Community 113 - "ImsDocumentStatus"
Cohesion: 0.16
Nodes (8): ImsDocumentStatus, Active, Disposed, Draft, Renewed, Returned, Transferred, DevicesFactory

### Community 115 - "web.php"
Cohesion: 0.06
Nodes (6): Breadcrumbs, {closure#2}(), {closure#4}(), {closure#1}(), {closure#2}(), PickerTestPage

### Community 118 - "Devices"
Cohesion: 0.11
Nodes (4): {closure#3}(), {closure#1}(), Devices, {closure#1}()

### Community 119 - "RegistrationOutboxTest.php"
Cohesion: 0.07
Nodes (23): SubmitRegistrationRequest, {closure#3}(), {closure#3}(), {closure#4}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}() (+15 more)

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

### Community 131 - "Profile.php"
Cohesion: 0.17
Nodes (3): ProfileValidationRules, Profile, Security

### Community 135 - "Database\Factories\MaintenanceLogsFactory"
Cohesion: 0.13
Nodes (9): DeviceCondition, NeedsRepair, Serviceable, Unserviceable, MaintenanceLogStatus, Completed, Draft, {closure#1}() (+1 more)

### Community 136 - "App\Enums\MaintenanceFrequency"
Cohesion: 0.24
Nodes (5): {closure#2}(), {closure#3}(), {closure#3}(), {closure#4}(), {closure#20}()

### Community 137 - "TelescopeServiceProvider.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 139 - "MaintenanceLogsTest.php"
Cohesion: 0.13
Nodes (20): MaintenanceActionType, Cleaned, Escalated, Other, PartReplaced, Repaired, SoftwareUpdated, {closure#1}() (+12 more)

### Community 140 - "ChecklistResponseType"
Cohesion: 0.18
Nodes (6): ChecklistResponseType, Number, PassFail, Text, YesNo, ChecklistTemplateItemsFactory

### Community 142 - "Devices/DevicesTest.php"
Cohesion: 0.12
Nodes (4): {closure#2}(), {closure#3}(), {closure#4}(), listedDeviceIds()

### Community 150 - "ChecklistTemplates"
Cohesion: 0.17
Nodes (3): ChecklistTemplateItems, ChecklistTemplates, {closure#1}()

### Community 153 - "Livewire\Form"
Cohesion: 0.15
Nodes (3): Edit, ChecklistTemplateForm, EquipmentTypeForm

### Community 154 - "devices/index.blade.php"
Cohesion: 0.50
Nodes (3): clearFilters, devices.record-unregistered, sort

### Community 157 - "2026_11_26_143822_create_telescope_entries_table.php"
Cohesion: 0.38
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), down(), getConnection(), up()

### Community 160 - "RegistrationStatus"
Cohesion: 0.12
Nodes (8): RegistrationStatus, Failed, Linked, NotRequired, Pending, Rejected, Submitted, {closure#3}()

### Community 172 - "DeviceStatusFilter"
Cohesion: 0.22
Nodes (8): DeviceStatusFilter, Due, Loggable, NeedsClassification, ReadOnly, {closure#4}(), {closure#1}(), {closure#5}()

### Community 173 - "ShowTest.php"
Cohesion: 0.28
Nodes (10): {closure#2}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}() (+2 more)

### Community 176 - "Closure"
Cohesion: 0.24
Nodes (5): {closure#1}(), ValidatesAdministrativeArea, {closure#19}(), {closure#4}(), {closure#4}()

### Community 185 - "ImsItemMappingsTest.php"
Cohesion: 0.36
Nodes (6): {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), fakeImsItems()

### Community 188 - "MaintenanceBlocker"
Cohesion: 0.33
Nodes (5): MaintenanceBlocker, InactiveType, NeedsClassification, NoChecklist, NotActive

## Knowledge Gaps
- **83 isolated node(s):** `Fail`, `No`, `Pass`, `Yes`, `Date` (+78 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 610 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **138 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `App\Models\User` to `AppServiceProvider.php`, `PasswordValidationRules`, `App\Models\EquipmentTypes`, `TelescopeServiceProvider.php`, `PasswordResetTest.php`, `ProfileUpdateTest.php`, `SecurityTest.php`?**
  _High betweenness centrality (0.037) - this node is a cross-community bridge._
- **What connects `Fail`, `No`, `Pass` to the rest of the system?**
  _83 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._
- **Why does `ImsClient` connect `RegistrationOutbox` to `Illuminate\Contracts\View\View`, `RegistrationOutboxTest.php`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._
- **Should `datetime-picker.js` be split into smaller, more focused modules?**
  _Cohesion score 0.07610993657505286 - nodes in this community are weakly interconnected._
- **Why does `Devices` connect `Devices` to `RegistrationStatus`, `Livewire\Component`, `ChecklistAnswer`, `App\Models\EquipmentTypes`, `Devices.php`, `RegistrationOutbox`, `Database\Factories\MaintenanceLogsFactory`, `Models/DevicesTest.php`, `RegistrationOutbox.php`, `Create`?**
  _High betweenness centrality (0.019) - this node is a cross-community bridge._
- **Should `require` be split into smaller, more focused modules?**
  _Cohesion score 0.14285714285714285 - nodes in this community are weakly interconnected._