<?php

declare(strict_types=1);

namespace App\Controllers;

class ProfileController extends BaseController
{
    public function index(): string
    {
        $user = $this->auth()->user();

        return $this->render('profile/index', [
            'user' => $user,
        ], lang('DFMS.component.profile'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.component.profile')],
        ]);
    }

    public function update(): mixed
    {
        $userId = (int) ($this->auth()->id() ?? 0);

        $rules = [
            'name'  => 'required|min_length[2]|max_length[150]',
            'email' => 'required|valid_email|max_length[190]|is_unique[users.email,id,' . $userId . ']',
            'phone' => 'permit_empty|max_length[30]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name'  => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
        ];

        db_connect()->table('users')->where('id', $userId)->update($data + ['updated_at' => gmdate('Y-m-d H:i:s')]);
        $this->audit()->log('update', 'users', $userId, null, $data, $this->farmId(), $userId);

        return redirect()->to(site_url('profile'))->with('success', lang('DFMS.message.updated'));
    }

    public function password(): mixed
    {
        $userId = (int) ($this->auth()->id() ?? 0);
        $rules  = [
            'current_password' => 'required',
            'password'         => 'required|min_length[8]|matches[password_confirm]',
            'password_confirm' => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $row = db_connect()->table('users')->where('id', $userId)->get()->getRowArray();

        if ($row === null || ! password_verify((string) $this->request->getPost('current_password'), (string) $row['password_hash'])) {
            return redirect()->back()->with('error', lang('DFMS.invalidCredentials'));
        }

        db_connect()->table('users')->where('id', $userId)->update([
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'updated_at'    => gmdate('Y-m-d H:i:s'),
        ]);

        $this->audit()->log('password_change', 'users', $userId, null, null, $this->farmId(), $userId);

        return redirect()->to(site_url('profile'))->with('success', lang('DFMS.message.updated'));
    }
}
