<?php

namespace App\Http\Controllers;

use App\Models\ChecklistTemplates;
use App\Services\Documents\ChecklistDocument;
use Illuminate\Http\Response;

/**
 * A blank preview of a checklist's printed document, for those who manage the maintenance setup.
 */
class ChecklistTemplateDocumentController extends Controller
{
    public function __invoke(ChecklistTemplates $template, ChecklistDocument $document): Response
    {
        return $document->preview($template)->stream("checklist-preview-{$template->id}.pdf");
    }
}
