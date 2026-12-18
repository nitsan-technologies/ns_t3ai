<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Service;

use NITSAN\NsT3Ai\Service\Ai\T3AiCompletionGateway;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Exception;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Web\Routing\UriBuilder;

/**
 * FREE_SLIM_T3AI — Free SEO / RTE / TCA content service (no Pro prompt DB / OpenAI client).
 */
final class NsT3AiContentService
{
    private const MAX_TOKENS = 4000;

    private int $languageId = 0;

    /**
     * @param array<string, mixed> $languages
     * @param array<string, mixed> $extConf
     */
    public function __construct(
        private readonly array $languages,
        private readonly array $extConf,
        private readonly UriBuilder $uriBuilder,
        private readonly T3AiCompletionGateway $completionGateway,
    ) {
        $this->languageId = $this->resolveBackendLanguageId();
    }

    /**
     * @throws Exception
     */
    public function getContentForSuggestions(ServerRequestInterface $request, string $type): string
    {
        $parsedBody = $request->getParsedBody();
        if (!is_array($parsedBody)) {
            $parsedBody = [];
        }
        $pageId = (int) ($parsedBody['pageId'] ?? 0);
        $fieldName = (string) ($parsedBody['fieldName'] ?? match ($type) {
            'PageTitle' => 'seo_title',
            'Description' => 'description',
            'Keywords' => 'keywords',
            default => 'seo_title',
        });
        $editorPrompt = trim((string) ($parsedBody['prompt'] ?? ''));
        $source = $this->buildSeoSource($pageId, $editorPrompt);
        [$featureKey, $featureLabel, $instruction] = $this->seoPromptForType($type);
        $prompt = $instruction
            . "\n\nUse the page properties and page text below as the topic."
            . ' Return exactly five options as a plain numbered list (1. 2. 3. 4. 5.).'
            . ' Do not ask questions, refuse, or explain. Output only the five options.'
            . "\n\n" . $source;

        $generated = $this->completionGateway->completeUserPrompt(
            $prompt,
            $featureKey,
            'backend_module',
            $featureLabel,
        );

        $suggestions = $type === 'Keywords'
            ? $this->buildKeywordsList($generated)
            : $this->buildBulletPointList($generated);

        return $this->renderSuggestionsHtml($suggestions, $fieldName);
    }

