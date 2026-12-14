<?php

declare(strict_types=1);

namespace App\Controllers;

class NotificationController extends BaseController
{
    public function index(): string
    {
        $userId = (int) ($this->auth()->id() ?? 0);
        $farmId = (int) ($this->farmId() ?? 0);

        $rows = $farmId > 0
            ? db_connect()->table('notifications')
                ->where('farm_id', $farmId)
                ->where('user_id', $userId)
                ->orderBy('created_at', 'DESC')
                ->limit(100)
                ->get()->getResultArray()
            : [];

        return $this->render('notifications/index', [
            'rows' => $rows,
        ], lang('DFMS.nav.notifications'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.notifications')],
        ]);
    }

    public function markRead(int $id): mixed
    {
        $userId = (int) ($this->auth()->id() ?? 0);

        db_connect()->table('notifications')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->update(['read_at' => gmdate('Y-m-d H:i:s')]);

        if ($this->request->isAJAX()) {
            return $this->success(['id' => $id], lang('DFMS.message.updated'));
        }

        return redirect()->back();
    }

    public function markAllRead(): mixed
    {
        $userId = (int) ($this->auth()->id() ?? 0);

        db_connect()->table('notifications')
            ->where('user_id', $userId)
            ->where('read_at', null)
            ->update(['read_at' => gmdate('Y-m-d H:i:s')]);

        if ($this->request->isAJAX()) {
            return $this->success([], lang('DFMS.message.updated'));
        }

        return redirect()->back()->with('success', lang('DFMS.message.updated'));
    }
}
