<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Tool\Seo;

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
    summary: 'Single-field meta description stub (Premium); Free uses t3ai_generate_all_seo.',
    examples: [],
    category: 'seo',
)]
#[McpToolSeverity(ToolSeverity::Read)]
final readonly class GenerateMetaDescriptionTool implements McpToolHandlerInterface
{
    #[McpTool(
        name: 't3ai_generate_meta_description',
        description: 'Single-field meta description stub (Premium); Free uses t3ai_generate_all_seo. Requires T3AI Premium on Free installs.',
    )]
    public function execute(): string
    {
        return FreePremiumUpgrade::toolResponse();
    }
}