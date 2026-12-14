<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\FeedService;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Feed issue and ration issue. Both reduce stock and post the feed journal.
 */
class FeedController extends BaseController
{
    public function issueForm(): string
    {
        $this->requirePermission('feed.create');
        $farmId = $this->requireFarm();

        return $this->render('feed/issue_form', [
            'products' => $this->feed()->productsWithStock($farmId),
            'sheds'    => $this->sheds($farmId),
            'animals'  => db_connect()->table('animals')->select('id, animal_code, name')
                ->where('farm_id', $farmId)->where('status', 'active')->orderBy('animal_code')->get()->getResultArray(),
        ], lang('DFMS.feed.issue_feed'), lang('DFMS.nav.feed'));
    }

    public function issue(): RedirectResponse
    {
        $this->requirePermission('feed.create');
        $farmId = $this->requireFarm();

        try {
            $this->feed()->recordConsumption($farmId, (int) $this->auth()->id(), [
                'feed_product_id'  => $this->request->getPost('feed_product_id'),
                'quantity'         => (string) $this->request->getPost('quantity'),
                'consumption_date' => (string) $this->request->getPost('consumption_date'),
                'shed_id'          => $this->request->getPost('shed_id'),
                'animal_id'        => $this->request->getPost('animal_id'),
            ]);
        } catch (DomainException|InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Feed issue failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        dfms_flash(lang('DFMS.feed.issued'), 'success');

        return redirect()->to(site_url('feed/consumption'));
    }

    /**
     * Ration screen: choose recipe + shed, preview quantities against stock, post.
     */
    public function rationForm(): string
    {
        $this->requirePermission('feed.create');
        $farmId = $this->requireFarm();
        $db     = db_connect();

        $recipeId  = (int) ($this->request->getGet('recipe_id') ?? 0);
        $shedId    = (int) ($this->request->getGet('shed_id') ?? 0);
        $headInput = trim((string) ($this->request->getGet('head_count') ?? ''));
        $headCount = $headInput !== '' ? (int) $headInput : ($shedId > 0 ? $this->feed()->shedHeadCount($farmId, $shedId) : 0);
        $plan      = [];
        $planError = null;

        if ($recipeId > 0 && $shedId > 0) {
            try {
                $plan = $this->feed()->rationPlan($farmId, $recipeId, $headCount);
            } catch (DomainException $e) {
                $planError = $e->getMessage();
            }
        }

        return $this->render('feed/ration_form', [
            'recipes'   => $db->table('feed_recipes')->select('id, name')->where('farm_id', $farmId)->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'sheds'     => $this->sheds($farmId),
            'recipeId'  => $recipeId,
            'shedId'    => $shedId,
            'headCount' => $headCount,
            'plan'      => $plan,
            'planError' => $planError,
            'date'      => (string) ($this->request->getGet('date') ?? date('Y-m-d')),
            'canManage' => $this->permissions()->can('feed.manage'),
        ], lang('DFMS.feed.issue_ration'), lang('DFMS.nav.feed'));
    }

    public function ration(): RedirectResponse
    {
        $this->requirePermission('feed.create');
        $farmId = $this->requireFarm();

        $recipeId  = (int) $this->request->getPost('recipe_id');
        $shedId    = (int) $this->request->getPost('shed_id');
        $headCount = (int) $this->request->getPost('head_count');
        $date      = (string) $this->request->getPost('date');

        $ok = $this->attempt(
            fn () => $this->feed()->issueRation($farmId, (int) $this->auth()->id(), $recipeId, $shedId, $headCount, $date),
            lang('DFMS.feed.ration_issued'),
            'Ration issue',
        );

        return $ok
            ? redirect()->to(site_url('feed/consumption'))
            : redirect()->to(site_url('feed/ration?' . http_build_query(['recipe_id' => $recipeId, 'shed_id' => $shedId, 'head_count' => $headCount, 'date' => $date])));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sheds(int $farmId): array
    {
        return db_connect()->table('sheds')->select('id, shed_code, name')
            ->where('farm_id', $farmId)->where('status', 'active')->orderBy('name')->get()->getResultArray();
    }

    private function feed(): FeedService
    {
        return service('feedService');
    }
}
