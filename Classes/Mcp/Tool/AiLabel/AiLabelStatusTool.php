<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Tool\AiLabel;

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
    summary: 'AI Label status (Premium).',
    examples: [],
    category: 'content',
)]
#[McpToolSeverity(ToolSeverity::Read)]
final readonly class AiLabelStatusTool implements McpToolHandlerInterface
{
    #[McpTool(
        name: 't3ai_ailabel_status',
        description: 'AI Label status (Premium). Requires T3AI Premium on Free installs.',
    )]
    public function execute(): string
    {
        return FreePremiumUpgrade::toolResponse();
    }
}