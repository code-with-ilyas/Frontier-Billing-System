<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Backup storage
    |--------------------------------------------------------------------------
    |
    | Backups (database dump + public files + .env) are zipped into this
    | directory. Keep it outside the public web root — backups contain
    | business data and credentials.
    |
    */
    'path' => env('BACKUP_PATH', storage_path('app/backups')),

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | How many backups to keep. Older ones are pruned after each run.
    |
    */
    'keep' => (int) env('BACKUP_KEEP', 7),
];
