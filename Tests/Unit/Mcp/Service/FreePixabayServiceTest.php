<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Unit\Mcp\Service;

use NITSAN\NsT3Ai\Mcp\Service\FreePixabayService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FreePixabayServiceTest extends TestCase
{
    private FreePixabayService $subject;

    protected function setUp(): void
    {
        $this->subject = (new \ReflectionClass(FreePixabayService::class))->newInstanceWithoutConstructor();
    }

    #[DataProvider('allowedHostProvider')]
    public function testPixabayHostsAreAllowed(string $host): void
    {
        self::assertTrue($this->invokeIsAllowedPixabayHost($host));
    }

    #[DataProvider('blockedHostProvider')]
    public function testNonPixabayHostsAreBlocked(string $host): void
    {
        self::assertFalse($this->invokeIsAllowedPixabayHost($host));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function allowedHostProvider(): iterable
    {
        yield 'apex' => ['pixabay.com'];
        yield 'cdn subdomain' => ['cdn.pixabay.com'];
        yield 'uppercase apex' => ['PIXABAY.COM'];
        yield 'trailing dot' => ['pixabay.com.'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function blockedHostProvider(): iterable
    {
        yield 'lookalike suffix' => ['notpixabay.com'];
        yield 'embedded host' => ['pixabay.com.evil.example'];
        yield 'other cdn' => ['images.example.com'];
        yield 'empty' => [''];
    }

    private function invokeIsAllowedPixabayHost(string $host): bool
    {
        $method = new \ReflectionMethod(FreePixabayService::class, 'isAllowedPixabayHost');

        return (bool)$method->invoke($this->subject, $host);
    }
}
