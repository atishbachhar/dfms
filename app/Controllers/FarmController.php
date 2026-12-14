<?php

declare(strict_types=1);

namespace App\Controllers;

use Throwable;

class FarmController extends BaseController
{
    public function switch(): mixed
    {
        $farmId = (int) $this->request->getPost('farm_id');

        if ($farmId <= 0 || ! $this->farms()->switchFarm($farmId)) {
            if ($this->request->isAJAX()) {
                return $this->failure(lang('DFMS.forbidden'), [], 403);
            }

            return redirect()->back()->with('error', lang('DFMS.forbidden'));
        }

        if ($this->request->isAJAX()) {
            return $this->success(['farm_id' => $farmId], lang('DFMS.message.farm_switched'));
        }

        return redirect()->to(site_url('dashboard'))->with('success', lang('DFMS.message.farm_switched'));
    }
}
