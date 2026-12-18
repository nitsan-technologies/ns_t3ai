<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Service\Free;

use NITSAN\NsT3Ai\Service\Ai\T3AiCompletionGateway;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

/**
 * Pro Scan Report–style assigns for Free: live metadata checks + locked Pro panels.
 */
final class FreeSeoReportBuilder
{
    public function __construct(
        private readonly T3AiCompletionGateway $completionGateway,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(int $pageId, string $upgradeUrl): array
    {
        $providerOk = $this->completionGateway->isReadyForSeo();
        $base = [
            'platformState' => 'no_page',
            'scorePanels' => [],
            'totalFixableCount' => 0,
            'allFixableJson' => '[]',
            'allFixableFieldKeys' => '',
            'pageTitle' => '',
            'pagePathLabel' => '',
            'providerOk' => $providerOk,
            'scannedAtLabel' => 'Live Free checks',
            'nextScanLabel' => 'on refresh',
            'askPrompt' => $pageId > 0
                ? 'Write the SEO title, meta description and focus keyphrase for this page.'
                : '',
        ];

        if ($pageId <= 0) {
            return $base;
        }

        $page = BackendUtility::getRecord('pages', $pageId, 'uid,title,seo_title,description,keywords');
        if (!is_array($page) || !$this->canShowPage($pageId, $page)) {
            $base['platformState'] = 'forbidden';

            return $base;
        }

        $title = trim((string)($page['title'] ?? ''));
        $seoTitle = trim((string)($page['seo_title'] ?? ''));
        $description = trim((string)($page['description'] ?? ''));
        $keywords = trim((string)($page['keywords'] ?? ''));
        $effectiveTitle = $seoTitle !== '' ? $seoTitle : $title;

        $seoItems = [
            $this->seoTitleItem($effectiveTitle, $seoTitle, $keywords),
            $this->metaDescriptionItem($description, $keywords),
            $this->focusKeyphraseItem($keywords),
        ];

        $passCount = 0;
        $fixableItems = [];
        foreach ($seoItems as $item) {
            if (($item['state'] ?? '') === 'pass') {
                ++$passCount;
            }
            if (!empty($item['fixable'])) {
                $fixableItems[] = [
                    'label' => (string)($item['label'] ?? ''),
                    'note' => (string)($item['note'] ?? ''),
                    'fieldKey' => (string)($item['fieldKey'] ?? ''),
                ];
            }
        }
        $fixableCount = count($fixableItems);
        $fixableJson = json_encode($fixableItems, JSON_THROW_ON_ERROR);
        $fixableFieldKeys = implode(',', array_values(array_filter(array_map(
            static fn(array $item): string => (string)($item['fieldKey'] ?? ''),
            $fixableItems,
        ), static fn(string $key): bool => $key !== '')));
        $total = count($seoItems);
        $score = $total > 0 ? (int)round(100 * $passCount / $total) : 0;
        $variant = $this->scoreVariant($score);

        $seoPanel = [
            'groupKey' => 'seo',
            'label' => 'SEO',
            'sectionSubtitle' => 'Metadata and on-page',
            'locked' => false,
            'scoreLabel' => $score . '/100',
            'barWidth' => $score,
            'colorClass' => 'text-' . $variant,
            'barClass' => 'bg-' . $variant,
            'passCount' => $passCount,
            'totalCount' => $total,
            'needsAttentionCount' => $fixableCount,
            'checklistItems' => $seoItems,
            'fixableCount' => $fixableCount,
            'fixableJson' => $fixableJson,
            'fixableFieldKeys' => $fixableFieldKeys,
            'footerHref' => '',
            'footerLabel' => '',
        ];

        $lockedReadability = $this->lockedPanel(
            'readability',
            'Readability',
            'Content quality',
            'Upgrade to Premium to use this feature.',
            [
                ['label' => 'Reading ease', 'note' => 'Premium scores how easy this page is to read.'],
                ['label' => 'Sentence length', 'note' => 'Premium flags sentences that are hard to follow.'],
                ['label' => 'H1 heading', 'note' => 'Premium checks the page heading.'],
            ],
            $upgradeUrl,
        );
        $lockedAiAnswer = $this->lockedPanel(
            'ai_answer',
            'AI answer',
            'AEO / GEO',
            'Upgrade to Premium to use this feature.',
            [
                ['label' => 'Schema + author', 'note' => 'Premium checks structured data for AI answers.'],
                ['label' => 'Question-style headings', 'note' => 'Premium checks answer-engine readiness.'],
                ['label' => 'FAQ section', 'note' => 'Premium checks for an FAQ section.'],
            ],
            $upgradeUrl,
        );

        return [
            'platformState' => 'ready',
            'scorePanels' => [$seoPanel, $lockedReadability, $lockedAiAnswer],
            'totalFixableCount' => $fixableCount,
            'allFixableJson' => $fixableJson,
            'allFixableFieldKeys' => $fixableFieldKeys,
            'pageTitle' => $title !== '' ? $title : ('Page ' . $pageId),
            'pagePathLabel' => '/ ' . ($title !== '' ? $title : 'Page') . ' [' . $pageId . ']',
            'providerOk' => $providerOk,
            'scannedAtLabel' => 'Live Free checks',
            'nextScanLabel' => 'on refresh',
            'askPrompt' => 'Write the SEO title, meta description and focus keyphrase for this page.',
        ];
    }

    /**
     * @param array<string, mixed> $page
     */
    private function canShowPage(int $pageId, array $page): bool
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            return false;
        }
        if ($backendUser->isAdmin()) {
            return true;
        }

