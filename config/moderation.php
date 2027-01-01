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

    /*
    |--------------------------------------------------------------------------
    | Automatic hiding
    |--------------------------------------------------------------------------
    |
    | An act or comment is hidden, pending review, once this many different
    | members report it. A moderator's report hides it at once.
    |
    */

    'auto_hide_report_count' => (int) env('MODERATION_AUTO_HIDE_REPORT_COUNT', 3),

    /*
    |--------------------------------------------------------------------------
    | Appeals
    |--------------------------------------------------------------------------
    |
    | Suspension and closure notices tell the member to appeal by emailing this
    | address.
    |
    */

    'appeal_email' => env('MODERATION_APPEAL_EMAIL', 'community@ActKind.online'),

    'alert_minimum_role' => env('MODERATION_ALERT_MINIMUM_ROLE', 'moderator'),

];