    /**
     * @param array<string, mixed> $jsonContent
     * @return array{choices: list<array{message: array{content: string}}>}
     */
    public function requestAiForRteContent(array $jsonContent): array
    {
        $prompt = trim((string) ($jsonContent['prompt'] ?? ''));
        if ($prompt === '') {
            throw new Exception('Empty prompt', 1737050002);
        }
        $featureKey = trim((string) ($jsonContent['featureKey'] ?? 'rte.generate'));
        if ($featureKey === '') {
            $featureKey = 'rte.generate';
        }
        $label = match ($featureKey) {
            'rte.rewrite' => 'RTE rewrite',
            'rte.commands' => 'RTE commands',
            'rte.assistance' => 'RTE assistance',
            'content.tca_field_suggestions' => 'TCA field suggestion',
            'seo.page_title' => 'SEO page title',
            'seo.meta_description' => 'SEO meta description',
            'seo.keywords' => 'SEO keywords',
            default => 'RTE generate',
        };
        $maxTokens = min(max((int) ($jsonContent['max_tokens'] ?? 256), 1), self::MAX_TOKENS);
        unset($maxTokens);

        $generatedText = $this->completionGateway->completeUserPrompt(
            $prompt,
            $featureKey,
            'backend_module',
            $label,
        );

        return [
            'choices' => [
                [
                    'message' => [
                        'content' => $generatedText,
                    ],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function getTemplateData(string $templateName, array $data): string
    {
        $paths = ['EXT:ns_t3ai/Resources/Private/Templates/T3Ai/'];
        $templateFile = GeneralUtility::getFileAbsFileName($paths[0] . $templateName . '.html');
        if ($templateFile === '' || !is_file($templateFile)) {
            return '';
        }

        // Minimal assign for Free RTE templates (Fluid Standalone via Core view factory when available).
        if (interface_exists(\TYPO3\CMS\Core\View\ViewFactoryInterface::class)) {
            $viewFactory = GeneralUtility::makeInstance(\TYPO3\CMS\Core\View\ViewFactoryInterface::class);
            $view = $viewFactory->create(new \TYPO3\CMS\Core\View\ViewFactoryData(
                templateRootPaths: ['EXT:ns_t3ai/Resources/Private/Templates/T3Ai'],
                partialRootPaths: ['EXT:ns_t3ai/Resources/Private/Partials'],
                layoutRootPaths: [],
            ));
            $view->assign('data', $data);
            foreach ($data as $key => $value) {
                if (is_string($key)) {
                    $view->assign($key, $value);
                }
            }

            return $view->render($templateName);
        }

        return (string) file_get_contents($templateFile);
    }

    /**
     * @return list<string>
     */
    public function buildBulletPointList(string $content): array
    {
        $suggestions = GeneralUtility::trimExplode(PHP_EOL, $content, true);
        $strippedSuggestions = [];
        foreach ($suggestions as $suggestion) {
            if ($suggestion === '') {
                continue;
            }
            $line = (string) preg_replace('/^\d+\.\s+/', '', $suggestion);
            $line = (string) preg_replace('/^\d+\/\d+\/\d+\s+/', '', $line);
            $line = (string) preg_replace('/^\d+\s+/', '', $line);
            $line = (string) preg_replace('/^"|"$/', '', $line);
            $line = trim(strip_tags($line));
            $line = trim((string) preg_replace('/\*\*([^*]+)\*\*/u', '$1', $line));
            $line = trim((string) str_replace(['**', '*'], '', $line));
            if ($line === '' || preg_match('/^(start|end|generated content|suggestions?|\*+)$/iu', $line) === 1) {
                continue;
            }
            if ($this->isConversationalSuggestion($line)) {
                continue;
            }
            $strippedSuggestions[] = $line;
        }

        return $strippedSuggestions;
    }

    /**
     * @return list<string>
     */
    public function buildKeywordsList(string $content): array
    {
        $lines = $this->buildBulletPointList($content);
        if ($lines !== []) {
            return $lines;
        }
        $parts = preg_split('/[,;]+/', $content) ?: [];
        $out = [];
        foreach ($parts as $part) {
            $part = trim(strip_tags((string) $part));
            if ($part !== '') {
                $out[] = $part;
            }
        }

        return $out;
    }

    private function buildSeoSource(int $pageId, string $editorPrompt): string
    {
        $pageContext = $this->buildPageRecordContext($pageId);
        $body = '';
        if ($pageId > 0 && ($this->extConf['useUrlForRequest'] ?? '0') === '1') {
            // Preview URL fetch is optional; page properties remain the primary Free source.
            $body = '';
        }
        $source = $this->enrichSeoSourceContent($body, $pageId);
        if ($editorPrompt !== '') {
            $source .= "\n\nEditor note: " . $editorPrompt;
        }

        return $source !== '' ? $source : 'Untitled page';
    }

    private function enrichSeoSourceContent(string $strippedPageContent, int $pageId): string
    {
        $pageContext = $this->buildPageRecordContext($pageId);
        $body = trim(preg_replace('/\s+/u', ' ', $strippedPageContent) ?? $strippedPageContent);
        if ($pageContext === '') {
            return $body !== '' ? $body : 'Untitled page';
        }
        if ($body === '' || mb_strlen($body) < 40) {
            return trim($pageContext . ($body !== '' ? "\n\nPage text: " . $body : ''));
        }

        return trim($body . "\n\n" . $pageContext);
    }

    private function buildPageRecordContext(int $pageId): string
    {
        if ($pageId <= 0) {
            return '';
        }
        $record = BackendUtility::getRecord('pages', $pageId);
        if (!is_array($record)) {
            return '';
        }
        if ($this->languageId > 0) {
            $overlay = BackendUtility::getRecordLocalization('pages', $pageId, $this->languageId);
            if (is_array($overlay) && isset($overlay[0]) && is_array($overlay[0])) {
                $record = $overlay[0];
            }
        }
        $lines = [];
        foreach ([
            'title' => 'Page title',
            'nav_title' => 'Navigation title',
            'subtitle' => 'Subtitle',
            'seo_title' => 'SEO title',
            'description' => 'Meta description',
            'keywords' => 'Keywords',
            'abstract' => 'Abstract',
        ] as $field => $label) {
            $value = trim((string) ($record[$field] ?? ''));
            if ($value !== '') {
                $lines[] = $label . ': ' . $value;
            }
        }

        return $lines === [] ? '' : "Page properties:\n" . implode("\n", $lines);
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function seoPromptForType(string $type): array
    {
        return match ($type) {
            'Description' => [
                'seo.meta_description',
                'SEO meta description',
                'Write five distinct meta descriptions for the page below. Under 160 characters each.',
            ],
            'Keywords' => [
                'seo.keywords',
                'SEO keywords',
                'Write five distinct comma-separated keyword lists for the page below.',
            ],
            default => [
                'seo.page_title',
                'SEO page title',
                'Write five distinct search-engine titles for the page below. 50 to 60 characters each.',
            ],
        };
    }

    /**
     * @param list<string> $suggestions
     */
    private function renderSuggestionsHtml(array $suggestions, string $fieldName): string
    {
        $safeField = htmlspecialchars($fieldName, ENT_QUOTES | ENT_HTML5);
        $html = '<div id="selection"><div class="form-group"></div>';
        if ($fieldName === 'keywords') {
            $html .= '<div class="ns-t3ai__keywords-wrapper btn-group">';
            foreach ($suggestions as $index => $suggestion) {
                $safe = htmlspecialchars($suggestion, ENT_QUOTES | ENT_HTML5);
                $html .= '<div class="ns-t3ai__' . $safeField . '">'
                    . '<input type="checkbox" id="keywordsuggestion' . $index . '" name="keywordSuggestions" value="' . $safe . '" class="btn-check">'
                    . '<label for="keywordsuggestion' . $index . '" class="btn btn-default">' . $safe . '</label>'
                    . '</div>';
            }
            $html .= '</div>';
        } else {
            foreach ($suggestions as $index => $suggestion) {
                $safe = htmlspecialchars($suggestion, ENT_QUOTES | ENT_HTML5);
                $id = 'suggestion' . $safeField . '-' . $index;
                $html .= '<div class="ns-t3ai__' . $safeField . '">'
                    . '<label for="' . $id . '" class="keywords-rdo__wrapper">'
                    . '<input type="radio" id="' . $id . '" name="generated' . $safeField . 'Suggestions" value="' . $safe . '" class="mx-1">'
                    . '<span class="keywords-rdomark"></span>'
                    . '<span class="keywords-rdokmark-label">' . $safe . '</span>'
                    . '</label></div>';
            }
        }
        $html .= '</div>';

        return $html;
    }

    private function isConversationalSuggestion(string $line): bool
    {
        $lower = strtolower($line);
        foreach ([
            'i can write',
            'send the page',
            'please provide',
            'missing',
            'i need more',
            'could you',
            'tell me the',
            'page topic or target keyword is missing',
        ] as $needle) {
            if (str_contains($lower, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function resolveBackendLanguageId(): int
    {
        $moduleData = $GLOBALS['BE_USER']->uc['moduleData']['web_layout'] ?? null;
        if (is_array($moduleData) && isset($moduleData['language'])) {
            return (int) $moduleData['language'];
        }

        return 0;
    }
}
