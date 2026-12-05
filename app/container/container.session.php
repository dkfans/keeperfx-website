<?php

declare(strict_types=1);

use App\Config\Config;
use App\Middleware\SessionMiddleware;
use App\Session\Session;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\ProxyAdapter;

return [
    Session::class => DI\create(),

    SessionMiddleware::class => static function (Session $session, CacheItemPoolInterface $cache): SessionMiddleware {
        return new SessionMiddleware(
            session: $session,
            cache: new ProxyAdapter(
                pool           : $cache,
                namespace      : 'session',
                defaultLifetime: Config::get('session.ttl'),
            ),
        );
    },
];
