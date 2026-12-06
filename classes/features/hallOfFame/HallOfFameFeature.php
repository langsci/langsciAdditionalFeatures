<?php

namespace APP\plugins\generic\langsciAdditionalFeatures\classes\features\hallOfFame;

use APP\core\Application;
use APP\plugins\generic\langsciAdditionalFeatures\LangsciAdditionalFeaturesPlugin;
use APP\plugins\generic\langsciAdditionalFeatures\classes\features\Feature;
use Illuminate\Support\Facades\Cache;
use PKP\components\forms\FieldText;
use PKP\components\forms\FormComponent;
use PKP\plugins\Hook;
use PKP\scheduledTask\PKPScheduler;

class HallOfFameFeature extends Feature
{
    public const CACHE_PREFIX = 'langsci-hall-of-fame-v2';

    public function getId(): string
    {
        return 'hallOfFame';
    }

    public function getLabelKey(): string
    {
        return 'plugins.generic.langsciAdditionalFeatures.hallOfFame.settingsLabel';
    }

    public function addContextSchemaProperties(object $schema): void
    {
        foreach ([
            'langsci_hallOfFame_startCounting',
            'langsci_hallOfFame_percentileRanks',
            'langsci_hallOfFame_recentDate',
            'langsci_hallOfFame_minNumberOfSeries',
        ] as $settingName) {
            $schema->properties->{$settingName} = (object) [
                'type' => 'string',
                'apiSummary' => true,
                'validation' => ['nullable'],
            ];
        }
    }

    public function addSettingsFields(FormComponent $form, $context): void
    {
        $form->addGroup([
            'id' => 'langsciHallOfFame',
            'label' => __('plugins.generic.langsciAdditionalFeatures.hallOfFame.settings.groupLabel'),
            'description' => __('plugins.generic.langsciAdditionalFeatures.hallOfFame.settings.groupDescription'),
            'showWhen' => [$this->getEnableFieldName(), true],
        ]);

        foreach ([
            'langsci_hallOfFame_startCounting' => 'startCounting',
            'langsci_hallOfFame_percentileRanks' => 'percentileRanks',
            'langsci_hallOfFame_recentDate' => 'recentDate',
            'langsci_hallOfFame_minNumberOfSeries' => 'minNumberOfSeries',
        ] as $settingName => $localeName) {
            $form->addField(new FieldText($settingName, [
                'label' => __('plugins.generic.langsciAdditionalFeatures.hallOfFame.settings.' . $localeName),
                'value' => $context->getData($settingName),
                'groupId' => 'langsciHallOfFame',
                'showWhen' => [$this->getEnableFieldName(), true],
            ]));
        }
    }

    public function registerSchedules(PKPScheduler $scheduler): void
    {
        $scheduler
            ->addSchedule(new HallOfFameScheduledTask())
            ->daily()
            ->name(HallOfFameScheduledTask::class)
            ->withoutOverlapping();
    }

    public function register(): void
    {
        Hook::add('LoadHandler', $this->loadHandler(...), Hook::SEQUENCE_CORE);
        Hook::add('User::PublicProfile::AdditionalItems', $this->addConsentField(...));
        Hook::add('User::edit', $this->saveConsent(...));
        Hook::add('userdao::getAdditionalFieldNames', $this->addUserSettingField(...));
        Hook::add('Context::edit', $this->invalidateAndDispatch(...));
    }

    public static function getCacheKey(int $contextId): string
    {
        return self::CACHE_PREFIX . ':' . $contextId;
    }

    public function loadHandler(string $hookName, array $args): bool
    {
        $handler = &$args[3];
        if ($args[0] !== 'halloffame' || $args[1] !== 'index') {
            return Hook::CONTINUE;
        }

        $handler = new HallOfFameHandler($this->plugin);
        return Hook::ABORT;
    }

    public function addConsentField(string $hookName, array $args): bool
    {
        $templateMgr = $args[1];
        $output = &$args[2];
        $request = Application::get()->getRequest();
        $user = $request->getUser();
        $templateMgr->assign([
            'consentLabel' => __('plugins.generic.langsciAdditionalFeatures.hallOfFame.consentLabel'),
            'hallOfFame' => $user ? (bool) $user->getData('hallOfFame') : false,
        ]);
        $output = $templateMgr->fetch($this->plugin->getTemplateResource('hallOfFame/consent.tpl'));
        return Hook::CONTINUE;
    }

    public function saveConsent(string $hookName, array $args): bool
    {
        $newUser = $args[0];
        $request = Application::get()->getRequest();
        $operation = $request->getRouter()->getRequestedOp($request);
        if ($operation !== 'savePublicProfile') {
            return Hook::CONTINUE;
        }

        $consent = $request->getUserVar('hallOfFame');
        $newUser->setData('hallOfFame', $consent === '1' || $consent === 1 ? 1 : 0);

        $context = $request->getContext();
        if ($context) {
            HallOfFameSnapshotJob::dispatchIfNeeded((int) $context->getId());
        }
        return Hook::CONTINUE;
    }

    public function addUserSettingField(string $hookName, array $args): bool
    {
        $fields = &$args[1];
        $fields[] = 'hallOfFame';
        return Hook::CONTINUE;
    }

    public function invalidateAndDispatch(string $hookName, array $args): bool
    {
        $context = $args[0] ?? null;
        $contextId = is_object($context) ? $context->getId() : null;
        if ($contextId) {
            HallOfFameSnapshotJob::dispatchIfNeeded((int) $contextId);
        }
        return Hook::CONTINUE;
    }
}
