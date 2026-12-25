<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Controller;

use NITSAN\NsT3Ai\Mcp\Service\FreePixabayService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\JsonResponse;

/**
 * Backend AJAX for Free Pixabay (Ask AI Agent + optional UI).
 * Module ACL is also enforced via inheritAccessFromModule on the Ajax routes.
 */
final class FreeFeatureAjaxController
{
    private const MODULE_ID = 'nitsan_nst3ai';

    /**
     * Fixed FreePixabayService::save() messages about missing access or file permissions.
     *
     * @var list<string>
     */
    private const PUBLIC_SAVE_FORBIDDEN_MESSAGES = [
        'A backend user is required for Pixabay.',
        'Missing access to the T3AI Free module for Pixabay.',
        'Missing permission to create fileadmin/nst3ai.',
        'Missing permission to add files in fileadmin/nst3ai.',
    ];

    /**
     * Fixed FreePixabayService::save() messages about the selected photo or Pixabay itself.
     *
     * @var list<string>
     */
    private const PUBLIC_SAVE_ERROR_MESSAGES = [
        'Pixabay rate limit reached while downloading. Wait a moment and try Save again, or search again and pick another photo.',
        'The Pixabay photo could not be downloaded. Try another photo or wait and retry.',
        'No file storage is available.',
    ];

    public function __construct(
        private readonly FreePixabayService $pixabayService,
        private readonly LoggerInterface $logger,
    ) {}

    public function searchPixabayAction(ServerRequestInterface $request): ResponseInterface
    {
        if ($denied = $this->denyUnlessFreeModule()) {
            return $denied;
        }
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            $body = [];
        }
        try {
            return new JsonResponse($this->pixabayService->search(
                (string) ($body['query'] ?? ''),
                (int) ($body['page'] ?? 1),
                (int) ($body['perPage'] ?? 3),
            ));
        } catch (\InvalidArgumentException $throwable) {
            return new JsonResponse(['error' => $throwable->getMessage()], 400);
        } catch (\Throwable $throwable) {
            $this->logger->error('Pixabay search failed', ['exception' => $throwable]);

            return new JsonResponse(['error' => 'Pixabay search failed. Check the API key under AI Universe → AI Features → Media (images) → Pixabay.'], 400);
        }
    }

    public function savePixabayAction(ServerRequestInterface $request): ResponseInterface
    {
        if ($denied = $this->denyUnlessFreeModule()) {
            return $denied;
        }
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            $body = [];
        }
        try {
            return new JsonResponse($this->pixabayService->save(
                (string) ($body['imageUrl'] ?? ''),
                (string) ($body['query'] ?? ''),
                (string) ($body['tags'] ?? ''),
                (string) ($body['fallbackUrl'] ?? ''),
            ));
        } catch (\Throwable $throwable) {
            $this->logger->error('Pixabay save failed', ['exception' => $throwable]);
            [$message, $status] = $this->publicSaveError($throwable);

            return new JsonResponse(['error' => $message], $status);
        }
    }

    /**
     * Maps failures of FreePixabayService::save() to messages editors may see.
     * Only the service's own fixed messages are returned; any other exception text
     * (FAL paths, HTTP client details, ...) stays in the log.
     *
     * @return array{string, int}
     */
    private function publicSaveError(\Throwable $throwable): array
    {
        $message = $throwable->getMessage();
        if ($throwable instanceof \InvalidArgumentException && $message === 'Choose a Pixabay photo to save.') {
            return [$message, 400];
        }
        if (get_class($throwable) === \RuntimeException::class) {
            if (in_array($message, self::PUBLIC_SAVE_FORBIDDEN_MESSAGES, true)) {
                return [$message, 403];
            }
            if (in_array($message, self::PUBLIC_SAVE_ERROR_MESSAGES, true)) {
                return [$message, 400];
            }
        }

        return ['The Pixabay photo could not be saved. Try again in a moment.', 500];
    }

    private function denyUnlessFreeModule(): ?JsonResponse
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }
        if ($backendUser->isAdmin()) {
            return null;
        }
        if (!$backendUser->check('modules', self::MODULE_ID)) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        return null;
    }
}