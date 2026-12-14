<?php

declare(strict_types=1);

namespace App\Controllers;

class SearchController extends BaseController
{
    public function index(): string
    {
        $this->requirePermission('dashboard.view');

        $term  = trim((string) $this->request->getGet('q'));
        $farmId = (int) ($this->farmId() ?? 0);
        $results = [];

        if ($term !== '' && $farmId > 0) {
            $like = '%' . $term . '%';
            $db   = db_connect();

            $results['animals'] = $db->table('animals')
                ->select('id, animal_code AS title, name AS subtitle')
                ->where('farm_id', $farmId)
                ->groupStart()->like('animal_code', $like)->orLike('name', $like)->groupEnd()
                ->limit(10)->get()->getResultArray();

            $results['customers'] = $db->table('customers')
                ->select('id, name AS title, phone AS subtitle')
                ->where('farm_id', $farmId)
                ->groupStart()->like('name', $like)->orLike('phone', $like)->orLike('email', $like)->groupEnd()
                ->limit(10)->get()->getResultArray();

            $results['invoices'] = $db->table('sales_invoices')
                ->select('id, invoice_no AS title, invoice_date AS subtitle')
                ->where('farm_id', $farmId)
                ->like('invoice_no', $like)
                ->limit(10)->get()->getResultArray();

            $results['employees'] = $db->table('employees')
                ->select('id, name AS title, designation AS subtitle')
                ->where('farm_id', $farmId)
                ->groupStart()->like('name', $like)->orLike('employee_code', $like)->orLike('phone', $like)->groupEnd()
                ->limit(10)->get()->getResultArray();
        }

        $paths = [
            'animals'   => 'animals',
            'customers' => 'sales/customers',
            'invoices'  => 'sales/invoices',
            'employees' => 'employees',
        ];

        return $this->render('search/index', [
            'term'    => $term,
            'results' => $results,
            'paths'   => $paths,
        ], lang('DFMS.component.search'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.component.search')],
        ]);
    }
}
