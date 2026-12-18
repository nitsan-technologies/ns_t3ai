<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Tool\News;

use Mcp\Capability\Attribute\McpTool;
use NITSAN\NsT3AF\Mcp\Attribute\McpToolIntent;
use NITSAN\NsT3AF\Mcp\Attribute\McpToolSeverity;
use NITSAN\NsT3AF\Mcp\Contract\McpToolHandlerInterface;
use NITSAN\NsT3AF\Mcp\Enum\ToolSeverity;
use NITSAN\NsT3Ai\Mcp\Support\FreePremiumUpgrade;

#[McpToolIntent(
    verbs: ['use'],
    nouns: ['premium'],
    modules: ['web_layout'],
    summary: 'Translate news (Premium).',
    examples: [],
    category: 'translation',
)]
#[McpToolSeverity(ToolSeverity::Read)]
final readonly class TranslateNewsTool implements McpToolHandlerInterface
{
    #[McpTool(
        name: 't3ai_translate_news',
        description: 'Translate news (Premium). Requires T3AI Premium on Free installs.',
    )]
    public function execute(): string
    {
        return FreePremiumUpgrade::toolResponse();
    }
}