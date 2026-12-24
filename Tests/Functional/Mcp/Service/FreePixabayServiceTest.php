<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Functional\Mcp\Service;

use NITSAN\NsT3Ai\Mcp\Service\FreePixabayService;
use PHPUnit\Framework\Attributes\DataProvider;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class FreePixabayServiceTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $backendUser = new BackendUserAuthentication();
        $backendUser->user = ['uid' => 1, 'admin' => 1];
        $GLOBALS['BE_USER'] = $backendUser;
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['BE_USER']);
        parent::tearDown();
    }

    #[DataProvider('rejectedSaveUrlProvider')]
    public function testSaveRejectsHttpAndNonPixabayHosts(string $imageUrl): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Choose a Pixabay photo to save.');
        $this->createSubject()->save($imageUrl, 'office');
    }

    #[DataProvider('acceptedSaveUrlProvider')]
    public function testSaveAcceptsHttpsPixabayHosts(string $imageUrl): void
    {
        try {
            $this->createSubject()->save($imageUrl, 'office');
            self::fail('Accepted Pixabay URLs must continue to the download step.');
        } catch (\InvalidArgumentException $exception) {
            self::fail('Pixabay host was rejected: ' . $exception->getMessage());
        } catch (\RuntimeException $exception) {
            self::assertSame(
                'The Pixabay photo could not be downloaded. Try another photo or wait and retry.',
                $exception->getMessage()
            );
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function rejectedSaveUrlProvider(): iterable
    {
        yield 'http pixabay' => ['http://cdn.pixabay.com/photo.jpg'];
        yield 'https other host' => ['https://evil.example/photo.jpg'];
        yield 'lookalike host' => ['https://notpixabay.com/photo.jpg'];
        yield 'embedded host' => ['https://pixabay.com.evil.example/photo.jpg'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function acceptedSaveUrlProvider(): iterable
    {
        yield 'apex' => ['https://pixabay.com/photo.jpg'];
        yield 'cdn subdomain' => ['https://cdn.pixabay.com/photo.jpg'];
    }

    private function createSubject(): FreePixabayService
    {
        $subject = (new \ReflectionClass(FreePixabayService::class))->newInstanceWithoutConstructor();
        $property = new \ReflectionProperty(FreePixabayService::class, 'requestFactory');
        $property->setValue(
            $subject,
            (new \ReflectionClass(RequestFactory::class))->newInstanceWithoutConstructor()
        );

        return $subject;
    }
}
