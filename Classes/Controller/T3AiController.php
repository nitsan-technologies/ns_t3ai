<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Controller;

use NITSAN\NsT3Ai\Domain\Repository\PageRepository;
use NITSAN\NsT3Ai\Service\Ai\FreeRtePromptRegistry;
use NITSAN\NsT3Ai\Service\NsT3AiContentService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Exception;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

/**
 * FREE_SLIM_T3AI — Free Ajax controller (SEO trio, RTE suite, TCA suggestions).
 * Does not extend Pro AbstractAIController.
 */
final class T3AiController
{
    private const MODULE_ID = 'nitsan_nst3ai';

    /**
     * Known Free AJAX errors that editors may see. Other TYPO3 Exception text stays internal.
     *
     * @var array<int, string>
     */
    private const PUBLIC_EXCEPTION_MESSAGES = [
        1737050002 => 'Empty prompt',
        1737050003 => 'Invalid field name',
        1737050006 => 'A backend user is required to edit this page.',
        1737050007 => 'You are not allowed to edit this page.',
        1737050008 => 'You are not allowed to use T3AI Free.',
    ];

    public function __construct(
        private readonly NsT3AiContentService $contentService,
        private readonly LoggerInterface $logger,
        private readonly PageRepository $pageRepository,
        private readonly PageRenderer $pageRenderer,
        private readonly FreeRtePromptRegistry $rtePromptRegistry,
    ) {}

    public function generatePageTitleAction(ServerRequestInterface $request): ResponseInterface
    {
        return $this->generateSuggestions($request, 'PageTitle');
    }

    public function generateDescriptionAction(ServerRequestInterface $request): ResponseInterface
    {
        return $this->generateSuggestions($request, 'Description');
    }

    public function generateKeywordsAction(ServerRequestInterface $request): ResponseInterface
    {
        return $this->generateSuggestions($request, 'Keywords');
    }

