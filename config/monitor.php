<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Check runner (laravel | go)
    |--------------------------------------------------------------------------
    | Who executes the HTTP checks: Laravel queue jobs or external Go service.
    */
    'check_runner' => env('MONITOR_CHECK_RUNNER', 'laravel'),

    /*
    |--------------------------------------------------------------------------
    | Retention (months)
    |--------------------------------------------------------------------------
    | How long to keep monitor_checks rows before cleanup. Default 6 months.
    */
    'retention_months' => (int) env('MONITOR_RETENTION_MONTHS', 6),

];
