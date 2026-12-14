<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

class AuthService
{
    protected BaseConnection $db;

    /** @var array<string, mixed>|null */
    private ?array $user = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Attempt a login. Regenerates the session id on success to prevent
     * session fixation.
     *
     * @return array{success: bool, message: string, user?: array<string, mixed>}
     */
    public function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));

        if ($email === '' || $password === '') {
            return ['success' => false, 'message' => lang('DFMS.invalidCredentials')];
        }

        $row = $this->db->table('users')->where('email', $email)->get()->getRowArray();

        if ($row === null || ! password_verify($password, (string) $row['password_hash'])) {
            return ['success' => false, 'message' => lang('DFMS.invalidCredentials')];
        }

        if (($row['status'] ?? 'active') !== 'active') {
            return ['success' => false, 'message' => lang('DFMS.accountDisabled')];
        }

        // Rehash if the stored hash no longer matches current policy.
        if (password_needs_rehash((string) $row['password_hash'], PASSWORD_DEFAULT)) {
            $this->db->table('users')->where('id', $row['id'])->update([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        }

        $session = service('session');
        $session->regenerate();
        $session->set([
            'user_id'   => (int) $row['id'],
            'user_name' => $row['name'],
            'logged_in' => true,
        ]);

        $this->db->table('users')->where('id', $row['id'])->update([
            'last_login_at' => gmdate('Y-m-d H:i:s'),
            'updated_at'    => gmdate('Y-m-d H:i:s'),
        ]);

        $this->user = $row;

        // Activate the user's default farm if none is selected yet.
        if (! service('farmContext')->farmId()) {
            service('farmContext')->activateDefaultFarm((int) $row['id']);
        }

        service('auditService')->log('login', 'users', $row['id'], null, ['email' => $row['email']], null, (int) $row['id']);

        return ['success' => true, 'message' => lang('DFMS.loginSuccess'), 'user' => $row];
    }

    public function logout(): void
    {
        $session = service('session');
        $userId  = (int) ($session->get('user_id') ?? 0);

        if ($userId > 0) {
            service('auditService')->log('logout', 'users', $userId, null, null, null, $userId);
        }

        $session->destroy();
        $this->user = null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function user(): ?array
    {
        if ($this->user !== null) {
            return $this->user;
        }

        $session = service('session');
        $userId  = (int) ($session->get('user_id') ?? 0);

        if ($userId === 0) {
            // API token may establish identity without a browser session.
            $tokenUserId = service('permissionService')->apiUserId();

            if ($tokenUserId === null) {
                return null;
            }

            $userId = $tokenUserId;
        }

        try {
            $this->user = $this->db->table('users')->where('id', $userId)->get()->getRowArray() ?: null;
        } catch (Throwable) {
            $this->user = null;
        }

        // A disabled (or deleted) account loses access at once, even with a live session or token.
        if ($this->user === null || ($this->user['status'] ?? 'active') !== 'active') {
            $this->user = null;

            if ((int) ($session->get('user_id') ?? 0) === $userId) {
                $session->remove(['user_id', 'user_name', 'logged_in']);
            }

            return null;
        }

        return $this->user;
    }

    public function id(): ?int
    {
        $user = $this->user();

        return $user === null ? null : (int) $user['id'];
    }

    public function isLoggedIn(): bool
    {
        return $this->id() !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        try {
            return $this->db->table('users')->where('id', $id)->get()->getRowArray() ?: null;
        } catch (Throwable) {
            return null;
        }
    }
}
