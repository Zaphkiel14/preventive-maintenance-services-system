<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceLogs;
use App\Services\Documents\ChecklistDocument;
use Illuminate\Http\Response;

/**
 * The printed checklist of a completed maintenance log. Anyone signed in may open it, as they may the log itself.
 */
class MaintenanceLogDocumentController extends Controller
{
    public function __invoke(MaintenanceLogs $log, ChecklistDocument $document): Response
    {
        abort_unless($log->hasDocument(), 404);

        return $document->forLog($log)->stream("maintenance-checklist-{$log->id}.pdf");
    }
}
