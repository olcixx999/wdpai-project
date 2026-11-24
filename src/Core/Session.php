<?php

declare(strict_types=1);

namespace App\Core;

/**
 * The only class that touches $_SESSION and the session cookie.
 *
 * Cookie settings (security rules, CLAUDE.md section 9):
 *   - HttpOnly: JavaScript cannot read the cookie, so an XSS bug cannot steal it,
 *   - SameSite=Lax: other sites cannot send forms with it (basic CSRF protection),
 *   - Secure in production: only sent over HTTPS,
 *   - strict mode: PHP refuses session ids it did not create itself (session fixation).
 */
final class Session
{
    private const COOKIE_NAME = 'linguadesk_session';

    public function __construct(private readonly Config $config)
    {
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name(self::COOKIE_NAME);
        session_set_cookie_params([
            'lifetime' => 0, // until the browser is closed
            ...$this->cookieOptions(),
        ]);
        session_start();
    }

    /**
     * Logout: empties the session, deletes it on the server and tells the browser
     * to delete the cookie (same name and options, expiry date in the past).
     */
    public function destroy(): void
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        setcookie(self::COOKIE_NAME, '', ['expires' => time() - 3600, ...$this->cookieOptions()]);
    }

    /** @return array{path: string, secure: bool, httponly: bool, samesite: string} */
    private function cookieOptions(): array
    {
        return [
            'path' => '/',
            'secure' => $this->config->get('APP_ENV', 'dev') === 'production',
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    /**
     * Gives the session a new id and deletes the old one (session fixation protection).
     * Called right after login and logout.
     */
    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Reads a value and deletes it at once: it can be used only one time. */
    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->get($key, $default);
        $this->remove($key);

        return $value;
    }
}
