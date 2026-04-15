<?php
// =============================================================
// Money Planner v2 — PlansController
// =============================================================

require_once ROOT_PATH . '/models/Plan.php';
require_once ROOT_PATH . '/models/Feature.php';

class PlansController
{
    private Plan    $planModel;
    private Feature $featureModel;

    public function __construct()
    {
        $this->planModel    = new Plan();
        $this->featureModel = new Feature();
    }

    public function index(): void
    {
        $userId        = auth_id();
        $currentPlanId = (int)($_SESSION['user']['plan_id'] ?? 1);

        // All active plans
        $plans = $this->planModel->active();

        // All features with access flag per plan
        $allFeatures = $this->featureModel->all();

        // Build: for each plan → set of feature names it includes
        $planFeatures = [];
        foreach ($plans as $plan) {
            $planFeatures[$plan['id']] = $this->featureModel->forPlan((int)$plan['id']);
        }

        $activePage = 'plans';
        $pageTitle  = __t('plans.title');
        require ROOT_PATH . '/views/plans/index.php';
    }
}
