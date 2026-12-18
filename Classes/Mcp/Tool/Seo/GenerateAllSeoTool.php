<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Tool\Seo;

use Mcp\Capability\Attribute\McpTool;
use NITSAN\NsT3AF\Mcp\Attribute\McpContentParam;
use NITSAN\NsT3AF\Mcp\Attribute\McpDualModeTool;
use NITSAN\NsT3AF\Mcp\Attribute\McpToolIntent;
use NITSAN\NsT3AF\Mcp\Attribute\McpToolSeverity;
use NITSAN\NsT3AF\Mcp\Contract\McpPreviewableToolInterface;
use NITSAN\NsT3AF\Mcp\Dto\PreviewResult;
use NITSAN\NsT3AF\Mcp\Enum\ToolSeverity;
use NITSAN\NsT3Ai\Mcp\Service\FreeSeoAgentService;
use NITSAN\NsT3Ai\Mcp\Support\McpToolResponse;

#[McpDualModeTool(
    contextDescription: 'Apply Free SEO metadata (metaTitle, metaDescription, keywords) to a TYPO3 page. Pass fields from the preview card.',
    nativeDescription: 'Generate and apply Free SEO metadata fields (title, description, keywords) for a TYPO3 page.',
)]
#[McpToolIntent(
    verbs: ['generate', 'create', 'optimize', 'optimise', 'fix', 'write', 'set'],
    nouns: ['seo', 'metadata', 'meta title', 'meta description', 'keywords', 'focus keyphrase', 'finding'],
    modules: ['web_layout', 'records'],
    summary: 'Generate or apply Free SEO metadata (meta title, meta description, keywords).',
    examples: [
        'Optimize the SEO of this page',
        'Write a meta title and meta description for page 35',
        'Generate SEO keywords for the current page',
        'Please fix the Meta description finding on this page',
        'Fix the SEO title finding for page 8',
    ],
    category: 'seo',
)]
#[McpToolSeverity(ToolSeverity::Write)]
final readonly class GenerateAllSeoTool implements McpPreviewableToolInterface
{
    public function __construct(
        private FreeSeoAgentService $seoService,
    ) {}

    /**
     * @param list<string>|array<int, string>|string $fieldKeys
     */
    #[McpTool(
        name: 't3ai_generate_all_seo',
        description: 'Generate and apply Free SEO on pages using TYPO3 columns seo_title, description and keywords (fieldKeys: metaTitle, metaDescription, keywords). Do not use write_table and never invent tx_nst3ai_seo_* fields. OG/schema/batch need T3AI Premium.',
    )]
    public function execute(
        int $pageId,
        #[McpContentParam]
        mixed $fields = '',
        array|string $fieldKeys = [],
    ): string {
        try {
            $provided = $this->decodeFields($fields);
            if ($provided !== []) {
                return McpToolResponse::success($this->seoService->applyFields($pageId, $provided));
            }

            if (is_string($fieldKeys)) {
                $decoded = json_decode($fieldKeys, true);
                $fieldKeys = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $fieldKeys)));
            }

            return McpToolResponse::success($this->seoService->generateAndApply($pageId, $fieldKeys));
        } catch (\Throwable $throwable) {
            return McpToolResponse::fromThrowable($throwable);
        }
    }

    public function preview(array $arguments, int $variants = 1): PreviewResult
    {
        return $this->seoService->preview($arguments, $variants);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeFields(mixed $fields): array
    {
        if (is_array($fields)) {
            return $fields;
        }
        if (!is_string($fields)) {
            return [];
        }
        $trim = trim($fields);
        if ($trim === '' || $trim === '[]' || $trim === '{}') {
            return [];
        }
        $decoded = json_decode($trim, true);

        return is_array($decoded) ? $decoded : [];
    }
}