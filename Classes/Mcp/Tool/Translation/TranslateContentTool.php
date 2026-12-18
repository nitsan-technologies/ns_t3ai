<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Tool\Translation;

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
    summary: 'Translate content elements (Premium).',
    examples: [],
    category: 'translation',
)]
#[McpToolSeverity(ToolSeverity::Read)]
final readonly class TranslateContentTool implements McpToolHandlerInterface
{
    #[McpTool(
        name: 't3ai_translate_content',
        description: 'Translate content elements (Premium). Requires T3AI Premium on Free installs.',
    )]
    public function execute(): string
    {
        return FreePremiumUpgrade::toolResponse();
    }
}