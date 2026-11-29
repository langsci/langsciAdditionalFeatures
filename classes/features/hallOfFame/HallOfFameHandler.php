<?php

namespace APP\plugins\generic\langsciAdditionalFeatures\classes\features\hallOfFame;

use APP\core\Application;
use APP\handler\Handler;
use APP\plugins\generic\langsciAdditionalFeatures\LangsciAdditionalFeaturesPlugin;
use APP\template\TemplateManager;
use Illuminate\Support\Facades\Cache;

class HallOfFameHandler extends Handler
{
    public function __construct(private LangsciAdditionalFeaturesPlugin $plugin)
    {
        parent::__construct();
    }

    public function index($args, $request)
    {
        $context = $request->getContext();
        if (!$context || !$this->plugin->isFeatureEnabled('hallOfFame', $context)) {
            return;
        }

        $contextId = (int) $context->getId();
        $snapshot = Cache::get(HallOfFameFeature::getCacheKey($contextId));
        if (!$snapshot) {
            HallOfFameSnapshotJob::dispatchIfNeeded($contextId);
            $snapshot = [
                'generatedAt' => null,
                'proofreader' => ['userGroupName' => 'Proofreader', 'userData' => [], 'maxNameLength' => 0, 'maxAchievements' => 0],
                'typesetter' => ['userGroupName' => 'Typesetter', 'userData' => [], 'maxNameLength' => 0, 'maxAchievements' => 0],
                'medalCount' => [],
                'maxNameLength' => 0,
                'settings' => [],
            ];
        }

        $templateMgr = TemplateManager::getManager($request);
        $this->setupTemplate($request);
        $templateMgr->assign('pageTitle', 'plugins.generic.langsciAdditionalFeatures.hallOfFame.title');
        $templateMgr->assign('proofreader', $snapshot['proofreader']);
        $templateMgr->assign('typesetter', $snapshot['typesetter']);
        $templateMgr->assign('medalCount', $snapshot['medalCount']);
        $templateMgr->assign('maxNameLength', $snapshot['maxNameLength']);
        $templateMgr->assign('generatedAt', $snapshot['generatedAt']);
        $templateMgr->assign('snapshotPending', empty($snapshot['generatedAt']));
        $settings = $snapshot['settings'];
        $templateMgr->assign('settingRecency', $settings['langsci_hallOfFame_recentDate'] ?? '');
        $percentiles = isset($settings['langsci_hallOfFame_percentileRanks'])
            ? array_map('trim', explode(',', (string) $settings['langsci_hallOfFame_percentileRanks']))
            : [];
        $templateMgr->assign('percentileRankGold', $percentiles[0] ?? '');
        $templateMgr->assign('percentileRankSilver', $percentiles[1] ?? '');
        $templateMgr->assign('baseUrl', $request->getBaseUrl());
        $templateMgr->assign('imageDirectory', $this->plugin->getPluginPath() . '/templates/hallOfFame/img');
        $templateMgr->display($this->plugin->getTemplateResource('frontend/pages/hallOfFame.tpl'));
    }
}
