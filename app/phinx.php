<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__  . '/includes/helpers.php';
$databaseConfigs = config('database');

return [
    'paths'        => [
        'migrations' => '%%PHINX_CONFIG_DIR%%/db/migrations',
        'seeds'      => '%%PHINX_CONFIG_DIR%%/db/seeds',
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_database'        => 'development',
        'development'             => [
            'adapter' => 'mysql',
            'host'    => $databaseConfigs['host'],
            'name'    => $databaseConfigs['database_name'],
            'user'    => $databaseConfigs['username'],
            'pass'    => $databaseConfigs['password'],
            'port'    => 3306,
            'charset' => 'utf8',
        ],
    ],
];
