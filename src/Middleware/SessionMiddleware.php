<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Config\Config;
use App\Session\Session;
use Dflydev\FigCookies\FigRequestCookies;
use Dflydev\FigCookies\FigResponseCookies;
use Dflydev\FigCookies\Modifier\SameSite;
use Dflydev\FigCookies\SetCookie;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class SessionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private Session $session,
        private CacheItemPoolInterface $cache,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $cookie_name     = (string) (Config::get('session.cookie.name') ?? 'kfx_session');
        $cookie_lifetime = (int) (Config::get('session.cookie.lifetime') ?? 0);

        $incoming_id = FigRequestCookies::get($request, $cookie_name)->getValue();

        if (\is_string($incoming_id) && $this->isValidId($incoming_id)) {
            $item = $this->cache->getItem($incoming_id);
            if ($item->isHit() && \is_array($item->get())) {
                $this->session->hydrate($incoming_id, $item->get());
            }
        }

        $response = $handler->handle($request);

        if ($this->session->isDestroyed()) {
            if ($this->session->getPreviousId() !== null) {
                $this->cache->deleteItem($this->session->getPreviousId());
            }

            return $this->applyCookie($response, '', delete: true);
        }

        if ($this->session->isDirty()) {
            if ($this->session->getId() === null && $response->getStatusCode() === 404) {
                return $response;
            }
            if ($this->session->getPreviousId() !== null) {
                $this->cache->deleteItem($this->session->getPreviousId());
            }

            $is_new_or_regenerated = $this->session->getId() === null || $this->session->getPreviousId() !== null;

            if ($this->session->getId() === null) {
                $this->session->regenerate();
            }

            $session_id = $this->session->getId();
            $item       = $this->cache->getItem($session_id);
            $item->set($this->session->all());
            $item->expiresAfter(null);
            $this->cache->save($item);

            if ($is_new_or_regenerated || $cookie_lifetime > 0) {
                return $this->applyCookie($response, $session_id);
            }

            return $response;
        }

        // Refresh Redis TTL on active, unmodified sessions (sliding expiration)
        if ($this->session->getId() !== null) {
            $session_id = $this->session->getId();
            $item       = $this->cache->getItem($session_id);
            if ($item->isHit()) {
                $item->expiresAfter(null);
                $this->cache->save($item);

                if ($cookie_lifetime > 0) {
                    return $this->applyCookie($response, $session_id);
                }
            }
        }

        return $response;
    }

    private function isValidId(string $id): bool
    {
        return \strlen($id) === 64 && \ctype_alnum($id);
    }

    private function applyCookie(ResponseInterface $response, string $value, bool $delete = false): ResponseInterface
    {
        $cookie_name     = (string) (Config::get('session.cookie.name') ?? 'kfx_session');
        $cookie_lifetime = (int) (Config::get('session.cookie.lifetime') ?? 0);
        $cookie_path     = (string) (Config::get('session.cookie.path') ?? '/');
        $cookie_domain   = (string) (Config::get('session.cookie.domain') ?? '');
        $cookie_secure   = (bool) (Config::get('session.cookie.secure') ?? false);
        $cookie_httponly = (bool) (Config::get('session.cookie.httponly') ?? true);
        $cookie_samesite = (string) (Config::get('session.cookie.samesite') ?? 'Lax');

        if ($delete) {
            $cookie = SetCookie::createExpired($cookie_name)
                ->withMaxAge(0);
        } else {
            $cookie = SetCookie::create($cookie_name, $value);

            if ($cookie_lifetime > 0) {
                $cookie = $cookie
                    ->withExpires(\time() + $cookie_lifetime)
                    ->withMaxAge($cookie_lifetime);
            }
        }

        $cookie = $cookie
            ->withPath($cookie_path)
            ->withSecure($cookie_secure)
            ->withHttpOnly($cookie_httponly)
            ->withSameSite(match (\strtolower($cookie_samesite)) {
                'strict' => SameSite::strict(),
                'none'   => SameSite::none(),
                default  => SameSite::lax(),
            });

        if ($cookie_domain !== '') {
            $cookie = $cookie->withDomain($cookie_domain);
        }

        return FigResponseCookies::set($response, $cookie);
    }
}
