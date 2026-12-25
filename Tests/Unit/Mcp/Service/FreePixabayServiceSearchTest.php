<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Tests\Unit\Mcp\Service;

use NITSAN\NsT3AF\Settings\ExtensionSettingsService;
use NITSAN\NsT3Ai\Configuration\FreeExtensionSettings;
use NITSAN\NsT3Ai\Mcp\Service\FreePixabayService;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Resource\StorageRepository;

final class FreePixabayServiceSearchTest extends TestCase
{
    protected function setUp(): void
    {
        $backendUser = new BackendUserAuthentication();
        $backendUser->user = ['uid' => 1, 'admin' => 1];
        $GLOBALS['BE_USER'] = $backendUser;
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['BE_USER']);
    }

    public function testSearchTransportErrorDoesNotLeakApiKey(): void
    {
        // PHPUnit stubs RequestFactory without subclassing it: an anonymous `readonly` subclass
        // needs PHP 8.3+ and cannot extend the non-readonly RequestFactory of TYPO3 13.4.
        $requestFactory = $this->createStub(RequestFactory::class);
        $requestFactory->method('request')->willReturnCallback(
            static function (string $uri, string $method = 'GET', array $options = [], ?string $context = null): ResponseInterface {
                throw new \RuntimeException(
                    'Client error: `GET ' . $uri . '` resulted in a `400 Bad Request` response'
                );
            }
        );
        $subject = $this->createSubject($requestFactory);

        try {
            $subject->search('office');
            self::fail('Search must fail when Pixabay rejects the request.');
        } catch (\RuntimeException $exception) {
            self::assertSame(
                'Pixabay search failed. Check the API key under AI Universe → AI Features → Media (images) → Pixabay.',
                $exception->getMessage()
            );
            self::assertStringNotContainsString('SUPER-SECRET-KEY', $exception->getMessage());
            self::assertStringNotContainsString('pixabay.com/api', $exception->getMessage());
        }
    }

    public function testSearchStillReturnsPixabayHits(): void
    {
        $requestFactory = $this->createStub(RequestFactory::class);
        $requestFactory->method('request')->willReturnCallback(
            static function (): ResponseInterface {
                $response = new Response();
                $response->getBody()->write(json_encode([
                    'totalHits' => 1,
                    'hits' => [[
                        'previewURL' => 'https://cdn.pixabay.com/preview.jpg',
                        'webformatURL' => 'https://cdn.pixabay.com/web.jpg',
                        'largeImageURL' => 'https://cdn.pixabay.com/large.jpg',
                        'pageURL' => 'https://pixabay.com/photos/office-1/',
                        'tags' => 'office, desk',
                        'user' => 'photographer',
                    ]],
                ], JSON_THROW_ON_ERROR));
                $response->getBody()->rewind();

                return $response;
            }
        );
        $subject = $this->createSubject($requestFactory);

        $result = $subject->search('office');

        self::assertSame('office', $result['query']);
        self::assertSame('https://cdn.pixabay.com/large.jpg', $result['images'][0]['url'] ?? null);
        self::assertSame('free', $result['edition'] ?? null);
    }

    private function createSubject(RequestFactory $requestFactory): FreePixabayService
    {
        $extensionConfiguration = $this->createStub(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturn(['pixabayAccessKey' => 'SUPER-SECRET-KEY']);
        $settingsService = $this->createStub(ExtensionSettingsService::class);
        $settingsService->method('getAllIgnorePid')->willReturn([]);

        return new FreePixabayService(
            new FreeExtensionSettings($extensionConfiguration, $settingsService),
            $requestFactory,
            $this->createStub(StorageRepository::class),
        );
    }
}
