<?php

return [
    /*
    |--------------------------------------------------------------------------
    | HostAtlas API URL
    |--------------------------------------------------------------------------
    */
    'api_url' => env('HOSTATLAS_URL', 'https://my.hostatlas.app'),

    /*
    |--------------------------------------------------------------------------
    | API Key
    |--------------------------------------------------------------------------
    | Your HostAtlas API key. Generate one at: HostAtlas → API Keys
    */
    'api_key' => env('HOSTATLAS_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Server Name
    |--------------------------------------------------------------------------
    | The hostname or identifier that matches your server in HostAtlas.
    | Defaults to the system hostname.
    */
    'server_name' => env('HOSTATLAS_SERVER', gethostname()),

    /*
    |--------------------------------------------------------------------------
    | Queues to Monitor
    |--------------------------------------------------------------------------
    | List of queue names to report. Use ['*'] for all queues.
    */
    'queues' => ['*'],
];
