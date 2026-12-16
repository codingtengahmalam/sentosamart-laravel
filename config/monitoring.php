<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mode (ADR 0005)
    |--------------------------------------------------------------------------
    |
    | "live": the scheduler runs the Pulls and checks at the current time, and
    | runs started by hand use the current time only. "demo": the scheduler
    | runs nothing, and a run started by hand may pick any Reference Time.
    |
    */

    'mode' => env('MONITORING_MODE') ?: 'demo',

    /*
    |--------------------------------------------------------------------------
    | Store Systems
    |--------------------------------------------------------------------------
    |
    | How monitoring reaches each Store's Store System: "http" calls the
    | Store's Store System address with its access token (production);
    | "simulator" asks this app's simulator in-process for the Store's code
    | (tests). Requests time out after `timeout` seconds.
    |
    */

    'store_system' => [
        'driver' => env('STORE_SYSTEM_DRIVER') ?: 'http',
        'timeout' => (int) (env('STORE_SYSTEM_TIMEOUT') ?: 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pulls
    |--------------------------------------------------------------------------
    |
    | A Store's first successful sales Pull brings in this many Business Days
    | of history before today. A Pull holds a lock per Store and kind for at
    | most `lock_seconds`, so two never run at the same time.
    |
    */

    'pulls' => [
        'sales_history_days' => 90,
        'lock_seconds' => 900,
    ],

    /*
    |--------------------------------------------------------------------------
    | Simulated Store System
    |--------------------------------------------------------------------------
    |
    | The simulator serves the Store System contract from this same app at
    | /api/sim/stores/{code}/..., only while `enabled` is on. The seeded
    | Stores point at it through the app's internal address, which defaults to
    | APP_URL, and authenticate with the simulator's access token. `scale`
    | multiplies the number of transactions a day (1 is about 200).
    |
    */

    'simulator' => [
        'enabled' => (bool) env('SIMULATOR_ENABLED', false),
        'scale' => (float) (env('SIMULATOR_SCALE') ?: 1),
        'base_url' => env('INTERNAL_BASE_URL') ?: env('APP_URL', 'http://localhost'),
        'access_token' => env('SIMULATOR_ACCESS_TOKEN') ?: 'simulator-demo-token',
    ],

    /*
    |--------------------------------------------------------------------------
    | Links in emails
    |--------------------------------------------------------------------------
    |
    | Where Alert emails send their reader. The Stok, Status data toko and
    | Penjualan pages don't exist yet, so their addresses are configured here.
    | TODO: use route() for these pages once their tickets add the routes.
    |
    */

    'links' => [
        'stock_page' => env('MONITORING_STOCK_PAGE_URL') ?: rtrim((string) env('APP_URL', 'http://localhost'), '/').'/stok',
        'sales_page' => env('MONITORING_SALES_PAGE_URL') ?: rtrim((string) env('APP_URL', 'http://localhost'), '/').'/penjualan',
        'data_status_page' => env('MONITORING_DATA_STATUS_PAGE_URL') ?: rtrim((string) env('APP_URL', 'http://localhost'), '/').'/status-data',
    ],

    /*
    |--------------------------------------------------------------------------
    | Exports
    |--------------------------------------------------------------------------
    |
    | The most data rows one Excel sheet holds below its heading row (1,048,576
    | rows in all). A table with more rows is offered as CSV only.
    |
    */

    'exports' => [
        'excel_max_rows' => (int) env('MONITORING_EXCEL_MAX_ROWS', 1_048_575),
    ],

    /*
    |--------------------------------------------------------------------------
    | Seeded users
    |--------------------------------------------------------------------------
    |
    | The seeder creates one user per Role at a Resend test address, all with
    | this password. The local default is "password": set SEED_USER_PASSWORD
    | to something else for any shared or deployed environment.
    |
    */

    'seed_user_password' => env('SEED_USER_PASSWORD') ?: 'password',

];