        return $backendUser->isInWebMount($pageId)
            && $backendUser->doesUserHaveAccess($page, Permission::PAGE_SHOW);
    }

    /**
     * @return array<string, mixed>
     */
    private function seoTitleItem(string $effectiveTitle, string $seoTitle, string $keywords): array
    {
        $length = mb_strlen($effectiveTitle);
        if ($seoTitle === '' && $effectiveTitle === '') {
            return $this->item('SEO title', 'fail', 'No SEO title set.', true, 'metaTitle');
        }
        if ($length > 70) {
            return $this->item('SEO title', 'fail', sprintf('%d characters, over the 70-character limit.', $length), true, 'metaTitle');
        }
        $keyphrase = $this->primaryKeyphrase($keywords);
        $hasKeyphrase = $keyphrase !== '' && str_contains(mb_strtolower($effectiveTitle), mb_strtolower($keyphrase));
        if ($length < 30 || $length > 60 || ($keyphrase !== '' && !$hasKeyphrase)) {
            $reason = match (true) {
                $length < 30 => sprintf('%d characters, under the 30-character minimum.', $length),
                $length > 60 => sprintf('%d characters, over the 60-character target (up to 70 is tolerated).', $length),
                default => 'Focus keyphrase is missing from the title.',
            };

            return $this->item('SEO title', 'warning', $reason, true, 'metaTitle');
        }

        return $this->item('SEO title', 'pass', sprintf('%d characters.', $length), false, 'metaTitle');
    }

    /**
     * @return array<string, mixed>
     */
    private function metaDescriptionItem(string $description, string $keywords): array
    {
        $length = mb_strlen($description);
        if ($description === '') {
            return $this->item('Meta description', 'fail', 'No meta description set.', true, 'metaDescription');
        }
        $keyphrase = $this->primaryKeyphrase($keywords);
        $hasKeyphrase = $keyphrase !== '' && str_contains(mb_strtolower($description), mb_strtolower($keyphrase));
        if ($length < 120 || $length > 160 || ($keyphrase !== '' && !$hasKeyphrase)) {
            $reason = match (true) {
                $length < 120 => sprintf('%d characters, under the 120-character minimum.', $length),
                $length > 160 => sprintf('%d characters, over the 160-character maximum.', $length),
                default => 'Focus keyphrase is missing from the description.',
            };

            return $this->item('Meta description', 'warning', $reason, true, 'metaDescription');
        }

        return $this->item('Meta description', 'pass', sprintf('%d characters.', $length), false, 'metaDescription');
    }

    /**
     * @return array<string, mixed>
     */
    private function focusKeyphraseItem(string $keywords): array
    {
        if ($keywords === '') {
            return $this->item('Focus keyphrase', 'fail', 'No focus keyphrase set.', true, 'keywords');
        }

        return $this->item('Focus keyphrase', 'pass', 'Focus keyphrase set.', false, 'keywords');
    }

    /**
     * @param list<array{label: string, note: string}> $rows
     * @return array<string, mixed>
     */
    private function lockedPanel(string $groupKey, string $label, string $subtitle, string $lead, array $rows, string $upgradeUrl): array
    {
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'label' => $row['label'],
                'note' => $row['note'],
                'state' => 'locked',
                'badgeClass' => 'badge-default',
                'iconIdentifier' => 'actions-lock',
                'fixable' => false,
                'locked' => false,
            ];
        }

        return [
            'groupKey' => $groupKey,
            'label' => $label,
            'sectionSubtitle' => $subtitle,
            'locked' => true,
            'lockedLead' => $lead,
            'scoreLabel' => '',
            'barWidth' => 0,
            'colorClass' => 'text-secondary',
            'barClass' => 'bg-secondary',
            'passCount' => 0,
            'totalCount' => count($items),
            'needsAttentionCount' => count($items),
            'checklistItems' => $items,
            'fixableCount' => 0,
            'footerHref' => $upgradeUrl,
            'footerLabel' => 'Upgrade to Premium',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(string $label, string $state, string $note, bool $fixable, string $fieldKey = ''): array
    {
        return [
            'label' => $label,
            'state' => $state,
            'note' => $note,
            'fixable' => $fixable,
            'fieldKey' => $fieldKey,
            'locked' => false,
            'badgeClass' => match ($state) {
                'pass' => 'badge-success',
                'fail' => 'badge-danger',
                'warning' => 'badge-warning',
                default => 'badge-default',
            },
            'iconIdentifier' => match ($state) {
                'pass' => 'actions-check',
                'fail' => 'actions-close',
                'warning' => 'actions-exclamation-triangle',
                default => 'actions-question',
            },
        ];
    }

    private function primaryKeyphrase(string $keywords): string
    {
        $parts = preg_split('/\s*,\s*/u', trim($keywords)) ?: [];
        $first = trim((string)($parts[0] ?? ''));
        if ($first === '') {
            return '';
        }

        return mb_substr($first, 0, 45);
    }

    private function scoreVariant(int $score): string
    {
        if ($score >= 80) {
            return 'success';
        }
        if ($score >= 50) {
            return 'warning';
        }

        return 'danger';
    }
}