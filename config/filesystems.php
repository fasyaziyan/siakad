<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        'img' => [
            'driver' => 'local',
            'root' => storage_path('app/public/img'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage/img',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

        // Salinan backup terenkripsi di luar server (docs/operasional.md).
        // Penyimpanan S3-compatible: AWS S3, Cloudflare R2, Backblaze B2, dll.
        'backup_luar' => [
            'driver' => 's3',
            'key' => env('SIAKAD_BACKUP_S3_KEY'),
            'secret' => env('SIAKAD_BACKUP_S3_SECRET'),
            'region' => env('SIAKAD_BACKUP_S3_REGION', 'auto'),
            'bucket' => env('SIAKAD_BACKUP_S3_BUCKET'),
            'endpoint' => env('SIAKAD_BACKUP_S3_ENDPOINT'),
            'root' => env('SIAKAD_BACKUP_S3_FOLDER', 'siakad'),
            'use_path_style_endpoint' => (bool) env('SIAKAD_BACKUP_S3_PATH_STYLE', false),
            'visibility' => 'private',
            // Beberapa penyedia S3-compatible menolak checksum tambahan
            // yang dikirim AWS SDK versi baru.
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
            'throw' => true,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
        public_path('storage/img') => storage_path('app/public/img'),
    ],

];
