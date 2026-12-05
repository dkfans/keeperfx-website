<?php

use App\Config\Config;

/*
 * Doctrine configuration file
 */
return [
    'connection' => [
        'host'      => $_ENV['APP_DB_HOST'],
        'port'      => $_ENV['APP_DB_PORT'],
        'user'      => $_ENV['APP_DB_USER'],
        'password'  => $_ENV['APP_DB_PASS'],
        'dbname'    => $_ENV['APP_DB_DATABASE'],
        'driver'    => $_ENV['APP_DB_DRIVER'],
        'charset'   => $_ENV['APP_DB_CHARSET'],
        'collation' => $_ENV['APP_DB_COLLATION'],
    ],

    'entity_dirs' => [
        APP_ROOT . '/src/Entity',
    ],

    'dev_mode' => $_ENV['APP_ENV'] === 'dev',

    'cache_dir' => Config::get('cache.file_storage_dir') . '/doctrine', // If using 'filesystem' cache

    'orm_naming_strategy' => new Doctrine\ORM\Mapping\UnderscoreNamingStrategy(\CASE_LOWER),

    // Metadata cache
    // Caches the ORM metadata
    'metadata_cache' => [

        // All metadata objects will use this cache when enabled
        'enabled' => ($_ENV['APP_ENV'] !== 'dev' || $_ENV['APP_DEV_FORCE_CACHING'] == true) ? true : false,
        // The default time-to-live (in seconds) for cache items that do not define their TTL
        // 0 = items to be stored indefinitely
        'default_ttl' => 0, // indefinite

    ],

    // Hydration cache
    // Caches the mapping metadata used to hydrate database result rows into objects/arrays
    'hydration_cache' => [

        // All hydration objects will use this cache when enabled
        'enabled' => ($_ENV['APP_ENV'] !== 'dev' || $_ENV['APP_DEV_FORCE_CACHING'] == true) ? true : false,

        // The default time-to-live (in seconds) for cache items that do not define their TTL
        // 0 = items to be stored indefinitely
        'default_ttl' => 0, // indefinite

    ],

    // Query cache
    // Caches the underlying conversion of DQL to SQL
    'query_cache' => [

        // Only specific chosen queries will use this cache if enabled
        'enabled' => ($_ENV['APP_ENV'] !== 'dev' || $_ENV['APP_DEV_FORCE_CACHING'] == true) ? true : false,

        // The default time-to-live (in seconds) for cache items that do not define their TTL
        // 0 = items to be stored indefinitely
        'default_ttl' => 0, // indefinite
    ],

    // Result cache
    // Caches the results from queries and ORM
    'result_cache' => [

        // Only specific chosen results will use this cache if enabled
        'enabled' => ($_ENV['APP_ENV'] !== 'dev' || $_ENV['APP_DEV_FORCE_CACHING'] == true) ? true : false,

        // The default time-to-live (in seconds) for cache items that do not define their TTL
        // 0 = items to be stored indefinitely
        'default_ttl' => 3600, // 1 hour
    ],

    // Second level cache
    // Caches entity data and associations across requests
    'second_level_cache' => [

        'enabled' => ($_ENV['APP_ENV'] !== 'dev' || $_ENV['APP_DEV_FORCE_CACHING'] == true) ? true : false,

        'default_lifetime' => 3600, // 1 hour

        'default_lock_lifetime' => 60,   // 1 minute (used for READ_WRITE regions)

        'regions' => [
            // 'my_custom_region' => 86400,
        ],
    ],

    'migration_config' => [
        'table_storage' => [
            'table_name'                 => '_migrations',
            'version_column_name'        => 'version',
            'version_column_length'      => 512,
            'executed_at_column_name'    => 'executed_at',
            'execution_time_column_name' => 'execution_time',
        ],
        'migrations_paths' => [
            'App\Migrations'            => APP_ROOT . '/migrations',
            'App\Migrations\Production' => APP_ROOT . '/migrations/production',
        ],
        'all_or_nothing'          => true,
        'check_database_platform' => true,
        'organize_migrations'     => 'none',
        'connection'              => null,
        'em'                      => null,
    ],

    'migration_commands' => [
        Doctrine\Migrations\Tools\Console\Command\CurrentCommand::class,
        Doctrine\Migrations\Tools\Console\Command\DiffCommand::class,
        Doctrine\Migrations\Tools\Console\Command\DumpSchemaCommand::class,
        Doctrine\Migrations\Tools\Console\Command\ExecuteCommand::class,
        Doctrine\Migrations\Tools\Console\Command\GenerateCommand::class,
        Doctrine\Migrations\Tools\Console\Command\LatestCommand::class,
        Doctrine\Migrations\Tools\Console\Command\ListCommand::class,
        Doctrine\Migrations\Tools\Console\Command\MigrateCommand::class,
        Doctrine\Migrations\Tools\Console\Command\RollupCommand::class,
        Doctrine\Migrations\Tools\Console\Command\StatusCommand::class,
        Doctrine\Migrations\Tools\Console\Command\SyncMetadataCommand::class,
        Doctrine\Migrations\Tools\Console\Command\VersionCommand::class,
    ],
];
