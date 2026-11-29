<?php

namespace APP\plugins\generic\langsciAdditionalFeatures\classes\features\hallOfFame;

use APP\submission\Submission;
use APP\facades\Repo;
use Illuminate\Support\Facades\DB;

class HallOfFameRepository
{
    private array $prizes = ['gold', 'silver', 'bronze', 'series', 'recent'];

    public function buildSnapshot(int $contextId): array
    {
        $settings = $this->getSettings($contextId);
        $proofreader = $this->getDataForUserGroup('Proofreader', $contextId, $settings);
        $typesetter = $this->getDataForUserGroup('Typesetter', $contextId, $settings);

        $proofreader ??= ['userGroupName' => 'Proofreader', 'userData' => [], 'medalCount' => [], 'maxNameLength' => 0, 'maxAchievements' => 0];
        $typesetter ??= ['userGroupName' => 'Typesetter', 'userData' => [], 'medalCount' => [], 'maxNameLength' => 0, 'maxAchievements' => 0];

        $medalCount = $proofreader['medalCount'] ?? [];
        foreach (($typesetter['medalCount'] ?? []) as $userId => $data) {
            if (!isset($medalCount[$userId])) {
                $medalCount[$userId] = $data;
            } else {
                foreach ($this->prizes as $prize) {
                    $medalCount[$userId]['numberOf' . $prize] += $data['numberOf' . $prize];
                    if (isset($data['type'][$prize])) {
                        foreach ($data['type'][$prize] as $key => $value) {
                            $medalCount[$userId]['type'][$prize][$key] = $value;
                        }
                    }
                }
            }
        }
        $this->rankMedalCount($medalCount);

        uasort($medalCount, function (array $a, array $b): int {
            foreach (['numberOfgold', 'numberOfsilver', 'numberOfbronze', 'numberOfseries', 'numberOfrecent'] as $field) {
                if ($a[$field] !== $b[$field]) {
                    return $b[$field] <=> $a[$field];
                }
            }
            return 0;
        });

        return [
            'generatedAt' => date('c'),
            'proofreader' => $proofreader,
            'typesetter' => $typesetter,
            'medalCount' => $medalCount,
            'maxNameLength' => max($proofreader['maxNameLength'] ?? 0, $typesetter['maxNameLength'] ?? 0),
            'settings' => $settings,
        ];
    }

    private function getSettings(int $contextId): array
    {
        $names = [
            'langsci_hallOfFame_startCounting',
            'langsci_hallOfFame_recentDate',
            'langsci_hallOfFame_percentileRanks',
            'langsci_hallOfFame_minNumberOfSeries',
            'langsci_hallOfFame_medalCount',
        ];
        $settings = [];
        $rows = DB::table('press_settings')
            ->where('press_id', $contextId)
            ->whereIn('setting_name', $names)
            ->get(['setting_name', 'setting_value']);
        foreach ($rows as $row) {
            $settings[$row->setting_name] = $row->setting_value;
        }
        return $settings;
    }