    public function saveAction(ServerRequestInterface $request): ResponseInterface
    {
        $data = $request->getParsedBody();
        if (!is_array($data)) {
            $data = [];
        }
        $pageId = (int) ($data['pageId'] ?? 0);
        $fieldName = (string) ($data['fieldName'] ?? '');
        $suggestion = (string) ($data['suggestion'] ?? '');
        try {
            $this->assertBackendUserCanEditPage($pageId);
            $ok = $this->pageRepository->saveField($pageId, $fieldName, $suggestion);

            return new JsonResponse([
                'success' => $ok,
                'message' => $ok ? '' : 'The field could not be saved.',
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Free SEO save failed', ['exception' => $e]);

            return new JsonResponse([
                'success' => false,
                'message' => $this->publicErrorMessage($e, 'The field could not be saved.'),
            ], $this->saveErrorStatus($e));
        }
    }

    public function generateRteContentAction(ServerRequestInterface $request): ResponseInterface
    {
        $parsedBody = $request->getParsedBody();
        if (!is_array($parsedBody)) {
            $parsedBody = [];
        }
        $prompt = trim((string) ($parsedBody['prompt'] ?? ''));
        if ($prompt === '') {
            return new JsonResponse(['success' => false, 'error' => 'Missing prompt.'], 400);
        }
        try {
            $result = $this->contentService->requestAiForRteContent([
                'prompt' => $prompt,
                'featureKey' => (string) ($parsedBody['featureKey'] ?? 'rte.generate'),
                'max_tokens' => min(max((int) ($parsedBody['max_tokens'] ?? 256), 1), 4000),
            ]);
            $content = (string) ($result['choices'][0]['message']['content'] ?? '');

            return new JsonResponse([
                'success' => $content !== '',
                'generatedContent' => $content,
                'output' => $content,
                'error' => $content === '' ? 'Empty AI response.' : '',
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Free RTE generation failed', ['exception' => $e]);

            return new JsonResponse([
                'success' => false,
                'error' => $this->publicErrorMessage($e, 'RTE generation failed.'),
            ], 400);
        }
    }

    public function renderRteTemplate(): ResponseInterface
    {
        $generatedContent = $this->contentService->getTemplateData('Rte', []);
        $this->pageRenderer->addCssFile('EXT:ns_t3ai/Resources/Public/Css/Rte.css');
        $this->pageRenderer->setBodyContent($generatedContent);

        return $this->pageRenderer->renderResponse();
    }

    public function renderRteCommandTemplate(): ResponseInterface
    {
        $generatedContent = $this->contentService->getTemplateData('RteCommand', [
            'rteGroup' => $this->rtePromptRegistry->getMainDropdownGroups(),
        ]);
        $this->pageRenderer->addCssFile('EXT:ns_t3ai/Resources/Public/Css/Rte.css');
        $this->pageRenderer->setBodyContent($generatedContent);

        return $this->pageRenderer->renderResponse();
    }

    public function renderRteAssistanceTemplate(): ResponseInterface
    {
        $generatedContent = $this->contentService->getTemplateData('RteAssistance', ['count' => 5]);
        $this->pageRenderer->addCssFile('EXT:ns_t3ai/Resources/Public/Css/Rte.css');
        $this->pageRenderer->setBodyContent($generatedContent);

        return $this->pageRenderer->renderResponse();
    }

    public function generateTcaFieldSuggestionAction(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $body = $request->getParsedBody();
            if (!is_array($body)) {
                $body = [];
            }
            $field = (string) ($body['fieldName'] ?? 'abstract');
            $allowedFields = ['seo_title', 'description', 'keywords', 'abstract', 'header', 'subheader', 'bodytext'];
            if (!in_array($field, $allowedFields, true)) {
                throw new Exception('Invalid field name', 1737050003);
            }
            $pageId = (int) ($body['pageId'] ?? 0);
            $this->assertBackendUserCanEditPage($pageId);
            $page = $this->pageRepository->getCurrentPageData($pageId, $this->getLanguageId()) ?: [];
            if ($page === []) {
                $record = BackendUtility::getRecord('pages', $pageId);
                $page = is_array($record) ? $record : [];
            }
            $source = trim(implode(' ', array_filter([
                (string) ($page['title'] ?? ''),
                (string) ($page['description'] ?? ''),
                trim(strip_tags((string) ($page['abstract'] ?? ''))),
            ], static fn(string $part): bool => $part !== '')));
            if ($source === '') {
                $source = 'this page';
            }
            [$featureKey, $instruction] = match ($field) {
                'seo_title' => ['seo.page_title', 'Write one search-engine title for the page below. 50 to 60 characters. Return only that title.'],
                'description' => ['seo.meta_description', 'Write one meta description for the page below. Under 160 characters. Return only that description.'],
                'keywords' => ['seo.keywords', 'Write one comma-separated keyword list for the page below. Return only the keywords.'],
                'abstract' => ['content.tca_field_suggestions', 'Write one short abstract for the page below. Return only the abstract.'],
                'header' => ['content.tca_field_suggestions', 'Write one content headline for the page below. Return only the headline.'],
                'subheader' => ['content.tca_field_suggestions', 'Write one short subheadline for the page below. Return only the subheadline.'],
                'bodytext' => ['content.tca_field_suggestions', 'Write one short paragraph for the page below. Return only the paragraph.'],
                default => ['content.tca_field_suggestions', 'Write one plain-text value for the field "' . $field . '" about the page below. Return only that value.'],
            };
            $extraPrompt = trim((string) ($body['prompt'] ?? ''));
            $prompt = $instruction . ' Do not explain how to write it.'
                . ($extraPrompt !== '' ? "\n\nEditor note: " . $extraPrompt : '')
                . "\n\nPage:\n" . $source;
            $text = $this->contentService->requestAiForRteContent([
                'prompt' => $prompt,
                'featureKey' => $featureKey,
            ]);
            $content = $this->firstFieldValue((string) ($text['choices'][0]['message']['content'] ?? ''));

            return new JsonResponse([
                'success' => $content !== '',
                'output' => $content,
                'error' => $content === '' ? 'The suggestion was not a field value. Try again.' : '',
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Free TCA suggestion failed', ['exception' => $e]);

            return new JsonResponse([
                'success' => false,
                'error' => $this->publicErrorMessage($e, 'The suggestion could not be generated.'),
            ], 400);
        }
    }

    private function generateSuggestions(ServerRequestInterface $request, string $type): ResponseInterface
    {
        try {
            $body = $request->getParsedBody();
            if (!is_array($body)) {
                $body = [];
            }
            $pageId = (int) ($body['pageId'] ?? 0);
            if ($pageId > 0) {
                $this->assertBackendUserCanEditPage($pageId);
            }
            $output = $this->contentService->getContentForSuggestions($request, $type);

            return new JsonResponse([
                'success' => true,
                'output' => $output,
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Free SEO generation failed', ['exception' => $e, 'type' => $type]);

            return new JsonResponse([
                'success' => false,
                'error' => $this->publicErrorMessage($e, 'SEO generation failed.'),
            ], 400);
        }
    }

    private function publicErrorMessage(\Throwable $exception, string $fallback): string
    {
        if ($exception instanceof Exception) {
            return self::PUBLIC_EXCEPTION_MESSAGES[$exception->getCode()] ?? $fallback;
        }

        return $fallback;
    }

    /**
     * 403 for missing backend user / page edit / module access, 400 for invalid input,
     * 500 for unexpected failures.
     */
    private function saveErrorStatus(\Throwable $exception): int
    {
        if (!$exception instanceof Exception) {
            return 500;
        }

        return match ($exception->getCode()) {
            1737050006, 1737050007, 1737050008 => 403,
            1737050002, 1737050003 => 400,
            default => 500,
        };
    }

    private function firstFieldValue(string $generated): string
    {
        $lines = preg_split('/\R/u', $generated) ?: [];
        foreach ($lines as $line) {
            $line = trim((string) preg_replace('/^\d+[\.\)]\s+/', '', trim((string) $line)));
            $line = trim((string) preg_replace('/\*\*([^*]+)\*\*/u', '$1', $line));
            $line = trim((string) preg_replace('/\*([^*]+)\*/u', '$1', $line));
            $line = trim($line, "\"' ");
            if ($line === '') {
                continue;
            }
            if (preg_match('/^(write |aim for |consider |note:|here (are|is) |suggestion)/i', $line) === 1) {
                continue;
            }

            return $line;
        }

        return '';
    }

    private function assertBackendUserCanEditPage(int $pageId): void
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            throw new Exception('A backend user is required to edit this page.', 1737050006);
        }
        if ($pageId <= 0 || !$backendUser->isInWebMount($pageId)) {
            throw new Exception('You are not allowed to edit this page.', 1737050007);
        }
        $page = BackendUtility::getRecord('pages', $pageId);
        if (!is_array($page)
            || !$backendUser->doesUserHaveAccess($page, Permission::PAGE_EDIT)
        ) {
            throw new Exception('You are not allowed to edit this page.', 1737050007);
        }
        if (!$backendUser->isAdmin() && !$backendUser->check('modules', self::MODULE_ID)) {
            throw new Exception('You are not allowed to use T3AI Free.', 1737050008);
        }
    }

    private function getLanguageId(): int
    {
        $moduleData = $GLOBALS['BE_USER']->uc['moduleData']['web_layout'] ?? null;
        if (is_array($moduleData) && isset($moduleData['language'])) {
            return (int) $moduleData['language'];
        }

        return 0;
    }
}
