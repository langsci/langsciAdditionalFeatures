<?php

// Integration-level unit checks for Hall of Fame legacy-equivalent algorithms.
// Run from the OMP root: php plugins/generic/langsciAdditionalFeatures/tests/hallOfFame.php

$root = dirname(__DIR__, 4);
require $root . '/lib/pkp/lib/vendor/autoload.php';

define('PKP_STRICT_MODE', false);

require $root . '/plugins/generic/langsciAdditionalFeatures/classes/features/Feature.php';
require $root . '/plugins/generic/langsciAdditionalFeatures/classes/features/hallOfFame/HallOfFameFeature.php';
require $root . '/plugins/generic/langsciAdditionalFeatures/classes/features/hallOfFame/HallOfFameRepository.php';

use APP\plugins\generic\langsciAdditionalFeatures\classes\features\hallOfFame\HallOfFameFeature;
use APP\plugins\generic\langsciAdditionalFeatures\classes\features\hallOfFame\HallOfFameRepository;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

check(HallOfFameFeature::getCacheKey(42) === 'langsci-hall-of-fame:42', 'Cache key must include the press ID');

$repository = new HallOfFameRepository();

$rankMethod = new ReflectionMethod(HallOfFameRepository::class, 'getRankPercentiles');
$rankMethod->setAccessible(true);
$ranks = $rankMethod->invoke($repository, [
    ['user_id' => 1, 'submission_id' => 10],
    ['user_id' => 1, 'submission_id' => 11],
    ['user_id' => 2, 'submission_id' => 12],
    ['user_id' => 3, 'submission_id' => 13],
]);
check(abs($ranks[2] - 33.33333333333333) < 0.0001, 'Legacy mean rank for the first achievement-count group must be preserved');
check(abs($ranks[1] - 83.33333333333333) < 0.0001, 'Legacy mean rank for tied achievement-count groups must be preserved');

$removeMethod = new ReflectionMethod(HallOfFameRepository::class, 'removeSubmissionsBeforeDate');
$removeMethod->setAccessible(true);
$filtered = $removeMethod->invoke($repository, [
    ['user_id' => 1, 'submission_id' => 10],
    ['user_id' => 1, 'submission_id' => 11],
], [10 => '2024-01-01', 11 => '2023-12-31'], '20240101');
check(count($filtered) === 1 && $filtered[0]['submission_id'] === 10, 'Start-date filtering must retain only eligible publication dates');

$medalCountMethod = new ReflectionMethod(HallOfFameRepository::class, 'rankMedalCount');
$medalCountMethod->setAccessible(true);
$medalCount = [
    1 => ['numberOfgold' => 0, 'numberOfsilver' => 0, 'numberOfbronze' => 0, 'numberOfseries' => 0, 'numberOfrecent' => 0],
    2 => ['numberOfgold' => 0, 'numberOfsilver' => 0, 'numberOfbronze' => 0, 'numberOfseries' => 0, 'numberOfrecent' => 0],
];
$medalCountMethod->invokeArgs($repository, [&$medalCount]);
check($medalCount[1]['rank'] === 1 && $medalCount[2]['rank'] === 1, 'Legacy medal-count ties must retain the legacy rank behavior');

echo "Hall of Fame isolated checks passed\n";
