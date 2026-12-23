<?php

namespace App\Services\Documents;

use App\Models\MaintenanceVisitDevices;
use App\Models\MaintenanceVisits;
use App\Support\PdfLimits;
use App\Support\PdfPageNumbers;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

/**
 * The printed sheet of a planned visit, A4 portrait, for the technician to take along.
 *
 * @phpstan-type SheetDevice array{description: string, property_number: string, serial_number: string, room: string, custodian: string, done: bool, unavailable: bool}
 */
class VisitSheet
{
    public function make(MaintenanceVisits $visit, string $generatedBy): DomPdf
    {
        PdfLimits::raise();

        $pdf = Pdf::loadView('pdf.visit-sheet', $this->data($visit, $generatedBy))->setPaper('a4', 'portrait');

        PdfPageNumbers::add($pdf);

        return $pdf;
    }

    /**
     * What the view prints: plain values only, '' where nothing is recorded. A device is done once serviced on this
     * visit, and unavailable when it is not done and can no longer be serviced.
     *
     * @return array{entity: string, office: string, date: string, technician: string, note: string, generatedBy: string, generatedAt: string, devices: list<SheetDevice>}
     */
    public function data(MaintenanceVisits $visit, string $generatedBy): array
    {
        $visit->loadMissing(['assignee', 'visitDevices.device.equipmentType', 'visitDevices.device.itemTypeMapping.equipmentType']);

        return [
            'entity' => (string) config('app.name'),
            'office' => $visit->location ?? 'No office recorded',
            'date' => $visit->visit_on->format('F j, Y'),
            'technician' => $visit->assignee->name,
            'note' => (string) $visit->note,
            'generatedBy' => $generatedBy,
            'generatedAt' => now()->format('M d, Y h:i A'),
            'devices' => array_values($visit->visitDevices->map(function (MaintenanceVisitDevices $row): array {
                $device = $row->device;
                $done = $row->maintenance_log_id !== null;

                return [
                    'description' => (string) ($device->description ?: $device->brandAndModel()),
                    'property_number' => (string) $device->property_number,
                    'serial_number' => (string) $device->serial_number,
                    'room' => (string) $device->location_detail,
                    'custodian' => (string) $device->custodian_name,
                    'done' => $done,
                    'unavailable' => ! $done && ($device->trashed() || ! $device->isLoggable()),
                ];
            })->all()),
        ];
    }
}
