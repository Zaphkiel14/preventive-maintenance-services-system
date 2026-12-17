<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Table export row limits
    |--------------------------------------------------------------------------
    |
    | The most rows a page's export may hold. A larger export is
    | refused (never truncated) and the user is asked to narrow the filters.
    |
    */

    'xlsx_max_rows' => 10_000,

    'pdf_max_rows' => 1_000,

    /*
    | Lower (or higher) limits for single pages, keyed by the page's export
    | slug, for example 'work-log' => ['pdf' => 500].
    */

    'page_limits' => [],

];
