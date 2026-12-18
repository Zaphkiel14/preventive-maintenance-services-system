<?php

use App\Livewire\ChecklistTemplates;
use App\Livewire\Devices;
use App\Livewire\EquipmentTypes;
use App\Livewire\ImsItemMappings;
use App\Livewire\MaintenanceLogs;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::name('devices.')->group(function () {
        Route::livewire('devices', Devices\Index::class)->name('index');
        Route::livewire('devices/{device}', Devices\Show::class)->name('show');
    });

    Route::name('maintenance-logs.')->group(function () {
        Route::livewire('devices/{device}/maintenance/new', MaintenanceLogs\Create::class)->name('create');
        Route::livewire('maintenance-logs/{log}/edit', MaintenanceLogs\Edit::class)->name('edit');
        Route::livewire('maintenance-logs/{log}', MaintenanceLogs\Show::class)->name('show');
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
    });
});

require __DIR__.'/settings.php';
