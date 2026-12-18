<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Tool\Scan;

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
    summary: 'Scan scores (Premium).',
    examples: [],
    category: 'seo',
)]
#[McpToolSeverity(ToolSeverity::Read)]
final readonly class ListScanScoresTool implements McpToolHandlerInterface
{
    #[McpTool(
        name: 't3ai_list_scan_scores',
        description: 'Scan scores (Premium). Requires T3AI Premium on Free installs.',
    )]
    public function execute(): string
    {
        return FreePremiumUpgrade::toolResponse();
    }
}