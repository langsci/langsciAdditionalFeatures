<?php

namespace APP\plugins\generic\langsciAdditionalFeatures\classes\features\hallOfFame;

use Illuminate\Support\Facades\DB;
use PKP\scheduledTask\ScheduledTask;

class HallOfFameScheduledTask extends ScheduledTask
{
    public function getName(): string
    {
        return __('plugins.generic.langsciAdditionalFeatures.hallOfFame.scheduledTask');
    }

    protected function executeActions(): bool
    {
        $contextIds = app()->get('context')->getIds(['isEnabled' => true]);
        foreach ($contextIds as $contextId) {
            $enabled = DB::table('press_settings')
                ->where('press_id', $contextId)
                ->where('setting_name', 'langsciEnabledFeatures')
                ->value('setting_value');
            $features = $enabled ? json_decode((string) $enabled, true) : [];
            if (is_array($features) && in_array('hallOfFame', $features, true)) {
                HallOfFameSnapshotJob::dispatchIfNeeded((int) $contextId);
            }
        }
        return true;
    }
}
