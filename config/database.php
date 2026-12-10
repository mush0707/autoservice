<?php

/*
 * The car service's one database: PostgreSQL 17 only (D-PX-966). Locally the container tb-pg-test of
 * trennity-blocks (bin/test-db): autoservice_dev (.env) and autoservice_test (phpunit.xml).
 */
return [

    'default' => env('DB_CONNECTION', 'pgsql'),

    'connections' => [

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '55432'),
            'database' => env('DB_DATABASE', 'autoservice_dev'),
            'username' => env('DB_USERNAME', 'tb'),
            'password' => env('DB_PASSWORD', 'tb'),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

];
