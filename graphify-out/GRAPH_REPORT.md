# Graph Report - preventive-maintenance-services-system  (2026-12-22)

## Corpus Check
- 254 files · ~70,118 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 18, .example 1, .neon 1)

## Summary
- 1664 nodes · 3117 edges · 198 communities (60 shown, 138 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 131 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `af0a2a60`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- AppServiceProvider
- scripts
- ImsDeviceSync
- package.json
- Illuminate\Database\Schema\Blueprint
- datetime-picker.js
- AdministrativeAreaServiceTest.php
- Devices.php
- FortifyServiceProvider.php
- Illuminate\Database\Eloquent\Factories\Factory
- Illuminate\Http\Client\Request
- require
- require-dev
- RegistrationOutboxTest.php
- RegistrationOutboxTest.php
- Running an Agent Team
- Unreleased
- console.php
- profile.blade.php
- RegistrationSendApiTest.php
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
- Livewire\Component
- PasswordValidationRules
- ColumnSortingTest.php
- ImsClient
- App\Models\EquipmentTypes
- RegistrationOutbox
- App\Models\ChecklistTemplates
- ExportColumnType
- AdministrativeAreaService
- App\Livewire\Devices\Index
- ItemEdit.php
- Breadcrumbs
- ImsDocumentStatus
- RegistrationRequestsFactory
- App\Livewire\Concerns\ExportsTables
- create.blade.php
- Devices
- ChecklistAnswer
- maintenance-logs/edit.blade.php
- TableWorkbook
- checklist-templates/index.blade.php
- show.blade.php
- equipment-types/index.blade.php
- ims-item-mappings/index.blade.php
- App\Models\EquipmentTypes
- DeviceStatusFilter
- App\Livewire\Forms\ImsItemMappingForm
- Database\Factories\MaintenanceLogsFactory
- App\Enums\MaintenanceFrequency
- TelescopeServiceProvider.php
- AppServiceProvider.php
- MaintenanceLogsTest.php
- MaintenanceLogForm
- Devices/DevicesTest.php
- Profile.php
- RegistrationStatus
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- Edit
- SubmitRegistrationRequest
- bootstrap/app.php
- devices/index.blade.php
- clearTypeOverride
- 2026_11_26_143822_create_telescope_entries_table.php
- Database\Factories\DevicesFactory
- MaintenanceActionType
- 0001_01_01_000001_create_cache_table.php
- 2026_12_18_040008_add_external_ref_and_reason_to_registration_requests_table.php
- 2026_12_18_040356_add_is_admin_to_users_table.php
- 2026_12_18_033307_create_checklist_templates_table.php
- 2026_12_18_033309_create_checklist_template_items_table.php
- 2026_12_18_033310_create_maintenance_logs_table.php
- 2026_12_18_033311_create_maintenance_log_items_table.php
- 2026_12_18_033312_create_maintenance_actions_table.php
- MaintenanceFrequency
- ExportsTables
- App\Models\User
- Tests\TestCase
- EquipmentTypes
- DatabaseSeeder.php
- IssueApiToken.php
- App\Services\RegistrationOutbox
- SortsTable
- DatabaseSeederTest.php
- Livewire\Livewire
- ImsItemMappingsTest.php
- MaintenanceBlocker
- refresh
- FortifyServiceProvider
- App\Http\Middleware\LimitFailedApiAuthentication
- 2026_12_22_112251_create_personal_access_tokens_table.php
- Closure

## God Nodes (most connected - your core abstractions)
1. `Devices` - 39 edges
2. `MaintenanceLogs` - 31 edges
3. `RegistrationOutbox` - 29 edges
4. `AdministrativeAreaService` - 25 edges
5. `User` - 24 edges
6. `ImsClient` - 21 edges
7. `EquipmentTypes` - 21 edges
8. `ChecklistTemplates` - 20 edges
9. `fakeAreaHierarchy()` - 20 edges
10. `MaintenanceLogForm` - 19 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `Devices`  [EXTRACTED]
  database/factories/DevicesFactory.php → app/Models/Devices.php
- `{closure#4}()` --calls--> `SubmitRegistrationRequest`  [INFERRED]
  tests/Feature/Api/SendRegistrationRequestsTest.php → app/Jobs/SubmitRegistrationRequest.php
- `{closure#1}()` --references--> `ChecklistTemplates`  [EXTRACTED]
  database/factories/ChecklistTemplatesFactory.php → app/Models/ChecklistTemplates.php
- `{closure#1}()` --references_constant--> `DeviceStatusFilter`  [EXTRACTED]
  tests/Feature/Livewire/Devices/DevicesTest.php → app/Enums/DeviceStatusFilter.php
- `{closure#1}()` --references_constant--> `DeviceCondition`  [EXTRACTED]
  database/factories/MaintenanceLogsFactory.php → app/Enums/DeviceCondition.php

## Import Cycles
- None detected.

## Communities (198 total, 138 thin omitted)

### Community 1 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 2 - "ImsDeviceSync"
Cohesion: 0.16
Nodes (4): SyncImsCommand, RefreshFromIms, {closure#2}(), ImsDeviceSync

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
Cohesion: 0.05
Nodes (48): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+40 more)

### Community 7 - "Devices.php"
Cohesion: 0.26
Nodes (12): {closure#10}(), {closure#11}(), {closure#12}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 8 - "FortifyServiceProvider.php"
Cohesion: 0.22
Nodes (3): {closure#5}(), {closure#6}(), {closure#3}()

### Community 9 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.10
Nodes (8): ChecklistResponseType, Number, PassFail, Text, YesNo, ChecklistTemplateItemsFactory, ImsItemTypeMappingsFactory, MaintenanceLogItemsFactory

### Community 10 - "Illuminate\Http\Client\Request"
Cohesion: 0.12
Nodes (9): {closure#3}(), {closure#3}(), {closure#4}(), {closure#11}(), {closure#9}(), {closure#15}(), {closure#17}(), {closure#18}() (+1 more)

### Community 11 - "require"
Cohesion: 0.14
Nodes (14): require, barryvdh/laravel-dompdf, laravel/chisel, laravel/fortify, laravel/framework, laravel/sanctum, laravel/telescope, laravel/tinker (+6 more)

### Community 12 - "require-dev"
Cohesion: 0.15
Nodes (13): require-dev, fakerphp/faker, fruitcake/laravel-debugbar, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint (+5 more)

### Community 13 - "RegistrationOutboxTest.php"
Cohesion: 0.23
Nodes (11): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#19}(), {closure#2}(), {closure#5}() (+3 more)

### Community 14 - "RegistrationOutboxTest.php"
Cohesion: 0.14
Nodes (20): {closure#10}(), {closure#12}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#19}() (+12 more)

### Community 15 - "Running an Agent Team"
Cohesion: 0.22
Nodes (8): Driving the team, Enable it, Limitations, Onboarding, Playbook, Running an Agent Team, Team, subagent or neither?, Team Tips

### Community 16 - "Unreleased"
Cohesion: 0.33
Nodes (5): Added, Changed, Changelog, Fixed, Unreleased

### Community 22 - "RegistrationSendApiTest.php"
Cohesion: 0.11
Nodes (31): ApiAbility, SendRegistrationRequests, callSend(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}() (+23 more)

### Community 63 - "TablePdf.php"
Cohesion: 0.16
Nodes (4): {closure#2}(), TablePdf, PdfLimits, PdfPageNumbers

### Community 65 - "Show"
Cohesion: 0.06
Nodes (4): Index, Index, Show, Index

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

### Community 70 - "Livewire\Component"
Cohesion: 0.15
Nodes (3): Show, Appearance, ImsSyncAlreadyRunning

### Community 100 - "PasswordValidationRules"
Cohesion: 0.14
Nodes (5): ResetUserPassword, PasswordValidationRules, Logout, DeleteUserForm, Security

### Community 101 - "ColumnSortingTest.php"
Cohesion: 0.15
Nodes (10): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#16}(), {closure#23}(), {closure#9}(), expectOrder() (+2 more)

### Community 103 - "App\Models\EquipmentTypes"
Cohesion: 0.12
Nodes (6): ChecklistTemplateItems, ImsItemTypeMappings, MaintenanceActions, MaintenanceLogItems, MaintenanceLogs, RegistrationRequests

### Community 104 - "RegistrationOutbox"
Cohesion: 0.14
Nodes (4): SendRegistrationRequestsController, Controller, {closure#4}(), RegistrationOutbox

### Community 107 - "App\Models\ChecklistTemplates"
Cohesion: 0.07
Nodes (17): {closure#1}(), {closure#2}(), {closure#4}(), Show, ChecklistTemplates, {closure#2}(), ChecklistTemplatesFactory, {closure#1}() (+9 more)

### Community 108 - "ExportColumnType"
Cohesion: 0.14
Nodes (8): ExportColumnType, Date, DateTime, Decimal, Integer, Money, SignedInteger, Text

### Community 109 - "AdministrativeAreaService"
Cohesion: 0.09
Nodes (6): {closure#4}(), Index, AdministrativeAreaService, {closure#3}(), {closure#5}(), {closure#6}()

### Community 110 - "App\Livewire\Devices\Index"
Cohesion: 0.19
Nodes (8): DeviceSource, Ims, Unregistered, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}()

### Community 112 - "Breadcrumbs"
Cohesion: 0.26
Nodes (3): Breadcrumbs, {closure#2}(), {closure#4}()

### Community 113 - "ImsDocumentStatus"
Cohesion: 0.16
Nodes (8): ImsDocumentStatus, Active, Disposed, Draft, Renewed, Returned, Transferred, DevicesFactory

### Community 119 - "ChecklistAnswer"
Cohesion: 0.18
Nodes (7): ChecklistAnswer, Fail, No, Pass, Yes, {closure#4}(), {closure#5}()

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
Nodes (3): ims-item-mappings.edit, devices.refresh-from-ims, sort

### Community 131 - "App\Models\EquipmentTypes"
Cohesion: 0.16
Nodes (4): Edit, Edit, ChecklistTemplateForm, EquipmentTypeForm

### Community 132 - "DeviceStatusFilter"
Cohesion: 0.25
Nodes (7): DeviceStatusFilter, Due, Loggable, NeedsClassification, ReadOnly, {closure#4}(), {closure#1}()

### Community 135 - "Database\Factories\MaintenanceLogsFactory"
Cohesion: 0.12
Nodes (9): DeviceCondition, NeedsRepair, Serviceable, Unserviceable, MaintenanceLogStatus, Completed, Draft, {closure#1}() (+1 more)

### Community 136 - "App\Enums\MaintenanceFrequency"
Cohesion: 0.18
Nodes (8): {closure#2}(), {closure#3}(), {closure#3}(), {closure#4}(), {closure#20}(), {closure#21}(), {closure#22}(), {closure#5}()

### Community 137 - "TelescopeServiceProvider.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 138 - "AppServiceProvider.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 139 - "MaintenanceLogsTest.php"
Cohesion: 0.26
Nodes (13): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#15}(), {closure#2}(), {closure#3}() (+5 more)

### Community 140 - "MaintenanceLogForm"
Cohesion: 0.16
Nodes (3): {closure#2}(), MaintenanceLogForm, Create

### Community 142 - "Devices/DevicesTest.php"
Cohesion: 0.12
Nodes (5): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), listedDeviceIds()

### Community 145 - "RegistrationStatus"
Cohesion: 0.09
Nodes (10): RegistrationStatus, Failed, Linked, NotRequired, Pending, Rejected, Submitted, ValidatesAdministrativeArea (+2 more)

### Community 152 - "SubmitRegistrationRequest"
Cohesion: 0.19
Nodes (5): SubmitRegistrationRequest, {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 153 - "bootstrap/app.php"
Cohesion: 0.21
Nodes (3): {closure#1}(), {closure#2}(), {closure#4}()

### Community 154 - "devices/index.blade.php"
Cohesion: 0.40
Nodes (4): clearFilters, devices.record-unregistered, devices.refresh-from-ims, sort

### Community 157 - "2026_11_26_143822_create_telescope_entries_table.php"
Cohesion: 0.38
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), down(), getConnection(), up()

### Community 161 - "MaintenanceActionType"
Cohesion: 0.13
Nodes (8): MaintenanceActionType, Cleaned, Escalated, Other, PartReplaced, Repaired, SoftwareUpdated, MaintenanceActionsFactory

### Community 170 - "MaintenanceFrequency"
Cohesion: 0.19
Nodes (6): MaintenanceFrequency, Annual, Monthly, Quarterly, SemiAnnual, EquipmentTypesFactory

### Community 181 - "IssueApiToken.php"
Cohesion: 0.19
Nodes (5): IssueApiToken, RegistrationsCommand, RevokeApiToken, {closure#13}(), {closure#15}()

### Community 186 - "Livewire\Livewire"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#2}(), PickerTestPage

### Community 187 - "ImsItemMappingsTest.php"
Cohesion: 0.36
Nodes (6): {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), fakeImsItems()

### Community 188 - "MaintenanceBlocker"
Cohesion: 0.19
Nodes (6): MaintenanceBlocker, InactiveType, NeedsClassification, NoChecklist, NotActive, {closure#3}()

### Community 195 - "Closure"
Cohesion: 0.33
Nodes (4): {closure#1}(), {closure#19}(), {closure#4}(), {closure#4}()

## Knowledge Gaps
- **86 isolated node(s):** `Date`, `DateTime`, `Decimal`, `Integer`, `Money` (+81 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 642 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **138 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `App\Models\User` to `PasswordValidationRules`, `App\Livewire\Forms\ImsItemMappingForm`, `App\Models\EquipmentTypes`, `TelescopeServiceProvider.php`, `AppServiceProvider.php`, `PasswordResetTest.php`, `IssueApiToken.php`, `ProfileUpdateTest.php`, `SecurityTest.php`?**
  _High betweenness centrality (0.054) - this node is a cross-community bridge._
- **What connects `Date`, `DateTime`, `Decimal` to the rest of the system?**
  _86 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._
- **Why does `Devices` connect `Devices` to `Database\Factories\DevicesFactory`, `ImsDeviceSync`, `Livewire\Component`, `Devices.php`, `App\Models\EquipmentTypes`, `Database\Factories\MaintenanceLogsFactory`, `Illuminate\Database\Eloquent\Factories\Factory`, `MaintenanceLogForm`, `EquipmentTypes`, `Models/DevicesTest.php`, `ChecklistAnswer`, `MaintenanceBlocker`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `datetime-picker.js` be split into smaller, more focused modules?**
  _Cohesion score 0.07610993657505286 - nodes in this community are weakly interconnected._
- **Why does `EquipmentTypes` connect `EquipmentTypes` to `Database\Factories\DevicesFactory`, `Show`, `App\Models\EquipmentTypes`, `App\Models\EquipmentTypes`, `Illuminate\Database\Eloquent\Factories\Factory`, `MaintenanceFrequency`, `App\Models\ChecklistTemplates`, `ImsDocumentStatus`, `DatabaseSeeder.php`, `MaintenanceBlocker`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Should `AdministrativeAreaServiceTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.052289815447710185 - nodes in this community are weakly interconnected._