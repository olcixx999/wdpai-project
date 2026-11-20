<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Session;
use App\Domain\Auth\User;
use App\Repository\AuditLogInterface;
use App\Repository\UserRepositoryInterface;

/**
 * Logging in and "who is logged in?".
 *
 * Only the user id is kept in the session. Name and roles are read from the database
 * on every request, so a role taken away or an account switched off works immediately.
 */
final class AuthService
{
    private const SESSION_KEY = 'user_id';

    /**
     * A real bcrypt hash of a random string nobody knows. When the e-mail does not exist,
     * password_verify() still runs against it, so a wrong e-mail takes as long as a wrong
     * password and the response time does not reveal which accounts exist.
     */
    private const DUMMY_HASH = '$2y$12$Y7oqTFIy31FXeAmqr7SPqOOpiyJs3SJlVYsOD8fuz08KIGHKtAaHy';

    private ?User $current = null;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AuditLogInterface $audit,
        private readonly Session $session,
    ) {
    }

    /** @return User|null the logged-in user, or null for a wrong e-mail, wrong password or inactive account */
    public function attempt(string $email, string $password, ?string $ipAddress): ?User
    {
        $credentials = $this->users->findCredentialsByEmail($email);
        $passwordMatches = password_verify($password, $credentials?->passwordHash ?? self::DUMMY_HASH);

        if ($credentials === null || !$passwordMatches || !$credentials->active) {
            $this->audit->record($credentials?->userId, 'login_failed', details: ['email' => $email], ipAddress: $ipAddress);

            return null;
        }

        // PHP may raise the default cost over time; old hashes are upgraded on the next login.
        if (password_needs_rehash($credentials->passwordHash, PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash($credentials->userId, password_hash($password, PASSWORD_DEFAULT));
        }

        // A new session id after login: an id an attacker planted before is now worthless.
        $this->session->regenerate();
        $this->session->set(self::SESSION_KEY, $credentials->userId);
        $this->users->recordLogin($credentials->userId);
        $this->audit->record($credentials->userId, 'login', ipAddress: $ipAddress);

        return $this->current = $this->users->findActive($credentials->userId);
    }

    public function logout(?string $ipAddress): void
    {
        $user = $this->user();

        if ($user !== null) {
            $this->audit->record($user->id, 'logout', ipAddress: $ipAddress);
        }

        $this->session->destroy();
        $this->current = null;
    }

    public function user(): ?User
    {
        if ($this->current === null) {
            $userId = $this->session->get(self::SESSION_KEY);
            $this->current = is_int($userId) ? $this->users->findActive($userId) : null;
        }

        return $this->current;
    }
}
