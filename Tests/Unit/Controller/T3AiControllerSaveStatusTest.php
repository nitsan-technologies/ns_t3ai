<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Unit\Controller;

use NITSAN\NsT3Ai\Controller\T3AiController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Exception;

/**
 * saveAction() maps failures to HTTP status codes via saveErrorStatus().
 * The permission check itself reads pages through BackendUtility, which needs a booted
 * TYPO3 container, so the mapping is tested directly.
 */
final class T3AiControllerSaveStatusTest extends TestCase
{
    #[DataProvider('statusProvider')]
    public function testSaveErrorStatus(\Throwable $exception, int $status): void
    {
        $controller = (new \ReflectionClass(T3AiController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(T3AiController::class, 'saveErrorStatus');

        self::assertSame($status, $method->invoke($controller, $exception));
    }

    /**
     * @return iterable<string, array{\Throwable, int}>
     */
    public static function statusProvider(): iterable
    {
        yield 'backend user required' => [new Exception('A backend user is required to edit this page.', 1737050006), 403];
        yield 'page edit denied' => [new Exception('You are not allowed to edit this page.', 1737050007), 403];
        yield 'module denied' => [new Exception('You are not allowed to use T3AI Free.', 1737050008), 403];
        yield 'empty prompt' => [new Exception('Empty prompt', 1737050002), 400];
        yield 'invalid field' => [new Exception('Invalid field name', 1737050003), 400];
        yield 'unknown typo3 exception' => [new Exception('Database unavailable', 1294585865), 500];
        yield 'runtime exception' => [new \RuntimeException('SQLSTATE failure at /var/www/html'), 500];
        yield 'error' => [new \Error('Unexpected error'), 500];
    }
}
