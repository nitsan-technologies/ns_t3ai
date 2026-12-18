<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Tool\Queue;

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
    summary: 'Mass SEO queue list (Premium).',
    examples: [],
    category: 'seo',
)]
#[McpToolSeverity(ToolSeverity::Read)]
final readonly class MassSeoQueueListTool implements McpToolHandlerInterface
{
    #[McpTool(
        name: 't3ai_mass_seo_queue_list',
        description: 'Mass SEO queue list (Premium). Requires T3AI Premium on Free installs.',
    )]
    public function execute(): string
    {
        return FreePremiumUpgrade::toolResponse();
    }
}