<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Unit\Mcp\Support;

use NITSAN\NsT3Ai\Mcp\Support\McpToolResponse;
use PHPUnit\Framework\TestCase;

final class McpToolResponseTest extends TestCase
{
    public function testKnownEditorMessagesStayVisible(): void
    {
        $payload = json_decode(
            McpToolResponse::fromThrowable(new \RuntimeException('Missing page edit permission for Free SEO.')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertSame('Missing page edit permission for Free SEO.', $payload['error'] ?? null);
    }

    public function testPixabayRequestUriWithApiKeyIsNotReturned(): void
    {
        $payload = json_decode(
            McpToolResponse::fromThrowable(new \RuntimeException(
                'Client error: `GET https://pixabay.com/api/?key=SUPER-SECRET-KEY&q=office` resulted in a `400 Bad Request` response'
            )),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertSame('Unexpected error while executing T3AI MCP tool.', $payload['error'] ?? null);
        self::assertStringNotContainsString('SUPER-SECRET-KEY', (string)($payload['error'] ?? ''));
    }
}
