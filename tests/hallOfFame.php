<?php

// Integration-level unit checks for Hall of Fame algorithms.
// Run from the OMP root: php plugins/generic/langsciAdditionalFeatures/tests/hallOfFame.php

$root = dirname(__DIR__, 4);
require $root . '/lib/pkp/lib/vendor/autoload.php';

define('PKP_STRICT_MODE', false);

require $root . '/plugins/generic/langsciAdditionalFeatures/classes/features/Feature.php';
require $root . '/plugins/generic/langsciAdditionalFeatures/classes/features/hallOfFame/HallOfFameFeature.php';
require $root . '/plugins/generic/langsciAdditionalFeatures/classes/features/hallOfFame/HallOfFameRepository.php';

use APP\plugins\generic\langsciAdditionalFeatures\classes\features\hallOfFame\HallOfFameFeature;
use APP\plugins\generic\langsciAdditionalFeatures\classes\features\hallOfFame\HallOfFameRepository;
use Gettext\Loader\PoLoader;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

check(HallOfFameFeature::getCacheKey(42) === 'langsci-hall-of-fame-v2:42', 'Cache key must include the press ID and snapshot version');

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

$formatBibliographyMethod = new ReflectionMethod(HallOfFameRepository::class, 'formatBibliography');
$formatBibliographyMethod->setAccessible(true);
$bibliography = $formatBibliographyMethod->invoke($repository, 'A <script>alert(1)</script>, B. ', '2026', '<img src=x onerror=alert(1)>', 'Series <em>name</em>', '1');
check(!str_contains($bibliography, '<script>') && !str_contains($bibliography, '<img'), 'Bibliography metadata must be escaped before template output');
check(str_contains($bibliography, '<i> &lt;img src=x onerror=alert(1)&gt;</i>'), 'Bibliography title escaping must preserve intentional title italics');

$displayPercentileMethod = new ReflectionMethod(HallOfFameRepository::class, 'getDisplayPercentile');
$displayPercentileMethod->setAccessible(true);
check($displayPercentileMethod->invoke($repository, 33.33333333333333, 3) === 100, 'Top rank must display at the 100th percentile');
check($displayPercentileMethod->invoke($repository, 100, 3) === 0, 'Bottom rank must display at the 0th percentile');
check($displayPercentileMethod->invoke($repository, 100, 1) === 100, 'A sole proofreader must display at the 100th percentile');

$maxAchievementMethod = new ReflectionMethod(HallOfFameRepository::class, 'getMaxAchievementUsers');
$maxAchievementMethod->setAccessible(true);
$maxAchievements = $maxAchievementMethod->invoke($repository, [
    ['user_id' => 1, 'submission_id' => 10],
    ['user_id' => 1, 'submission_id' => 11],
    ['user_id' => 2, 'submission_id' => 12],
    ['user_id' => 3, 'submission_id' => 13],
    ['user_id' => 3, 'submission_id' => 14],
]);
check($maxAchievements['maxAchievements'] === 2, 'The highest achievement count must be returned');
check($maxAchievements['maxAchievementUsers'] === [1, 3], 'All users tied for the highest achievement count must be returned');
check($maxAchievementMethod->invoke($repository, []) === ['maxAchievements' => 0, 'maxAchievementUsers' => []], 'No recent achievements must produce no star recipients');

$medalRecentAchievements = [
    ['user_id' => 1, 'submission_id' => 10],
    ['user_id' => 1, 'submission_id' => 11],
    ['user_id' => 2, 'submission_id' => 12],
    ['user_id' => 3, 'submission_id' => 13],
    ['user_id' => 3, 'submission_id' => 14],
    ['user_id' => 4, 'submission_id' => 15],
];
$recentWinners = $maxAchievementMethod->invoke($repository, $medalRecentAchievements)['maxAchievementUsers'];
check($recentWinners === [1, 3], 'Recent activity winners must be determined across all medal groups');
check(!in_array(4, $recentWinners, true), 'A bronze contributor below the overall maximum must not receive the recent activity state');

$removeMethod = new ReflectionMethod(HallOfFameRepository::class, 'removeSubmissionsBeforeDate');
$removeMethod->setAccessible(true);
$filtered = $removeMethod->invoke($repository, [
    ['user_id' => 1, 'submission_id' => 10],
    ['user_id' => 1, 'submission_id' => 11],
], [10 => '2024-01-01', 11 => '2023-12-31'], '20240101');
check(count($filtered) === 1 && $filtered[0]['submission_id'] === 10, 'Start-date filtering must retain only eligible publication dates');

