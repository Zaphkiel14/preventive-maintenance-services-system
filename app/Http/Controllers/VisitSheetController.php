<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceVisits;
use App\Services\Documents\VisitSheet;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The printed sheet of a planned visit, for its technician or an administrator.
 */
class VisitSheetController extends Controller
{
    public function __invoke(Request $request, MaintenanceVisits $visit, VisitSheet $sheet): Response
    {
        $user = $request->user();

        abort_unless($user !== null && $visit->canBeChangedBy($user), 403);

        return $sheet->make($visit, $user->name)->stream("visit-sheet-{$visit->id}.pdf");
    }
}
