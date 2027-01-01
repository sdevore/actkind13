<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Report alerts
    |--------------------------------------------------------------------------
    |
    | Everyone with this role, or a higher one, is emailed when an act or
    | comment receives its first report. Use "moderator", "administrator"
    | or "super-admin".
    |
    */

    'alert_minimum_role' => env('MODERATION_ALERT_MINIMUM_ROLE', 'moderator'),

];
