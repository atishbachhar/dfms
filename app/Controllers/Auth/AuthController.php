<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use Throwable;

class AuthController extends BaseController
{
    public function login()
    {
        if ($this->auth()->isLoggedIn()) {
            return redirect()->to(site_url('dashboard'));
        }

        return $this->renderAuth('auth/login', [
            'redirectUri' => (string) (service('session')->get('redirect_uri') ?? ''),
        ], lang('DFMS.login'));
    }

    public function attemptLogin()
    {
        $rules = [
            'email'    => 'required|valid_email|max_length[190]',
            'password' => 'required|min_length[6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $result = $this->auth()->login(
                (string) $this->request->getPost('email'),
                (string) $this->request->getPost('password'),
            );
        } catch (Throwable $e) {
            log_message('error', 'Login error: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('error', lang('DFMS.loginFailed'));
        }

        if (! $result['success']) {
            return redirect()->back()->withInput()->with('error', $result['message']);
        }

        $redirect = (string) $this->request->getPost('redirect_uri');

        return redirect()->to($redirect !== '' && str_starts_with($redirect, (string) site_url()) ? $redirect : site_url('dashboard'))
            ->with('success', $result['message']);
    }

    public function register()
    {
        if (! dfms_registration_enabled()) {
            return redirect()->to(site_url('login'))->with('warning', lang('DFMS.auth.registration_disabled'));
        }

        return $this->renderAuth('auth/register', [], lang('DFMS.register'));
    }

    /**
     * Self-registration creates a pending user; an administrator assigns farms
     * and a role before the account can be used.
     */
    public function attemptRegister()
    {
        // Re-checked on POST so a cached/old form cannot bypass the switch.
        if (! dfms_registration_enabled()) {
            return redirect()->to(site_url('login'))->with('warning', lang('DFMS.auth.registration_disabled'));
        }

        $rules = [
            'name'            => 'required|min_length[2]|max_length[150]',
            'email'           => 'required|valid_email|max_length[190]|is_unique[users.email]',
            'password'        => 'required|min_length[8]|matches[password_confirm]',
            'password_confirm'=> 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $db = \Config\Database::connect();
        $db->table('users')->insert([
            'name'          => trim((string) $this->request->getPost('name')),
            'email'         => strtolower(trim((string) $this->request->getPost('email'))),
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'        => 'pending',
            'created_at'    => gmdate('Y-m-d H:i:s'),
        ]);

        $this->audit()->log('register', 'users', (int) $db->insertID(), null, ['email' => $this->request->getPost('email')]);

        return redirect()->to(site_url('login'))->with('success', lang('DFMS.registrationPending'));
    }

    public function logout()
    {
        $this->auth()->logout();

        return redirect()->to(site_url('login'))->with('success', lang('DFMS.loggedOut'));
    }

    public function switchLanguage()
    {
        $locale = (string) $this->request->getPost('locale');

        if (\Config\Regional::isLanguage($locale)) {
            service('session')->set('locale', $locale);
        }

        return redirect()->back();
    }

    /**
     * Issue a bearer token for API clients (requires an authenticated session).
     */
    public function token()
    {
        $userId = $this->auth()->id();

        if ($userId === null) {
            return $this->failure(lang('DFMS.unauthorized'), [], 401);
        }

        return $this->success([
            'token'     => service('tokenService')->issue($userId),
            'token_type'=> 'Bearer',
            'expires_in'=> 86400,
        ], lang('DFMS.tokenIssued'));
    }
}
