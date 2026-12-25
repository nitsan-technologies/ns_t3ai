<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Unit\Mcp\Support;

use NITSAN\NsT3Ai\Mcp\Support\McpToolResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class McpToolResponseTest extends TestCase
{
    private const GENERIC_ERROR = 'Unexpected error while executing T3AI MCP tool.';

    #[DataProvider('publicMessageProvider')]
    public function testAllowListedFreeMessagesStayVisible(string $message): void
    {
        self::assertSame($message, $this->errorOf(new \RuntimeException($message)));
    }

    public function testPixabayRequestUriWithApiKeyIsNotReturned(): void
    {
        $error = $this->errorOf(new \RuntimeException(
            'Client error: `GET https://pixabay.com/api/?key=SUPER-SECRET-KEY&q=office` resulted in a `400 Bad Request` response'
        ));

        self::assertSame(self::GENERIC_ERROR, $error);
        self::assertStringNotContainsString('SUPER-SECRET-KEY', $error);
    }

    #[DataProvider('internalMessageProvider')]
    public function testInternalExceptionMessagesAreNotReturned(\Throwable $throwable): void
    {
        self::assertSame(self::GENERIC_ERROR, $this->errorOf($throwable));
    }

    public function testEmptyMessageUsesGenericError(): void
    {
        self::assertSame(self::GENERIC_ERROR, $this->errorOf(new \RuntimeException('')));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function publicMessageProvider(): iterable
    {
        yield 'page edit denied' => ['Missing page edit permission for Free SEO.'];
        yield 'module denied' => ['Missing access to the T3AI Free module for SEO.'];
        yield 'invalid page id' => ['pageId must be a positive page uid.'];
        yield 'page not found' => ['Page 42 was not found.'];
        yield 'translation missing' => ['No pages translation for page 42 in language 1.'];
        yield 'pixabay input invalid' => ['Choose a Pixabay photo to save.'];
    }

    /**
     * @return iterable<string, array{\Throwable}>
     */
    public static function internalMessageProvider(): iterable
    {
        yield 'data handler error log' => [new \RuntimeException(
            'Free SEO save failed: Attempt to modify table "pages" without permission. Path /var/www/html/typo3conf',
        )];
        yield 'fal path' => [new \RuntimeException(
            'File /var/www/html/fileadmin/nst3ai/pixabay.jpg does not exist.',
        )];
        yield 'sql error' => [new \RuntimeException(
            "An exception occurred while executing a query: SQLSTATE[42S22]: Column not found",
        )];
        yield 'provider error' => [new \RuntimeException('OpenAI API error: invalid key sk-internal')];
        yield 'error' => [new \Error('Call to undefined method at /var/www/html/typo3conf/ext/ns_t3ai/Classes/X.php')];
        yield 'lookalike suffix' => [new \RuntimeException('Page 42 was not found. Stack trace: /var/www')];
    }

    private function errorOf(\Throwable $throwable): string
    {
        $payload = json_decode(McpToolResponse::fromThrowable($throwable), true, 512, JSON_THROW_ON_ERROR);

        return (string)($payload['error'] ?? '');
    }
}
