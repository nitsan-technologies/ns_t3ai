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
        } catch (\InvalidArgumentException|\RuntimeException $throwable) {
            return new JsonResponse(['error' => $throwable->getMessage()], 400);
        } catch (\Throwable $throwable) {
            $this->logger->error('Pixabay save failed', ['exception' => $throwable]);

            return new JsonResponse(['error' => 'The Pixabay photo could not be saved. Try again in a moment.'], 400);
        }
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