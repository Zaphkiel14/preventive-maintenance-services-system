<?php

use App\Http\Controllers\ChecklistTemplateDocumentController;
use App\Http\Controllers\MaintenanceLogDocumentController;
use App\Http\Controllers\VisitSheetController;
use App\Livewire\ChecklistTemplates;
use App\Livewire\Dashboard;
use App\Livewire\Devices;
use App\Livewire\DocumentSettings;
use App\Livewire\EquipmentTypes;
use App\Livewire\ImsItemMappings;
use App\Livewire\Maintenance;
use App\Livewire\MaintenanceLogs;
use App\Livewire\Problems;
use App\Livewire\Reports;
use App\Livewire\Schedule;
use App\Livewire\Users;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route(auth()->check() ? 'dashboard' : 'login'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');

    Route::name('schedule.')->group(function () {
        Route::livewire('schedule', Schedule\Index::class)->name('index');
        Route::get('schedule/visits/{visit}/sheet', VisitSheetController::class)->middleware('throttle:30,1')->name('visit-sheet');
    });

    Route::name('devices.')->group(function () {
        Route::livewire('devices', Devices\Index::class)->name('index');
        Route::livewire('devices/{device}', Devices\Show::class)->name('show');
    });

    Route::name('maintenance.')->group(function () {
        Route::livewire('maintenance', Maintenance\Index::class)->name('index');
    });

    Route::name('maintenance-logs.')->group(function () {
        Route::livewire('maintenance-logs', MaintenanceLogs\Index::class)->name('index');
        Route::livewire('devices/{device}/maintenance/new', MaintenanceLogs\Create::class)->name('create');
        Route::livewire('maintenance-logs/{log}/edit', MaintenanceLogs\Edit::class)->name('edit');
        Route::livewire('maintenance-logs/{log}', MaintenanceLogs\Show::class)->name('show');
        Route::get('maintenance-logs/{log}/document', MaintenanceLogDocumentController::class)->middleware('throttle:30,1')->name('document');
    });

    Route::name('problems.')->group(function () {
        Route::livewire('problems', Problems\Index::class)->name('index');
    });

    Route::name('reports.')->group(function () {
        Route::livewire('reports', Reports\Index::class)->name('index');
    });

    Route::middleware('can:manage-users')->name('users.')->group(function () {
        Route::livewire('users', Users\Index::class)->name('index');
    });

    Route::middleware('can:manage-maintenance-setup')->name('equipment-types.')->group(function () {
        Route::livewire('equipment-types', EquipmentTypes\Index::class)->name('index');
    });

    Route::middleware('can:manage-maintenance-setup')->name('ims-item-mappings.')->group(function () {
        Route::livewire('ims-item-mappings', ImsItemMappings\Index::class)->name('index');
    });

    Route::middleware('can:manage-maintenance-setup')->name('checklist-templates.')->group(function () {
        Route::livewire('checklist-templates', ChecklistTemplates\Index::class)->name('index');
        Route::livewire('checklist-templates/{template}', ChecklistTemplates\Show::class)->name('show');
        Route::get('checklist-templates/{template}/document', ChecklistTemplateDocumentController::class)->middleware('throttle:30,1')->name('document');
    });

    Route::middleware('can:manage-maintenance-setup')->name('document-settings.')->group(function () {
        Route::livewire('document-settings', DocumentSettings\Index::class)->name('index');
    });
});

require __DIR__.'/settings.php';
