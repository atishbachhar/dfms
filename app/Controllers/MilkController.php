<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\MilkProductionService;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use Throwable;

/**
 * Herd-wide milk yield entry for one date and session.
 */
class MilkController extends BaseController
{
    public function entry(): string
    {
        $this->requirePermission('milk.create');
        $farmId = $this->requireFarm();

        $date    = (string) ($this->request->getGet('date') ?: date('Y-m-d'));
        $session = (string) ($this->request->getGet('session') ?: (date('H') < 14 ? 'morning' : 'evening'));
        $shedId  = (int) ($this->request->getGet('shed_id') ?? 0);
        $rows    = [];
        $error   = null;

        try {
            $rows = $this->milk()->sheet($farmId, $date, $session, $shedId ?: null);
        } catch (DomainException $e) {
            $error   = $e->getMessage();
            $date    = date('Y-m-d');
            $session = 'morning';
        }

        return $this->render('milk/entry', [
            'rows'     => $rows,
            'date'     => $date,
            'session'  => $session,
            'shedId'   => $shedId,
            'sheds'    => db_connect()->table('sheds')->select('id, shed_code, name')->where('farm_id', $farmId)->orderBy('name')->get()->getResultArray(),
            'totals'   => $this->milk()->dayTotals($farmId, $date),
            'error'    => $error,
            'maxLitre' => MilkProductionService::MAX_LITRE,
        ], lang('DFMS.milk.entry_title'), lang('DFMS.nav.milk'));
    }

    public function save(): RedirectResponse
    {
        $this->requirePermission('milk.create');
        $farmId = $this->requireFarm();

        $date    = (string) $this->request->getPost('production_date');
        $session = (string) $this->request->getPost('session');
        $shedId  = (int) ($this->request->getPost('shed_id') ?? 0);
        $entries = $this->request->getPost('entries');
        $back    = site_url('milk/production') . '?' . http_build_query(array_filter(['date' => $date, 'session' => $session, 'shed_id' => $shedId ?: null]));

        try {
            $result = $this->milk()->save(
                $farmId,
                (int) $this->auth()->id(),
                $date,
                $session,
                is_array($entries) ? $entries : [],
                $this->permissions()->can('milk.approve'),
            );
        } catch (DomainException $e) {
            return redirect()->to($back)->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Milk entry failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->to($back)->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        $this->audit()->log('create', 'milk_productions', 0, null, ['date' => $date, 'session' => $session] + $result);
        dfms_flash(lang('DFMS.milk.saved_summary', [$result['created'], $result['updated'], $result['unchanged']]), 'success');

        return redirect()->to($back);
    }

    private function milk(): MilkProductionService
    {
        return service('milkProductionService');
    }
}
