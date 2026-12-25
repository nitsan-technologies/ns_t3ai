<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Unit\Controller;

use NITSAN\NsT3Ai\Controller\FreeFeatureAjaxController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FreeFeatureAjaxControllerSaveErrorTest extends TestCase
{
    private const GENERIC_ERROR = 'The Pixabay photo could not be saved. Try again in a moment.';

    #[DataProvider('publicErrorProvider')]
    public function testKnownPixabaySaveMessagesStayVisible(\Throwable $exception, string $message, int $status): void
    {
        self::assertSame([$message, $status], $this->mapError($exception));
    }

    #[DataProvider('internalErrorProvider')]
    public function testInternalSaveErrorsReturnGenericMessage(\Throwable $exception): void
    {
        self::assertSame([self::GENERIC_ERROR, 500], $this->mapError($exception));
    }

    /**
     * @return iterable<string, array{\Throwable, string, int}>
     */
    public static function publicErrorProvider(): iterable
    {
        yield 'invalid photo' => [
            new \InvalidArgumentException('Choose a Pixabay photo to save.'),
            'Choose a Pixabay photo to save.',
            400,
        ];
        yield 'download failed' => [
            new \RuntimeException('The Pixabay photo could not be downloaded. Try another photo or wait and retry.'),
            'The Pixabay photo could not be downloaded. Try another photo or wait and retry.',
            400,
        ];
        yield 'rate limited' => [
            new \RuntimeException('Pixabay rate limit reached while downloading. Wait a moment and try Save again, or search again and pick another photo.'),
            'Pixabay rate limit reached while downloading. Wait a moment and try Save again, or search again and pick another photo.',
            400,
        ];
        yield 'folder permission' => [
            new \RuntimeException('Missing permission to add files in fileadmin/nst3ai.'),
            'Missing permission to add files in fileadmin/nst3ai.',
            403,
        ];
        yield 'module access' => [
            new \RuntimeException('Missing access to the T3AI Free module for Pixabay.'),
            'Missing access to the T3AI Free module for Pixabay.',
            403,
        ];
    }

    /**
     * @return iterable<string, array{\Throwable}>
     */
    public static function internalErrorProvider(): iterable
    {
        yield 'runtime exception with path' => [new \RuntimeException(
            'Unable to write file /var/www/html/fileadmin/nst3ai/pixabay.jpg',
        )];
        yield 'runtime subclass with known text' => [new class ('Missing permission to add files in fileadmin/nst3ai.') extends \RuntimeException {}];
        yield 'fal exception' => [new \TYPO3\CMS\Core\Resource\Exception\InsufficientFolderWritePermissionsException(
            'You are not allowed to write to the target folder "/nst3ai/"',
            1430443053,
        )];
        yield 'unknown invalid argument' => [new \InvalidArgumentException('Unexpected argument /tmp/secret')];
        yield 'error' => [new \Error('Typed property must not be accessed before initialization')];
    }

    /**
     * @return array{string, int}
     */
    private function mapError(\Throwable $exception): array
    {
        $controller = (new \ReflectionClass(FreeFeatureAjaxController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(FreeFeatureAjaxController::class, 'publicSaveError');

        /** @var array{string, int} $result */
        $result = $method->invoke($controller, $exception);

        return $result;
    }
}
