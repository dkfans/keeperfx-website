<?php

use App\Config\Config;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\ProxyAdapter;

/*
 * Doctrine container definitions
 */
return [
    DebugBar\Bridge\Doctrine\DebugBarSQLMiddleware::class => \DI\create(),

    Doctrine\Common\EventManager::class => DI\create(),

    Doctrine\DBAL\Configuration::class => static function (ContainerInterface $container): Doctrine\DBAL\Configuration {
        $dbal_config = new Doctrine\DBAL\Configuration();

        // Add php-debugbar middleware for logging SQL
        if (isset($_ENV['APP_ENV']) && $_ENV['APP_ENV'] === 'dev') {
            $sql_middleware = $container->get(DebugBar\Bridge\Doctrine\DebugBarSQLMiddleware::class);
            $dbal_config->setMiddlewares(
                \array_merge($dbal_config->getMiddlewares(), [$sql_middleware])
            );
        }

        return $dbal_config;
    },

    Doctrine\DBAL\Connection::class => static function (Doctrine\DBAL\Configuration $dbal_config): Doctrine\DBAL\Connection {
        return Doctrine\DBAL\DriverManager::getConnection(
            Config::get('doctrine.connection'),
            $dbal_config,
        );
    },

    Doctrine\ORM\Configuration::class => static function (CacheItemPoolInterface $cache): Doctrine\ORM\Configuration {

        // Create ORM config
        $orm_config = ORMSetup::createAttributeMetadataConfig(
            paths    : Config::get('doctrine.entity_dirs'),
            isDevMode: Config::get('doctrine.dev_mode'),
        );

        // Enable PHP native lazy objects
        // Handles lazy ghost/proxy objects in C at the engine level without generating any PHP files
        $orm_config->enableNativeLazyObjects(true);

        // Set table naming strategy
        if (\is_object(Config::get('doctrine.orm_naming_strategy'))) {
            $orm_config->setNamingStrategy(Config::get('doctrine.orm_naming_strategy'));
        }

        // Metadata cache
        if (Config::get('doctrine.metadata_cache.enabled')) {
            $orm_config->setMetadataCache(new ProxyAdapter(
                pool           : $cache,
                namespace      : 'doctrine_metadata',
                defaultLifetime: Config::get('doctrine.metadata_cache.default_ttl'),
            ));
        }

        // Hydration cache
        if (Config::get('doctrine.hydration_cache.enabled')) {
            $orm_config->setHydrationCache(new ProxyAdapter(
                pool           : $cache,
                namespace      : 'doctrine_hydration',
                defaultLifetime: Config::get('doctrine.hydration_cache.default_ttl'),
            ));
        }

        // Query cache
        if (Config::get('doctrine.query_cache.enabled')) {
            $orm_config->setQueryCache(new ProxyAdapter(
                pool           : $cache,
                namespace      : 'doctrine_query',
                defaultLifetime: Config::get('doctrine.query_cache.default_ttl'),
            ));
        }

        // Result cache
        if (Config::get('doctrine.result_cache.enabled')) {
            $orm_config->setResultCache(new ProxyAdapter(
                pool           : $cache,
                namespace      : 'doctrine_result',
                defaultLifetime: Config::get('doctrine.result_cache.default_ttl'),
            ));
        }

        // Second level cache
        if (Config::get('doctrine.second_level_cache.enabled')) {
            $orm_config->setSecondLevelCacheEnabled(true);

            $regions_config = new Doctrine\ORM\Cache\RegionsConfiguration(
                defaultLifetime    : Config::get('doctrine.second_level_cache.default_lifetime'),
                defaultLockLifetime: Config::get('doctrine.second_level_cache.default_lock_lifetime'),
            );

            foreach ((Config::get('doctrine.second_level_cache.regions') ?? []) as $region_name => $lifetime) {
                $regions_config->setLifetime($region_name, $lifetime);
            }

            $slc_adapter = new ProxyAdapter(
                pool           : $cache,
                namespace      : 'doctrine_slc',
                defaultLifetime: Config::get('doctrine.second_level_cache.default_lifetime'),
            );

            $cache_factory = new Doctrine\ORM\Cache\DefaultCacheFactory($regions_config, $slc_adapter);
            $orm_config->getSecondLevelCacheConfiguration()->setCacheFactory($cache_factory);
        }

        return $orm_config;
    },

    Doctrine\ORM\EntityManager::class => static function (
        Doctrine\DBAL\Connection $conn,
        Doctrine\ORM\Configuration $config,
        Doctrine\Common\EventManager $event_manager,
    ): Doctrine\ORM\EntityManager {
        // Handle database read only mode
        if ($_ENV['APP_DB_READ_ONLY_MODE'] ?? false) {
            $event_manager->addEventListener(
                [Events::preFlush],
                new App\Doctrine\ReadOnlyListener()
            );
        }

        // Add collection cache eviction listener
        $event_manager->addEventListener(
            [Events::onFlush, Events::postFlush],
            new App\Doctrine\CollectionCacheEvictListener()
        );

        return new Doctrine\ORM\EntityManager($conn, $config, $event_manager);
    },

    Doctrine\Migrations\DependencyFactory::class => static function (
        Doctrine\DBAL\Connection $conn,
        Doctrine\ORM\Configuration $config,
    ): Doctrine\Migrations\DependencyFactory {

        // Bypass any caching
        $config->setAutoGenerateProxyClasses(Doctrine\ORM\Proxy\ProxyFactory::AUTOGENERATE_ALWAYS);
        $config->setMetadataCache(new ArrayAdapter());
        $config->setSecondLevelCacheEnabled(false);

        // Create non caching entity manager
        $em = new Doctrine\ORM\EntityManager($conn, $config);

        return Doctrine\Migrations\DependencyFactory::fromEntityManager(
            new Doctrine\Migrations\Configuration\Migration\ConfigurationArray(Config::get('doctrine.migration_config')),
            new Doctrine\Migrations\Configuration\EntityManager\ExistingEntityManager($em)
        );
    },
];
