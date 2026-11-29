<?php

namespace APP\plugins\generic\langsciAdditionalFeatures\classes\features\hallOfFame;

use Illuminate\Support\Facades\Cache;
use PKP\jobs\BaseJob;

class HallOfFameSnapshotJob extends BaseJob
{
    public function __construct(private int $contextId)
    {
        parent::__construct();
    }

    public static function dispatchIfNeeded(int $contextId): void
    {
        $lockKey = 'langsci-hall-of-fame:dispatch:' . $contextId;
        if (Cache::add($lockKey, true, 300)) {
            static::dispatch($contextId);
        }
    }

    public function handle(): void
    {
        $snapshot = (new HallOfFameRepository())->buildSnapshot($this->contextId);
        Cache::forever(HallOfFameFeature::getCacheKey($this->contextId), $snapshot);
    }
}
