<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Animal lifecycle workflows that are more than a CRUD write: shed transfer
 * and sale (which posts a journal and retires the animal).
 */
class AnimalController extends BaseApiController
{
    public function transfer(int $id)
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('animals.transfer')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $animal = $this->farmRow('animals', $id, $farmId);

        if ($animal === null) {
            return $this->failure(lang('DFMS.api.animal_not_found'), [], 404);
        }

        if ($animal['status'] !== 'active') {
            return $this->failure(lang('DFMS.api.animal_not_active'), [], 422);
        }

        $input = $this->input();
        $toShedId = (int) ($input['to_shed_id'] ?? 0);
        $date     = trim((string) ($input['transfer_date'] ?? date('Y-m-d')));
        $reason   = trim((string) ($input['reason'] ?? ''));

        if ($toShedId <= 0) {
            return $this->failure(lang('DFMS.api.transfer_shed_required'), [], 422);
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return $this->failure(lang('DFMS.api.invalid_date'), [], 422);
        }

        $shed = $this->farmRow('sheds', $toShedId, $farmId);

        if ($shed === null) {
            return $this->failure(lang('DFMS.api.shed_not_found'), [], 404);
        }

        $db  = db_connect();
        $now = gmdate('Y-m-d H:i:s');

        $db->transStart();

