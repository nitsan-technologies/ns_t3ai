<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Unit\Controller;

use NITSAN\NsT3Ai\Controller\T3AiController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Exception;

final class T3AiControllerPublicErrorMessageTest extends TestCase
{
    private T3AiController $subject;

    protected function setUp(): void
    {
        $this->subject = (new \ReflectionClass(T3AiController::class))->newInstanceWithoutConstructor();
    }

    #[DataProvider('knownEditorMessageProvider')]
    public function testKnownFreeExceptionCodesKeepEditorMessages(int $code, string $message): void
    {
        $exception = new Exception('internal detail that must not leak', $code);

        self::assertSame($message, $this->invokePublicErrorMessage($exception, 'Fallback.'));
    }

    public function testUnknownTypo3ExceptionUsesFallback(): void
    {
        $exception = new Exception('SQLSTATE dump at /var/www/html/typo3conf', 1294585865);

        self::assertSame('SEO generation failed.', $this->invokePublicErrorMessage($exception, 'SEO generation failed.'));
    }

    public function testNonTypo3ExceptionUsesFallback(): void
    {
        $exception = new \RuntimeException('Provider key abc leaked');

        self::assertSame('RTE generation failed.', $this->invokePublicErrorMessage($exception, 'RTE generation failed.'));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function knownEditorMessageProvider(): iterable
    {
        yield 'empty prompt' => [1737050002, 'Empty prompt'];
        yield 'invalid field' => [1737050003, 'Invalid field name'];
        yield 'backend user required' => [1737050006, 'A backend user is required to edit this page.'];
        yield 'page edit denied' => [1737050007, 'You are not allowed to edit this page.'];
        yield 'module denied' => [1737050008, 'You are not allowed to use T3AI Free.'];
    }

    private function invokePublicErrorMessage(\Throwable $exception, string $fallback): string
    {
        $method = new \ReflectionMethod(T3AiController::class, 'publicErrorMessage');

        return (string) $method->invoke($this->subject, $exception, $fallback);
    }
}
