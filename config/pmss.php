<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email reminders
    |--------------------------------------------------------------------------
    |
    | Notices always show in the app. When this is on, each one is also
    | emailed, through the queue (so a queue worker must be running).
    |
    */

    'mail_reminders' => (bool) env('PMSS_MAIL_REMINDERS', false),

];