        try {
            $current = $db->table('animal_shed_assignments')
                ->where('farm_id', $farmId)
                ->where('animal_id', $id)
                ->where('end_date', null)
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
            $fromShedId = $current === null ? null : (int) $current['shed_id'];

            if ($fromShedId === $toShedId) {
                throw new DomainException(lang('DFMS.api.same_shed'));
            }

            if ($current !== null) {
                $db->table('animal_shed_assignments')->where('id', (int) $current['id'])
                    ->update(['end_date' => $date, 'updated_at' => $now]);
            }

            $db->table('animal_shed_assignments')->insert([
                'farm_id'    => $farmId,
                'animal_id'  => $id,
                'shed_id'    => $toShedId,
                'start_date' => $date,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $db->table('animal_transfers')->insert([
                'farm_id'       => $farmId,
                'animal_id'     => $id,
                'from_shed_id'  => $fromShedId,
                'to_shed_id'    => $toShedId,
                'transfer_date' => $date,
                'reason'        => $reason === '' ? null : mb_substr($reason, 0, 255),
                'approved_by'   => $this->userId(),
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $transferId = (int) $db->insertID();

            $this->event($farmId, $id, 'transfer', $date, lang('DFMS.api.event_transfer', [$animal['animal_code'], (string) $shed['name']]), [
                'from_shed_id' => $fromShedId,
                'to_shed_id'   => $toShedId,
            ], $now);

            service('auditService')->log('transfer', 'animals', $id, null, [
                'transfer_id'  => $transferId,
                'from_shed_id' => $fromShedId,
                'to_shed_id'   => $toShedId,
                'transfer_date' => $date,
            ], $farmId, $this->userId());

            $db->transComplete();
        } catch (DomainException|InvalidArgumentException $e) {
            $db->transRollback();

            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'API animal transfer failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        $row = $db->table('animal_transfers t')
            ->select('t.*, a.animal_code, a.name AS animal_name, fs.name AS from_shed, ts.name AS to_shed')
            ->join('animals a', 'a.id = t.animal_id AND a.farm_id = t.farm_id', 'left')
            ->join('sheds fs', 'fs.id = t.from_shed_id AND fs.farm_id = t.farm_id', 'left')
            ->join('sheds ts', 'ts.id = t.to_shed_id AND ts.farm_id = t.farm_id', 'left')
            ->where('t.farm_id', $farmId)->where('t.id', $transferId)
            ->get()->getRowArray();

        return $this->success($row, lang('DFMS.api.transferred'), null, 201);
    }

    public function sale(int $id)
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('animals.sell')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $animal = $this->farmRow('animals', $id, $farmId);

        if ($animal === null) {
            return $this->failure(lang('DFMS.api.animal_not_found'), [], 404);
        }

        if ($animal['status'] !== 'active') {
            return $this->failure(lang('DFMS.api.animal_not_active'), [], 422);
        }

        $input    = $this->input();
        $date     = trim((string) ($input['sale_date'] ?? date('Y-m-d')));
        $price    = (float) ($input['sale_price'] ?? $input['price'] ?? 0);
        $customer = (int) ($input['customer_id'] ?? 0);
        $method   = strtolower(trim((string) ($input['payment_method'] ?? 'cash')));

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return $this->failure(lang('DFMS.api.invalid_date'), [], 422);
        }

        if ($price <= 0) {
            return $this->failure(lang('DFMS.api.sale_price_required'), [], 422);
        }

        if (! in_array($method, ['cash', 'bank', 'upi', 'cheque', 'credit'], true)) {
            return $this->failure(lang('DFMS.api.payment_method'), [], 422);
        }

        if ($customer > 0 && $this->farmRow('customers', $customer, $farmId) === null) {
            return $this->failure(lang('DFMS.api.customer_not_found'), [], 404);
        }

        if ($method === 'credit' && $customer <= 0) {
            return $this->failure(lang('DFMS.api.customer_required_for_credit'), [], 422);
        }

        $debitCode = match ($method) {
            'bank', 'upi', 'cheque' => '1010',
            'credit'                => '1100',
            default                 => '1000',
        };

        $db  = db_connect();
        $now = gmdate('Y-m-d H:i:s');

        $db->transStart();

        try {
            $debitAccount  = $this->accountId($farmId, $debitCode);
            $incomeAccount = $this->accountId($farmId, '4100');
            $amount        = number_format($price, 2, '.', '');

            $db->table('animal_sales')->insert([
                'farm_id'     => $farmId,
                'animal_id'   => $id,
                'customer_id' => $customer > 0 ? $customer : null,
                'sale_date'   => $date,
                'sale_price'  => $amount,
                'status'      => 'draft',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $saleId = (int) $db->insertID();

            $party = $customer > 0
                ? ['party_type' => 'customer', 'party_id' => $customer]
                : [];

            $journalId = service('accountingService')->createJournal(
                $farmId,
                $date,
                'Animal sale ' . $animal['animal_code'],
                [
                    ['account_id' => $debitAccount, 'debit' => $amount, 'description' => $animal['animal_code'] . ' sale'] + $party,
                    ['account_id' => $incomeAccount, 'credit' => $amount, 'description' => $animal['animal_code'] . ' sale'] + $party,
                ],
                'animal_sale',
                $saleId,
                $this->userId(),
            );
            service('accountingService')->postJournal($journalId, $this->userId());

            $db->table('animal_sales')->where('id', $saleId)->update([
                'status'           => 'posted',
                'journal_entry_id' => $journalId,
                'updated_at'       => $now,
            ]);

            $db->table('animals')->where('farm_id', $farmId)->where('id', $id)->update([
                'status'      => 'sold',
                'updated_at'  => $now,
            ]);

            $this->event($farmId, $id, 'sale', $date, lang('DFMS.api.event_sale', [$animal['animal_code'], $amount]), [
                'customer_id'   => $customer > 0 ? $customer : null,
                'payment_method' => $method,
                'journal_id'   => $journalId,
            ], $now);

            service('auditService')->log('sell', 'animals', $id, ['status' => $animal['status']], [
                'sale_id'    => $saleId,
                'sale_price' => $amount,
                'journal_id' => $journalId,
            ], $farmId, $this->userId());

            $db->transComplete();
        } catch (DomainException|InvalidArgumentException $e) {
            $db->transRollback();

            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'API animal sale failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        $row = $db->table('animal_sales s')
            ->select('s.*, a.animal_code, a.name AS animal_name, c.name AS customer_name, je.journal_no')
            ->join('animals a', 'a.id = s.animal_id AND a.farm_id = s.farm_id', 'left')
            ->join('customers c', 'c.id = s.customer_id AND c.farm_id = s.farm_id', 'left')
            ->join('journal_entries je', 'je.id = s.journal_entry_id AND je.farm_id = s.farm_id', 'left')
            ->where('s.farm_id', $farmId)->where('s.id', $saleId)
            ->get()->getRowArray();

        return $this->success($row, lang('DFMS.api.sold'), null, 201);
    }

    private function accountId(int $farmId, string $code): int
    {
        $row = db_connect()->table('accounts')
            ->select('id')->where(['farm_id' => $farmId, 'account_code' => $code])
            ->get()->getRowArray();

        if ($row === null) {
            throw new DomainException(lang('DFMS.accountNotPostable'));
        }

        return (int) $row['id'];
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function event(int $farmId, int $animalId, string $type, string $date, string $description, array $metadata, string $now): void
    {
        db_connect()->table('animal_events')->insert([
            'farm_id'       => $farmId,
            'animal_id'     => $animalId,
            'event_type'    => $type,
            'event_date'    => $date,
            'description'   => $description,
            'metadata_json' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_by'    => $this->userId(),
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }
}
