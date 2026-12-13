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
        // Load session cookie configuration values
        $cookie_name     = (string) (Config::get('session.cookie.name') ?? 'kfx_session');
        $cookie_lifetime = (int) (Config::get('session.cookie.lifetime') ?? 0);

        // Extract the incoming session ID from the request cookies
        $incoming_id = FigRequestCookies::get($request, $cookie_name)->getValue();
        $loaded_id   = null;

        // Validate the incoming ID and hydrate the session from cache if found
        if (\is_string($incoming_id) && Session::isValidId($incoming_id)) {
            $item = $this->cache->getItem($incoming_id);
            if ($item->isHit() && \is_array($item->get())) {
                $this->session->hydrate($incoming_id, $item->get());
                $loaded_id = $incoming_id;
            }
        }

        // Pass the request down the middleware pipeline and capture the response
        $response = $handler->handle($request);

        // Delete cached session data and expire the client cookie if the session was destroyed
        if ($this->session->isDestroyed()) {
            if ($this->session->getPreviousId() !== null) {
                $this->cache->deleteItem($this->session->getPreviousId());
            }

            return $this->applyCookie($request, $response, '', delete: true);
        }

        // Persist modified or newly created session data to cache
        if ($this->session->isDirty()) {
            // Avoid starting brand-new guest sessions on 404 responses
            if ($this->session->getId() === null && $response->getStatusCode() === 404) {
                return $response;
            }

            // Remove the old cache entry when a session ID was regenerated
            if ($this->session->getPreviousId() !== null) {
                $this->cache->deleteItem($this->session->getPreviousId());
            }

            // Generate a fresh session ID if none exists yet
            $session_id = $this->session->getId();
            if ($session_id === null) {
                $this->session->regenerate();
                $session_id = (string) $this->session->getId();
            }

            // Write the current session payload to cache using the adapter's default TTL
            $item = $this->cache->getItem($session_id);
            $item->set($this->session->all());
            $item->expiresAfter(null);
            $this->cache->save($item);

            // Attach the session cookie if the ID changed or uses a fixed sliding lifetime
            if ($session_id !== $loaded_id || $cookie_lifetime > 0) {
                return $this->applyCookie($request, $response, $session_id);
            }

            return $response;
        }

        // Refresh cache TTL and cookie expiration on active, unmodified sessions
        if ($this->session->getId() !== null) {
            $session_id = $this->session->getId();
            $item       = $this->cache->getItem($session_id);
            if ($item->isHit()) {
                $item->expiresAfter(null);
                $this->cache->save($item);

                if ($cookie_lifetime > 0) {
                    return $this->applyCookie($request, $response, $session_id);
                }
            }

            return $response;
        }

        // Expire stale incoming cookies that were not found in cache
        if (\is_string($incoming_id) && $incoming_id !== '' && $loaded_id === null) {
            return $this->applyCookie($request, $response, '', delete: true);
        }

        return $response;
    }

    private function applyCookie(
        ServerRequestInterface $request,
        ResponseInterface $response,
        string $value,
        bool $delete = false,
    ): ResponseInterface {

        // Read cookie attributes from configuration and current request scheme
        $cookie_name     = (string) (Config::get('session.cookie.name') ?? 'kfx_session');
        $cookie_lifetime = (int) (Config::get('session.cookie.lifetime') ?? 0);
        $cookie_path     = (string) (Config::get('session.cookie.path') ?? '/');
        $cookie_domain   = (string) (Config::get('session.cookie.domain') ?? '');
        $cookie_secure   = \strtolower($request->getUri()->getScheme()) === 'https';
        $cookie_httponly = (bool) (Config::get('session.cookie.httponly') ?? true);
        $cookie_samesite = (string) (Config::get('session.cookie.samesite') ?? 'Lax');

        // Build an expired cookie for deletion or a populated cookie with optional lifetime
        if ($delete) {
            $cookie = SetCookie::create($cookie_name)
                ->expire()
                ->withMaxAge(0);
        } else {
            $cookie = SetCookie::create($cookie_name, $value);

            if ($cookie_lifetime > 0) {
                $cookie = $cookie
                    ->withExpires(\time() + $cookie_lifetime)
                    ->withMaxAge($cookie_lifetime);
            }
        }

        // Apply security, path, and SameSite flags to the cookie
        $cookie = $cookie
            ->withPath($cookie_path)
            ->withSecure($cookie_secure)
            ->withHttpOnly($cookie_httponly)
            ->withSameSite(match (\strtolower($cookie_samesite)) {
                'strict' => SameSite::strict(),
                'none'   => SameSite::none(),
                default  => SameSite::lax(),
            });

        // Restrict cookie scope to a specific domain if configured
        if ($cookie_domain !== '') {
            $cookie = $cookie->withDomain($cookie_domain);
        }

        // Attach the Set-Cookie header to the outgoing response
        return FigResponseCookies::set($response, $cookie);
    }
}