    public function getDataForUserGroup(string $roleName, int $contextId, array $settings): ?array
    {
        $userGroupId = DB::table('user_groups as ug')
            ->join('user_group_settings as ugs', 'ugs.user_group_id', '=', 'ug.user_group_id')
            ->where('ug.context_id', $contextId)
            ->where('ugs.setting_name', 'name')
            ->where('ugs.setting_value', $roleName)
            ->value('ug.user_group_id');
        if (!$userGroupId) {
            return null;
        }

        $achievements = DB::table('stage_assignments as sa')
            ->join('user_settings as us', 'us.user_id', '=', 'sa.user_id')
            ->where('sa.user_group_id', $userGroupId)
            ->where('us.setting_name', 'hallOfFame')
            ->where('us.setting_value', 1)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('publications as p')
                    ->whereColumn('p.submission_id', 'sa.submission_id')
                    ->where('p.status', Submission::STATUS_PUBLISHED);
            })
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))->from('users as u')->whereColumn('u.user_id', 'sa.user_id');
            })
            ->get(['sa.user_id', 'sa.submission_id'])
            ->map(fn ($row) => ['user_id' => (int) $row->user_id, 'submission_id' => (int) $row->submission_id])
            ->all();

        $publicationDates = DB::table('publications as p')
            ->join('submissions as s', 's.submission_id', '=', 'p.submission_id')
            ->where('s.context_id', $contextId)
            ->where('p.status', Submission::STATUS_PUBLISHED)
            ->get(['p.submission_id', 'p.date_published'])
            ->mapWithKeys(fn ($row) => [$row->submission_id => $row->date_published])
            ->all();

        $startCounting = $settings['langsci_hallOfFame_startCounting'] ?? '';
        if (strlen((string) $startCounting) === 8 && ctype_digit((string) $startCounting)) {
            $achievements = $this->removeSubmissionsBeforeDate($achievements, $publicationDates, (string) $startCounting);
        }

        $rankPercentiles = $this->getRankPercentiles($achievements);
        $numberOfAchievements = $this->getNumberOfAchievements($achievements);
        $percentileRanks = $this->parsePercentileRanks($settings['langsci_hallOfFame_percentileRanks'] ?? '');

        $maxSeriesResults = ['maxSeries' => 0, 'maxSeriesUsers' => []];
        $minSeries = $settings['langsci_hallOfFame_minNumberOfSeries'] ?? '';
        if (ctype_digit((string) $minSeries)) {
            $maxSeriesResults = $this->getMaxSeriesUsers($achievements);
            if ($maxSeriesResults['maxSeries'] < (int) $minSeries) {
                $maxSeriesResults['maxSeriesUsers'] = [];
            }
        }

        $recentUsers = [];
        $maxRecentAchievements = 0;
        $recency = $settings['langsci_hallOfFame_recentDate'] ?? '';
        if (ctype_digit((string) $recency)) {
            $date = new \DateTimeImmutable();
            $date = $date->sub(new \DateInterval('P' . (int) $recency . 'M'));
            $recentAchievements = $this->removeSubmissionsBeforeDate($achievements, $publicationDates, $date->format('Ymd'));
            $recentResults = $this->getMaxAchievementUsers($recentAchievements);
            $recentUsers = $recentResults['maxAchievementUsers'];
            $maxRecentAchievements = $recentResults['maxAchievements'];
        }

        $userData = ['gold' => ['user' => []], 'silver' => ['user' => []], 'bronze' => ['user' => []]];
        $medalCount = [];
        $maxNameLength = 0;
        $seenAchievements = [];

        foreach ($achievements as $achievement) {
            $userId = $achievement['user_id'];
            $submissionId = $achievement['submission_id'];
            $seenAchievements[$userId][$submissionId] = true;

            $user = Repo::user()->get($userId);
            if (!$user) {
                continue;
            }

            $count = $numberOfAchievements[$userId] ?? 0;
            $rankPercentile = round($rankPercentiles[$count] ?? 0, 1);
            $fullName = $this->getUserFullName($user, $contextId);
            $lastName = $this->getUserFamilyName($user, $contextId);
            $nameLength = strlen($fullName);
            $maxNameLength = min(max($maxNameLength, $nameLength), 17);

            $medal = 'bronze';
            if (isset($percentileRanks[0]) && $rankPercentile <= $percentileRanks[0]) {
                $medal = 'gold';
            } elseif (isset($percentileRanks[1]) && $rankPercentile <= $percentileRanks[1]) {
                $medal = 'silver';
            }

            if (!isset($medalCount[$userId])) {
                $medalCount[$userId] = $this->initializeMedalCount($userId, $user, $contextId);
            }

            $entry =& $userData[$medal]['user'][$userId];
            if (!isset($entry)) {
                $entry = [
                    'rankPercentile' => 100 - (int) round($rankPercentile, 0),
                    'userId' => $userId,
                    'fullName' => $fullName,
                    'lastName' => $lastName,
                    'numberOfSubmissions' => 0,
                    'submissions' => [],
                ];
            }
            $entry['numberOfSubmissions']++;
            $entry['submissions'][$submissionId] = [
                'name' => $this->getBibliography($submissionId, $contextId),
                'path' => null,
            ];

            $entry['maxSeriesUser'] = in_array($userId, $maxSeriesResults['maxSeriesUsers'], true);
            $entry['recentMaxAchievementUser'] = in_array($userId, $recentUsers, true);
        }

        foreach ($medalCount as $userId => &$count) {
            foreach ($this->prizes as $prize) {
                $count['numberOf' . $prize] = !empty($count['type'][$prize][$roleName]) ? 1 : 0;
            }
        }
        unset($count);

        foreach (['gold', 'silver', 'bronze'] as $medal) {
            if (!empty($userData[$medal]['user'])) {
                $values = array_values($userData[$medal]['user']);
                usort($values, function (array $a, array $b): int {
                    if ($a['numberOfSubmissions'] === $b['numberOfSubmissions']) {
                        return strcasecmp($a['lastName'], $b['lastName']);
                    }
                    return $b['numberOfSubmissions'] <=> $a['numberOfSubmissions'];
                });
                $userData[$medal]['user'] = $values;
            } else {
                $userData[$medal]['user'] = [];
            }
        }

        return [
            'userGroupName' => $roleName,
            'userData' => $userData,
            'medalCount' => $medalCount,
            'maxNameLength' => $maxNameLength,
            'maxAchievements' => empty($numberOfAchievements) ? 0 : max($numberOfAchievements),
            'maxSeries' => $maxSeriesResults['maxSeries'],
            'maxSeriesUsers' => $maxSeriesResults['maxSeriesUsers'],
            'maxRecentAchievements' => $maxRecentAchievements,
            'maxRecentAchievementUsers' => $recentUsers,
        ];
    }

    private function initializeMedalCount(int $userId, $user, int $contextId): array
    {
        $count = ['name' => $this->getUserFullName($user, $contextId), 'type' => []];
        foreach ($this->prizes as $prize) {
            $count['numberOf' . $prize] = 0;
            $count['type'][$prize] = [];
        }
        return $count;
    }

    private function getUserFullName($user, int $contextId): string
    {
        $locale = $this->getContextLocale($contextId);
        $fullName = $user->getFullName(false, false, $locale);
        if ($fullName !== '') {
            return $fullName;
        }
        $names = $user->getFullNames(false, false);
        return trim((string) ($names[$locale] ?? reset($names) ?: ''));
    }

    private function getUserFamilyName($user, int $contextId): string
    {
        $locale = $this->getContextLocale($contextId);
        $familyName = $user->getFamilyName($locale);
        if (is_array($familyName)) {
            $familyName = $familyName[$locale] ?? reset($familyName);
        }
        if (!$familyName) {
            $familyNames = $user->getFamilyName(null);
            if (is_array($familyNames)) {
                $familyName = $familyNames[$locale] ?? reset($familyNames);
            } else {
                $familyName = $familyNames;
            }
        }
        return trim((string) $familyName);
    }

    private function getContextLocale(int $contextId): string
    {
        $context = app()->get('context')->get($contextId);
        return $context ? $context->getPrimaryLocale() : 'en_US';
    }

    private function parsePercentileRanks(string $value): array
    {
        if ($value === '') {
            return [];
        }
        return array_map('trim', explode(',', $value));
    }

    private function removeSubmissionsBeforeDate(array $achievements, array $publicationDates, string $date): array
    {
        foreach ($achievements as $key => $achievement) {
            $submissionId = $achievement['submission_id'];
            $publicationDate = str_replace('-', '', (string) ($publicationDates[$submissionId] ?? ''));
            if ($publicationDate === '' || strcmp($publicationDate, $date) < 0) {
                unset($achievements[$key]);
            }
        }
        return array_values($achievements);
    }

    private function getNumberOfAchievements(array $achievements): array
    {
        $counts = [];
        foreach ($achievements as $achievement) {
            $counts[$achievement['user_id']] = ($counts[$achievement['user_id']] ?? 0) + 1;
        }
        return $counts;
    }

    private function getMaxAchievementUsers(array $achievements): array
    {
        $counts = $this->getNumberOfAchievements($achievements);
        if (!$counts) {
            return ['maxAchievements' => 0, 'maxAchievementUsers' => []];
        }
        $max = max($counts);
        return ['maxAchievements' => $max, 'maxAchievementUsers' => array_keys(array_filter($counts, fn ($count) => $count === $max))];
    }

    private function getMaxSeriesUsers(array $achievements): array
    {
        $seriesByUser = [];
        foreach ($achievements as $achievement) {
            $submission = Repo::submission()->get($achievement['submission_id']);
            if (!$submission) {
                continue;
            }
            $publication = $submission->getCurrentPublication();
            $seriesId = $publication ? $publication->getData('seriesId') : null;
            if ($seriesId) {
                $seriesByUser[$achievement['user_id']][$seriesId] = true;
            }
        }
        $counts = array_map('count', $seriesByUser);
        if (!$counts) {
            return ['maxSeries' => 0, 'maxSeriesUsers' => []];
        }
        $max = max($counts);
        return ['maxSeries' => $max, 'maxSeriesUsers' => array_keys(array_filter($counts, fn ($count) => $count === $max))];
    }

    private function getRankPercentiles(array $achievements): array
    {
        $counts = $this->getNumberOfAchievements($achievements);
        if (!$counts) {
            return [];
        }
        $rows = [];
        foreach ($counts as $userId => $count) {
            $rows[] = ['userId' => $userId, 'numberOfSubmissions' => $count];
        }
        usort($rows, fn ($a, $b) => $b['numberOfSubmissions'] <=> $a['numberOfSubmissions']);
        $numberOfUsers = count($rows);
        $frequency = [];
        foreach ($rows as $index => $row) {
            $frequency[$row['numberOfSubmissions']]['count'] = ($frequency[$row['numberOfSubmissions']]['count'] ?? 0) + 1;
            $frequency[$row['numberOfSubmissions']]['sum'] = ($frequency[$row['numberOfSubmissions']]['sum'] ?? 0) + ($index + 1);
        }
        $result = [];
        foreach ($frequency as $count => $data) {
            $mean = $data['sum'] / $data['count'];
            $result[$count] = $mean / $numberOfUsers * 100;
        }
        return $result;
    }

    private function rankMedalCount(array &$medalCount): void
    {
        $rank = 0;
        $rankSave = 0;
        $previous = null;
        $keys = array_keys($medalCount);
        foreach ($keys as $index => $userId) {
            $current = [
                $medalCount[$userId]['numberOfgold'],
                $medalCount[$userId]['numberOfsilver'],
                $medalCount[$userId]['numberOfbronze'],
                $medalCount[$userId]['numberOfseries'],
                $medalCount[$userId]['numberOfrecent'],
            ];
            $better = $index === 0;
            if ($previous !== null) {
                for ($i = 0; $i < count($previous); $i++) {
                    if ($previous[$i] > $current[$i]) {
                        $better = true;
                        $rank += $rankSave;
                        $rankSave = 0;
                        break;
                    }
                    if ($previous[$i] !== $current[$i]) {
                        break;
                    }
                }
            }
            if ($better) {
                $rank++;
            } else {
                $rankSave++;
            }
            $medalCount[$userId]['rank'] = $rank;
            $previous = $current;
        }
    }

    private function getBibliography(int $submissionId, int $contextId): string
    {
        $publicationId = DB::table('publications')
            ->where('submission_id', $submissionId)
            ->orderByDesc('version')
            ->value('publication_id');
        if (!$publicationId) {
            return 'error';
        }

        $submission = Repo::submission()->get($submissionId);
        if (!$submission) {
            return 'error';
        }
        $publication = Repo::publication()->get($publicationId);
        if (!$publication) {
            return 'error';
        }

        $publicationDate = DB::table('publications')
            ->where('submission_id', $submissionId)
            ->orderByDesc('version')
            ->value('date_published');
        $publicationDateString = $publicationDate ? substr((string) $publicationDate, 0, 4) : '????';

        $seriesTitle = 'Series unknown';
        $seriesPosition = 'tba';
        $seriesId = method_exists($submission, 'getSeriesId') ? $submission->getSeriesId() : $submission->getData('sectionId');
        if ($seriesId) {
            $series = Repo::section()->get($seriesId);
            if ($series) {
                $seriesTitle = method_exists($series, 'getLocalizedFullTitle') ? $series->getLocalizedFullTitle() : (string) $series->getLocalizedTitle();
            }
        }
        $position = $submission->getData('seriesPosition');
        if ($position) {
            $seriesPosition = $position;
        }

        $editedVolume = $submission->getData('workType') === Submission::WORK_TYPE_EDITED_VOLUME;
        $authors = Repo::author()->getCollector()->filterByPublicationIds([$publicationId])->getMany();
        $volumeEditorGroupId = $this->getUserGroupIdByName('Volume Editor', $contextId);
        $authorGroupId = $this->getUserGroupIdByName('Author', $contextId);
        $authorsInBiblio = [];
        foreach ($authors as $author) {
            $authorIsEditor = method_exists($author, 'getIsVolumeEditor') && $author->getIsVolumeEditor();
            $authorGroup = method_exists($author, 'getUserGroupId') ? $author->getUserGroupId() : null;
            if ($editedVolume && ($authorIsEditor || $authorGroup === $volumeEditorGroupId)) {
                $authorsInBiblio[] = $author;
            } elseif (!$editedVolume && $authorGroupId) {
                $authorsInBiblio[] = $author;
            }
        }

        $authorString = '';
        $count = count($authorsInBiblio);
        foreach ($authorsInBiblio as $index => $author) {
            $locale = $publication->getData('locale') ?: $submission->getData('locale');
            $family = $author->getFamilyName($locale) ?: $author->getFamilyName(null);
            $given = $author->getGivenName($locale) ?: $author->getGivenName(null);
            if (is_array($family)) {
                $family = $family[$locale] ?? reset($family);
            }
            if (is_array($given)) {
                $given = $given[$locale] ?? reset($given);
            }
            if ($index === 0) {
                $authorString .= $family . ', ' . $given;
            } else {
                $authorString .= ($index === $count - 1 ? ' & ' : ', ') . $given . ' ' . $family;
            }
        }
        if ($editedVolume && $count === 1) {
            $authorString .= ' (ed.)';
        } elseif ($editedVolume && $count > 1) {
            $authorString .= ' (eds.)';
        }
        $authorString .= '. ';
        if (trim($authorString) === '.') {
            $authorString = 'N.N. ';
        }

        $title = $publication->getLocalizedFullTitle();
        if (!$title) {
            $title = 'Title unknown';
        }

        return $authorString . $publicationDateString . '.<i> ' . $title . '</i> (' . $seriesTitle . ' ' . $seriesPosition . '). Berlin: Language Science Press.';
    }

    private function getUserGroupIdByName(string $name, int $contextId): ?int
    {
        $id = DB::table('user_groups as ug')
            ->join('user_group_settings as ugs', 'ugs.user_group_id', '=', 'ug.user_group_id')
            ->where('ug.context_id', $contextId)
            ->where('ugs.setting_name', 'name')
            ->where('ugs.setting_value', $name)
            ->value('ug.user_group_id');
        return $id ? (int) $id : null;
    }
}