$compileDir = sys_get_temp_dir() . '/langsci-hall-of-fame-' . bin2hex(random_bytes(8));
if (!mkdir($compileDir)) {
    throw new RuntimeException('Could not create Smarty compilation directory');
}
try {
    $smarty = new Smarty();
    $smarty->setCompileDir($compileDir);
    $loader = new PoLoader();
    $translations = $loader->loadFile($root . '/plugins/generic/langsciAdditionalFeatures/locale/en/locale.po');
    $smarty->registerPlugin('function', 'translate', function ($params) use (&$translations) {
        $translation = $translations->find(null, $params['key']);
        return str_replace('{$months}', (string) ($params['months'] ?? ''), $translation ? $translation->getTranslation() : $params['key']);
    });
    $smarty->registerFilter('pre', fn ($source) => preg_replace('/\{include file="frontend\/components\/[^"]+"[^}]*\}/', '', $source));
    $smarty->assign('snapshotPending', false);
    $smarty->assign('hallOfFameExampleData', false);
    $smarty->assign('baseUrl', '/omp');
    $smarty->assign('imageDirectory', 'plugins/generic/langsciAdditionalFeatures/img');
    $user = fn ($count) => [
        'fullName' => 'Contributor',
        'recentMaxAchievementUser' => false,
        'numberOfSubmissions' => $count,
        'rankPercentile' => 50,
        'submissions' => [],
    ];
    $smarty->assign('proofreader', [
        'userGroupName' => 'Proofreader',
        'maxAchievements' => 10,
        'userData' => [
            'gold' => ['user' => [$user(10)]],
            'silver' => ['user' => [$user(5)]],
            'bronze' => ['user' => [$user(1)]],
        ],
    ]);
    $template = $root . '/plugins/generic/langsciAdditionalFeatures/templates/frontend/pages/hallOfFame.tpl';
    $html = $smarty->fetch($template);
    preg_match_all('/class="hallofame_bar" aria-hidden="true" style="width: ([0-9.]+)%"/', $html, $matches);
    check($matches[1] === ['100', '50', '10'], 'Bars must use the same maximum across medal groups');
    preg_match_all('/<summary>.*?class="hallofame_bar".*?<\/summary>/s', $html, $summaries);
    check(count($summaries[0]) === 3, 'Bars must remain visible when contributor details are closed');
    $document = new DOMDocument();
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    check($xpath->query('//summary/span[@class="hallofame_contributor_info"][span[@class="hallofame_name"] and span[@class="hallofame_metrics"] and span[@class="hallofame_bar"]]')->length === 3, 'Bars must share a container with names and metrics, separate from the toggle');
    check($xpath->query('//span[@class="hallofame_metric"]')->length === 3, 'Only the publication metric must be displayed for each contributor');
    check($xpath->query('//span[@class="fa fa-book"]')->length === 3 && $xpath->query('//span[@class="fa fa-percent"]')->length === 0, 'Publication metrics must remain while percentile metrics are omitted');
    foreach (['gold', 'silver', 'bronze'] as $medal) {
        check($xpath->query('//ul[contains(concat(" ", normalize-space(@class), " "), " hallofame_list_' . $medal . ' ")]//span[@class="hallofame_bar"]')->length === 1, 'Each bar must belong to its medal group');
        check($xpath->query('//h3[contains(concat(" ", normalize-space(@class), " "), " hallofame_medal_' . $medal . ' ")]/img[@src="/omp/plugins/generic/langsciAdditionalFeatures/img/' . $medal . 'Medal.png" and @alt=""]')->length === 1, 'Each medal heading must show its decorative image');
    }

    $smarty->assign('proofreader', [
        'userGroupName' => 'Proofreader',
        'maxAchievements' => 10,
        'userData' => [
            'gold' => ['user' => [$user(10), $user(8)]],
            'silver' => ['user' => []],
            'bronze' => ['user' => []],
        ],
    ]);
    $html = $smarty->fetch($template);
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $ranks = $xpath->query('//ul[contains(concat(" ", normalize-space(@class), " "), " hallofame_list_gold ")]//span[@class="hallofame_rank"]');
    check($ranks->length === 2 && trim($ranks->item(0)->textContent) === '1.' && trim($ranks->item(1)->textContent) === '2.', 'Contributor numbering must follow rank order within each medal tier');

    $starUser = $user(1);
    $starUser['recentMaxAchievementUser'] = true;
    $staleTierWinner = $user(1);
    $staleTierWinner['mostActiveRecentPeriod'] = true;
    $smarty->assign('proofreader', [
        'userGroupName' => 'Proofreader',
        'maxAchievements' => 1,
        'userData' => [
            'gold' => ['user' => [$starUser]],
            'silver' => ['user' => [$staleTierWinner]],
        ],
    ]);
    $smarty->assign('settingRecency', 12);
    $html = $smarty->fetch($template);
    $starLabel = 'Most active proofreader of the last 12 months';
    check(str_contains($html, 'title="' . $starLabel . '"') && str_contains($html, 'aria-label="' . $starLabel . '"'), 'Star tooltip and accessible label must include the snapshot period');
    check(substr_count($html, 'src="/omp/plugins/generic/langsciAdditionalFeatures/img/recent.png"') === 1, 'Only the overall most active proofreader must receive the recent activity image');
    $smarty->assign('settingRecency', 1);
    check(str_contains($smarty->fetch($template), 'Most active proofreader of the last month'), 'A one-month period must use the singular label');
    $translations = $loader->loadFile($root . '/plugins/generic/langsciAdditionalFeatures/locale/de/locale.po');
    $smarty->assign('settingRecency', 12);
    check(str_contains($smarty->fetch($template), 'in den letzten 12 Monaten'), 'The period must be localized in German');

    $smarty->assign('proofreader', [
        'userGroupName' => 'Proofreader',
        'maxAchievements' => 3,
        'userData' => ['gold' => ['user' => [$user(1)]]],
    ]);
    $html = $smarty->fetch($template);
    preg_match('/class="hallofame_bar" aria-hidden="true" style="width: ([0-9.]+)%"/', $html, $fractionalBar);
    check(isset($fractionalBar[1]) && abs((float) $fractionalBar[1] - 100 / 3) < 0.0001, 'Fractional bar widths must be proportional');
    $smarty->assign('proofreader', [
        'userGroupName' => 'Proofreader',
        'maxAchievements' => 0,
        'userData' => ['gold' => ['user' => [$user(0)]]],
    ]);
    $html = $smarty->fetch($template);
    check(str_contains($html, 'class="hallofame_bar" aria-hidden="true" style="width: 0%"'), 'A zero maximum must render a zero-width bar');
} finally {
    foreach (glob($compileDir . '/*') as $file) {
        unlink($file);
    }
    rmdir($compileDir);
}

echo "Hall of Fame isolated checks passed\n";
