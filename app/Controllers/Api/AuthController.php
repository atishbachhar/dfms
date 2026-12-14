<?php

declare(strict_types=1);

namespace App\Controllers\Api;

class AuthController extends BaseApiController
{
    public function login()
    {
        $json = $this->request->getJSON(true);
        $input = is_array($json) ? $json : (array) $this->request->getPost();

        $email    = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');

        if ($email === '' || $password === '') {
            return $this->failure(lang('DFMS.invalidCredentials'), [], 422);
        }

        $user = db_connect()->table('users')->where('email', $email)->get()->getRowArray();

        if ($user === null || ! password_verify($password, (string) $user['password_hash'])) {
            return $this->failure(lang('DFMS.invalidCredentials'), [], 401);
        }

        if (($user['status'] ?? 'active') !== 'active') {
            return $this->failure(lang('DFMS.accountDisabled'), [], 403);
        }

        db_connect()->table('users')->where('id', $user['id'])->update([
            'last_login_at' => gmdate('Y-m-d H:i:s'),
            'updated_at'    => gmdate('Y-m-d H:i:s'),
        ]);

        service('auditService')->log('api_login', 'users', (int) $user['id'], null, null, null, (int) $user['id']);

        return $this->tokenResponse((int) $user['id'], $user);
    }

    public function me()
    {
        $userId = $this->userId();

        if ($userId === null) {
            return $this->failure(lang('DFMS.unauthorized'), [], 401);
        }

        $user = service('authService')->find($userId);

        if ($user === null) {
            return $this->failure(lang('DFMS.unauthorized'), [], 401);
        }

        return $this->success([
            'user'  => $this->publicUser($user),
            'farms' => service('farmContextService')->farms($userId),
        ]);
    }

    public function refresh()
    {
        $userId = $this->userId();

        if ($userId === null) {
            return $this->failure(lang('DFMS.unauthorized'), [], 401);
        }

        $user = service('authService')->find($userId);

        if ($user === null || ($user['status'] ?? 'active') !== 'active') {
            return $this->failure(lang('DFMS.unauthorized'), [], 401);
        }

        return $this->tokenResponse($userId, $user);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function tokenResponse(int $userId, array $user)
    {
        return $this->success([
            'token'      => service('tokenService')->issue($userId),
            'token_type' => 'Bearer',
            'expires_in' => 86400,
            'user'       => $this->publicUser($user),
            'farms'      => service('farmContextService')->farms($userId),
        ], lang('DFMS.tokenIssued'));
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    private function publicUser(array $user): array
    {
        unset($user['password_hash'], $user['remember_token'], $user['reset_token'], $user['reset_token_expires_at']);

        return $user;
    }
}
