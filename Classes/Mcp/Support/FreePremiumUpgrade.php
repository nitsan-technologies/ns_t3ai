<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Support;

use NITSAN\NsT3Ai\Service\Upgrade\FreeProductUrl;

/**
 * Shared Free → Premium upgrade copy for Ask AI Agent / MCP stubs.
 */
final class FreePremiumUpgrade
{
    public static function message(): string
    {
        return 'You are using T3AI Free. T3AI Premium adds translation, page and article creation, image generation, mass SEO and schema. '
            . 'Learn more: ' . FreeProductUrl::URL;
    }

    public static function toolResponse(): string
    {
        return McpToolResponse::error(self::message());
    }
}