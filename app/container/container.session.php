<?php

use App\Config\Config;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\ProxyAdapter;
use Symfony\Component\Cache\Psr16Cache;

return [
    Compwright\PhpSession\Factory::class => DI\create(),

    Compwright\PhpSession\Manager::class => static function (Compwright\PhpSession\Factory $factory, CacheItemPoolInterface $cache): Compwright\PhpSession\Manager {
        return $factory->psr16Session(
            new Psr16Cache(new ProxyAdapter($cache, 'session')),
            Config::get('session')
        );
    },

    Compwright\PhpSession\Session::class => static function (Compwright\PhpSession\Manager $manager): ?Compwright\PhpSession\Session {

        // Check if session has already been started and start it if it isn't
        $started = $manager->start();
        if ($started === false) {

            // Session was not started yet, so this condition should now be true
            $started = $manager->start();
            if ($started === false) {
                throw new RuntimeException('The session failed to start');
            }
        }

        return $manager->getCurrentSession();
    },

];
