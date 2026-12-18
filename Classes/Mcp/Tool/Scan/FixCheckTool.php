<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Tool\Scan;

use Mcp\Capability\Attribute\McpTool;
use NITSAN\NsT3AF\Mcp\Attribute\McpToolIntent;
use NITSAN\NsT3AF\Mcp\Attribute\McpToolSeverity;
use NITSAN\NsT3AF\Mcp\Contract\McpPlannableToolInterface;
use NITSAN\NsT3AF\Mcp\Contract\McpToolHandlerInterface;
use NITSAN\NsT3AF\Mcp\Enum\ToolSeverity;
use NITSAN\NsT3AF\Mcp\Tool\Result\ToolPlan;
use NITSAN\NsT3AF\Mcp\Tool\Result\ToolPlanField;
use NITSAN\NsT3Ai\Mcp\Service\FreeSeoAgentService;
use NITSAN\NsT3Ai\Mcp\Support\FreePremiumUpgrade;
use NITSAN\NsT3Ai\Mcp\Support\McpToolResponse;

/**
 * Free: draft SEO title / meta description / keywords fixes.
 * Other scan findings stay Premium.
 */
#[McpToolIntent(
    verbs: ['fix', 'generate', 'improve'],
    nouns: ['seo', 'title', 'description', 'keyphrase', 'keywords', 'check', 'finding'],
    modules: ['web_layout', 'records'],
    summary: 'Fix Free SEO findings (title, description, keywords) on one page.',
    examples: [
        'Please fix the SEO title finding on this page.',
        'Please fix the Meta description finding on this page.',
        'Please fix the focus keyphrase finding on this page.',
    ],
    category: 'seo',
)]
#[McpToolSeverity(ToolSeverity::Write)]
final class FixCheckTool implements McpToolHandlerInterface, McpPlannableToolInterface
{
    /** @var array<string, string> */
    private const FREE_ALIASES = [
        'seo-01' => 'metaTitle',
        'seo_01' => 'metaTitle',
        'seo01' => 'metaTitle',
        'seo_title' => 'metaTitle',
        'seotitle' => 'metaTitle',
        'meta_title' => 'metaTitle',
        'metatitle' => 'metaTitle',
        'seo_title_finding' => 'metaTitle',
        'seo-02' => 'metaDescription',
        'seo_02' => 'metaDescription',
        'seo02' => 'metaDescription',
        'description' => 'metaDescription',
        'meta_description' => 'metaDescription',
        'metadescription' => 'metaDescription',
        'seo-03' => 'keywords',
        'seo_03' => 'keywords',
        'seo03' => 'keywords',
        'keywords' => 'keywords',
        'focus_keyphrase' => 'keywords',
        'focuskeyphrase' => 'keywords',
        'keyphrase' => 'keywords',
    ];

    public function __construct(
        private readonly FreeSeoAgentService $seoService,
    ) {}

    #[McpTool(
        name: 't3ai_fix_check',
        description: 'Draft a Free SEO fix for title (seo_title), meta description (description) or keywords on one page. '
            . 'Use checkId like SEO-01, SEO title, Meta description, Focus keyphrase, metaTitle, metaDescription or keywords. '
            . 'Writes TYPO3 pages columns only — never tx_nst3ai_seo_*. Other scan findings need T3AI Premium.',
    )]
    public function execute(int $pageId, string $checkId = '', ?int $sysLanguageUid = null): string
    {
        try {
            if ($this->resolveFreeFieldKey($checkId) === null) {
                return FreePremiumUpgrade::toolResponse();
            }
            $plan = $this->plan([
                'pageId' => $pageId,
                'checkId' => $checkId,
                'sysLanguageUid' => $sysLanguageUid,
            ]);

            return json_encode(['success' => true, 'plan' => $plan->toArray()], JSON_THROW_ON_ERROR);
        } catch (\Throwable $throwable) {
            return McpToolResponse::fromThrowable($throwable);
        }
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function plan(array $arguments): ToolPlan
    {
        $pageId = (int) ($arguments['pageId'] ?? 0);
        $checkId = trim((string) ($arguments['checkId'] ?? ''));
        $sysLanguageUid = array_key_exists('sysLanguageUid', $arguments) && $arguments['sysLanguageUid'] !== null
            ? (int) $arguments['sysLanguageUid']
            : null;
        $fieldKey = $this->resolveFreeFieldKey($checkId);
        if ($fieldKey === null) {
            throw new \RuntimeException(
                'This scan finding needs T3AI Premium. Free can fix SEO title, meta description and keywords only.'
            );
        }
        if ($pageId <= 0) {
            throw new \InvalidArgumentException('pageId must be a positive page uid.');
        }

        $draft = $this->seoService->draftFields($pageId, [$fieldKey], $sysLanguageUid);
        $pageId = (int) ($draft['pageId'] ?? $pageId);
        $columnInfo = $draft['columns'][$fieldKey] ?? null;
        if (!is_array($columnInfo)) {
            throw new \RuntimeException('Could not draft a Free SEO fix for this finding.');
        }
        $column = (string) $columnInfo['column'];
        $proposed = trim((string) $columnInfo['proposed']);
        if ($proposed === '') {
            throw new \RuntimeException('Could not generate a Free SEO value for this finding.');
        }

        $fields = [
            new ToolPlanField(
                ToolPlanField::buildKey('pages', $pageId, $column),
                'pages',
                $pageId,
                $column,
                (string) $columnInfo['current'],
                $proposed,
            ),
        ];

        return new ToolPlan('update', 't3ai_fix_check', $fields, [
            'edition' => 'free',
            'checkId' => $checkId !== '' ? $checkId : $fieldKey,
            'fieldKey' => $fieldKey,
            'sysLanguageUid' => $sysLanguageUid,
            'label' => match ($fieldKey) {
                'metaTitle' => 'SEO title',
                'metaDescription' => 'Meta description',
                default => 'Focus keyphrase',
            },
        ]);
    }

    private function resolveFreeFieldKey(string $checkId): ?string
    {
        $raw = trim($checkId);
        if ($raw === '') {
            return null;
        }
        if (in_array($raw, FreeSeoAgentService::FREE_FIELD_KEYS, true)) {
            return $raw;
        }
        $normalized = strtolower(str_replace([' ', '-'], '_', $raw));
        $normalized = preg_replace('/_+/', '_', $normalized) ?? $normalized;
        if (isset(self::FREE_ALIASES[$normalized])) {
            return self::FREE_ALIASES[$normalized];
        }
        // "SEO-01" style after lowercasing becomes "seo-01" then "seo_01"
        $compact = strtolower(str_replace([' ', '_', '-'], '', $raw));
        if (
            str_contains($compact, 'ogtitle')
            || str_contains($compact, 'ogdesc')
            || str_contains($compact, 'schema')
            || str_contains($compact, 'slug')
            || str_contains($compact, 'canonical')
            || str_contains($compact, 'readab')
            || preg_match('/(^|[^a-z])h1([^a-z]|$)/', $compact) === 1
        ) {
            return null;
        }
        if (str_contains($compact, 'title')) {
            return 'metaTitle';
        }
        if (str_contains($compact, 'desc')) {
            return 'metaDescription';
        }
        if (str_contains($compact, 'keyphrase') || str_contains($compact, 'keyword')) {
            return 'keywords';
        }

        return null;
    }
}