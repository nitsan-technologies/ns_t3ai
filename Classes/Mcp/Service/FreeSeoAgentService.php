<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Mcp\Service;

use NITSAN\NsT3AF\Mcp\Dto\PreviewResult;
use NITSAN\NsT3Ai\Service\Ai\T3AiCompletionGateway;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Free-scoped SEO for Ask AI Agent: metaTitle, metaDescription, keywords only.
 */
final class FreeSeoAgentService
{
    public const FREE_FIELD_KEYS = ['metaTitle', 'metaDescription', 'keywords'];

    private const FIELD_TO_COLUMN = [
        'metaTitle' => 'seo_title',
        'metaDescription' => 'description',
        'keywords' => 'keywords',
    ];

    /** Column / alias names agents often invent → Free logical keys. */
    private const FIELD_ALIASES = [
        'seo_title' => 'metaTitle',
        'title' => 'metaTitle',
        'page_title' => 'metaTitle',
        'metatitle' => 'metaTitle',
        'meta_title' => 'metaTitle',
        'tx_nst3ai_seo_title' => 'metaTitle',
        'description' => 'metaDescription',
        'meta_description' => 'metaDescription',
        'metadescription' => 'metaDescription',
        'tx_nst3ai_seo_description' => 'metaDescription',
        'tx_nst3ai_seo_keywords' => 'keywords',
        'focus_keyphrase' => 'keywords',
        'focuskeyphrase' => 'keywords',
        'keyphrase' => 'keywords',
    ];

    private const FEATURE_MAP = [
        'metaTitle' => ['seo.page_title', 'SEO page title'],
        'metaDescription' => ['seo.meta_description', 'SEO meta description'],
        'keywords' => ['seo.keywords', 'SEO keywords'],
    ];

    public function __construct(
        private readonly T3AiCompletionGateway $completionGateway,
    ) {}

    /**
     * @param list<string>|array<int, string>|string $fieldKeys
     * @return array<string, mixed>
     */
    public function generateAndApply(int $pageId, array|string $fieldKeys = [], ?int $sysLanguageUid = null): array
    {
        $draft = $this->draftFields($pageId, $fieldKeys, $sysLanguageUid);
        $pageId = (int) ($draft['pageId'] ?? $pageId);
        $this->persist($pageId, $draft['fields']);

        return [
            'pageId' => $pageId,
            'fields' => $draft['fields'],
            'edition' => 'free',
            'note' => 'Free SEO fields only (metaTitle, metaDescription, keywords). OG/schema/batch need T3AI Premium.',
        ];
    }

    /**
     * Apply editor-approved Free SEO values from a DualMode preview card (context mode).
     * Does not regenerate — persists the selected suggestion text.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function applyFields(int $pageId, array $fields): array
    {
        if ($pageId <= 0) {
            throw new \InvalidArgumentException('pageId must be a positive page uid.');
        }
        $this->requirePage($pageId);

        $generated = [];
        foreach ($fields as $key => $value) {
            if (!is_string($key) || !is_scalar($value)) {
                continue;
            }
            $resolved = $this->resolveFieldKey($key);
            if ($resolved === null || !isset(self::FIELD_TO_COLUMN[$resolved])) {
                continue;
            }
            $text = trim((string) $value);
            if ($text !== '') {
                $generated[$resolved] = $text;
            }
        }
        if ($generated === []) {
            throw new \RuntimeException('No Free SEO fields to apply (metaTitle, metaDescription, keywords).');
        }
        $this->persist($pageId, $generated);

        return [
            'pageId' => $pageId,
            'fields' => $generated,
            'edition' => 'free',
            'note' => 'Applied Free SEO fields (pages.seo_title / description / keywords).',
        ];
    }

    /**
     * Draft Free SEO values without saving (for agent Fix / Apply cards).
     *
     * @param list<string>|array<int, string>|string $fieldKeys
     * @return array{
     *     pageId: int,
     *     fields: array<string, string>,
     *     columns: array<string, array{column: string, current: string, proposed: string}>
     * }
     */
    public function draftFields(int $pageId, array|string $fieldKeys = [], ?int $sysLanguageUid = null): array
    {
        if ($pageId <= 0) {
            throw new \InvalidArgumentException('pageId must be a positive page uid.');
        }

        $pageId = $this->resolveLocalizedPageId($pageId, $sysLanguageUid);
        $keys = $this->normalizeFieldKeys($fieldKeys);
        $page = $this->requirePage($pageId);
        $source = $this->pageSourceText($page);
        $keywords = trim((string) ($page['keywords'] ?? ''));
        $generated = $this->generateFields($source, $keys, $keywords);
        $columns = [];
        foreach ($generated as $key => $proposed) {
            $column = self::FIELD_TO_COLUMN[$key] ?? null;
            if ($column === null) {
                continue;
            }
            $columns[$key] = [
                'column' => $column,
                'current' => trim((string) ($page[$column] ?? '')),
                'proposed' => $proposed,
            ];
        }

        return [
            'pageId' => $pageId,
            'fields' => $generated,
            'columns' => $columns,
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function preview(array $arguments, int $variants = 1): PreviewResult
    {
        $pageId = (int) ($arguments['pageId'] ?? 0);
        if ($pageId <= 0) {
            throw new \InvalidArgumentException('pageId must be a positive page uid.');
        }

        $sysLanguageUid = isset($arguments['sysLanguageUid']) ? (int) $arguments['sysLanguageUid'] : null;
        $pageId = $this->resolveLocalizedPageId($pageId, $sysLanguageUid);
        $keys = $this->normalizeFieldKeys($arguments['fieldKeys'] ?? []);
        $page = $this->requirePage($pageId);
        $source = $this->pageSourceText($page);
        $variantCount = max(1, min(3, $variants));
        $keywords = trim((string) ($page['keywords'] ?? ''));
        $variantRows = [];
        for ($i = 0; $i < $variantCount; $i++) {
            $generated = $this->generateFields($source, $keys, $keywords);
            $variantRows[] = [
                'label' => sprintf('Variant %d', $i + 1),
                'angle' => 'Free SEO',
                'values' => $generated,
            ];
        }

        $fields = [];
        foreach ($keys as $key) {
            $column = self::FIELD_TO_COLUMN[$key];
            $fields[] = [
                'key' => $key,
                'label' => $key,
                'current' => trim((string) ($page[$column] ?? '')),
                'column' => $column,
            ];
        }

        return new PreviewResult(
            tool: 't3ai_generate_all_seo',
            target: [
                'table' => 'pages',
                'uid' => $pageId,
                'languageId' => (int) ($page['sys_language_uid'] ?? 0),
            ],
            fields: $fields,
            variants: $variantRows,
            llmSummary: sprintf(
                'Generated %d Free SEO suggestion set(s) for page %d (%s). Nothing was saved yet.',
                $variantCount,
                $pageId,
                implode(', ', $keys),
            ),
            callCount: $variantCount,
            generationPath: PreviewResult::PATH_FALLBACK_SINGLES,
        );
    }

    /**
     * @param list<string>|array<int, mixed>|string $fieldKeys
     * @return list<string>
     */
    private function normalizeFieldKeys(array|string $fieldKeys): array
    {
        if (is_string($fieldKeys)) {
            $decoded = json_decode($fieldKeys, true);
            $fieldKeys = is_array($decoded)
                ? $decoded
                : array_values(array_filter(array_map('trim', explode(',', $fieldKeys))));
        }
        $requested = [];
        foreach ($fieldKeys as $key) {
            $resolved = $this->resolveFieldKey((string) $key);
            if ($resolved !== null) {
                $requested[] = $resolved;
            }
        }
        $requested = array_values(array_unique($requested));

        return $requested !== [] ? $requested : self::FREE_FIELD_KEYS;
    }

    private function resolveFieldKey(string $key): ?string
    {
        $key = trim($key);
        if ($key === '') {
            return null;
        }
        if (in_array($key, self::FREE_FIELD_KEYS, true)) {
            return $key;
        }
        $normalized = strtolower(str_replace([' ', '-'], '_', $key));
        if (isset(self::FIELD_ALIASES[$normalized])) {
            return self::FIELD_ALIASES[$normalized];
        }
        if (in_array($normalized, ['metatitle', 'meta_title'], true)) {
            return 'metaTitle';
        }
        if (in_array($normalized, ['metadescription', 'meta_description'], true)) {
            return 'metaDescription';
        }
        if ($normalized === 'keywords') {
            return 'keywords';
        }

        return null;
    }

    /**
     * Resolve default-language pageId + sysLanguageUid to the translated pages uid when needed.
     */
    public function resolveLocalizedPageId(int $pageId, ?int $sysLanguageUid = null): int
    {
        if ($pageId <= 0 || $sysLanguageUid === null || $sysLanguageUid <= 0) {
            return $pageId;
        }

        $page = $this->fetchPageRow($pageId);
        if ($page === null) {
            throw new \RuntimeException(sprintf('Page %d was not found.', $pageId));
        }
        if ((int) ($page['sys_language_uid'] ?? 0) === $sysLanguageUid) {
            return $pageId;
        }

        $defaultUid = (int) ($page['l10n_parent'] ?? 0) > 0
            ? (int) $page['l10n_parent']
            : $pageId;

        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable('pages');
        $translatedUid = $queryBuilder
            ->select('uid')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->eq(
                    'l10n_parent',
                    $queryBuilder->createNamedParameter($defaultUid, Connection::PARAM_INT)
                ),
                $queryBuilder->expr()->eq(
                    'sys_language_uid',
                    $queryBuilder->createNamedParameter($sysLanguageUid, Connection::PARAM_INT)
                ),
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne();

        if ($translatedUid === false || (int) $translatedUid <= 0) {
            throw new \RuntimeException(sprintf(
                'No pages translation for page %d in language %d.',
                $defaultUid,
                $sysLanguageUid
            ));
        }

        return (int) $translatedUid;
    }

    /**
     * @return array<string, mixed>
     */
    private function requirePage(int $pageId): array
    {
        $row = $this->fetchPageRow($pageId);
        if ($row === null) {
            throw new \RuntimeException(sprintf('Page %d was not found.', $pageId));
        }
        $this->assertCanShowPage($pageId, $row);

        return $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchPageRow(int $pageId): ?array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable('pages');
        $row = $queryBuilder
            ->select('*')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->eq(
                    'uid',
                    $queryBuilder->createNamedParameter($pageId, Connection::PARAM_INT)
                )
            )
            ->executeQuery()
            ->fetchAssociative();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $page
     */
    private function assertCanShowPage(int $pageId, array $page): void
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            throw new \RuntimeException('A backend user is required to read Free SEO fields.');
        }
        if ($backendUser->isAdmin()) {
            return;
        }
        if (!$backendUser->isInWebMount($pageId) || !$backendUser->doesUserHaveAccess($page, Permission::PAGE_SHOW)) {
            throw new \RuntimeException('Missing page view permission for Free SEO.');
        }
    }

    /**
     * @param array<string, mixed> $page
     */
    private function pageSourceText(array $page): string
    {
        $parts = [
            trim((string) ($page['title'] ?? '')),
            trim((string) ($page['seo_title'] ?? '')),
            trim((string) ($page['description'] ?? '')),
            trim((string) ($page['keywords'] ?? '')),
            trim(strip_tags((string) ($page['abstract'] ?? ''))),
        ];

        $text = trim(implode("\n", array_filter($parts, static fn(string $v): bool => $v !== '')));
        if ($text === '') {
            throw new \RuntimeException('Page has no title/description content for Free SEO generation.');
        }

        return $text;
    }

    /**
     * @param list<string> $keys
     * @return array<string, string>
     */
    private function generateFields(string $source, array $keys, string $keywords = ''): array
    {
        $ordered = $keys;
        if (in_array('keywords', $keys, true) && $this->primaryKeyphrase($keywords) === '') {
            $ordered = array_values(array_unique(array_merge(['keywords'], $keys)));
        }

        $keyphrase = $this->primaryKeyphrase($keywords);
        $out = [];
        foreach ($ordered as $key) {
            $keyphraseRule = $keyphrase !== ''
                ? sprintf(' You MUST include this focus keyphrase exactly (case-insensitive match OK): "%s".', $keyphrase)
                : '';
            [$featureKey, $featureLabel] = self::FEATURE_MAP[$key];
            $prompt = match ($key) {
                'metaTitle' => 'Act as an SEO expert and write one optimized title tag (30-60 characters) for: '
                    . $source . '.' . $keyphraseRule
                    . ' Return only the title text, no quotes.',
                'metaDescription' => 'Act as an SEO expert and write one meta description (120-160 characters) for: '
                    . $source . '.' . $keyphraseRule
                    . ' Return only the description text, no quotes.',
                'keywords' => 'Act as an SEO expert and write a comma-separated keyword set for: ' . $source
                    . ($keyphrase !== '' ? sprintf(' Keep "%s" as the first keyword.', $keyphrase) : '')
                    . ' Return only the keyword list.',
                default => $source,
            };
            $value = trim($this->completionGateway->completeUserPrompt(
                $prompt,
                $featureKey,
                'mcp',
                $featureLabel,
            ));
            if ($key === 'metaTitle') {
                $value = $this->ensureContainsKeyphrase($value, $keyphrase, 60);
            }
            if ($key === 'metaDescription') {
                $value = $this->ensureContainsKeyphrase($value, $keyphrase, 160);
            }
            if ($key === 'keywords') {
                if ($keyphrase !== '') {
                    $value = $this->ensureKeywordsLeadWith($value, $keyphrase);
                }
                $keyphrase = $this->primaryKeyphrase($value !== '' ? $value : $keyphrase);
            }
            $out[$key] = $value;
        }

        return $out;
    }

    private function primaryKeyphrase(string $keywords): string
    {
        $parts = preg_split('/\s*,\s*/u', trim($keywords)) ?: [];
        return trim((string) ($parts[0] ?? ''));
    }

    private function ensureContainsKeyphrase(string $text, string $keyphrase, int $maxLen = 0): string
    {
        $text = trim($text);
        $keyphrase = trim($keyphrase);
        if ($text === '' || $keyphrase === '') {
            return $text;
        }
        if (!str_contains(mb_strtolower($text), mb_strtolower($keyphrase))) {
            if ($maxLen > 0 && mb_strlen($keyphrase) >= $maxLen) {
                return mb_substr($keyphrase, 0, $maxLen);
            }
            $text = trim($keyphrase . ' — ' . $text);
        }
        if ($maxLen > 0 && mb_strlen($text) > $maxLen) {
            if (mb_stripos($text, $keyphrase) === 0) {
                return rtrim(mb_substr($text, 0, $maxLen));
            }
            $room = $maxLen - mb_strlen($keyphrase) - 3;
            if ($room < 1) {
                return mb_substr($keyphrase, 0, $maxLen);
            }

            return rtrim($keyphrase . ' — ' . mb_substr($text, 0, $room));
        }

        return $text;
    }

    private function ensureKeywordsLeadWith(string $keywords, string $keyphrase): string
    {
        $keywords = trim($keywords);
        $keyphrase = trim($keyphrase);
        if ($keyphrase === '') {
            return $keywords;
        }
        if ($keywords === '') {
            return $keyphrase;
        }
        $parts = preg_split('/\s*,\s*/u', $keywords) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts), static fn(string $p): bool => $p !== ''));
        $parts = array_values(array_filter(
            $parts,
            static fn(string $p): bool => mb_strtolower($p) !== mb_strtolower($keyphrase)
        ));
        array_unshift($parts, $keyphrase);

        return implode(', ', $parts);
    }

    /**
     * @param array<string, string> $generated
     */
    private function persist(int $pageId, array $generated): void
    {
        $fields = [];
        foreach ($generated as $key => $value) {
            $column = self::FIELD_TO_COLUMN[$key] ?? null;
            if ($column === null) {
                continue;
            }
            $fields[$column] = $value;
        }
        if ($fields === []) {
            return;
        }

        $backendUser = $this->assertCanEditPage($pageId);

        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([
            'pages' => [
                (string) $pageId => $fields,
            ],
        ], [], $backendUser);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException(
                'Free SEO save failed: ' . implode('; ', $dataHandler->errorLog)
            );
        }
        $dataHandler->clear_cacheCmd($pageId);
    }

    private function assertCanEditPage(int $pageId): BackendUserAuthentication
    {
        if ($pageId <= 0) {
            throw new \InvalidArgumentException('pageId must be a positive page uid.');
        }
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication) {
            throw new \RuntimeException('A backend user is required to save Free SEO fields.');
        }
        if ($backendUser->isAdmin()) {
            return $backendUser;
        }
        $page = BackendUtility::getRecord('pages', $pageId);
        if (!is_array($page)) {
            throw new \RuntimeException(sprintf('Page %d was not found.', $pageId));
        }
        if (!$backendUser->isInWebMount($pageId) || !$backendUser->doesUserHaveAccess($page, Permission::PAGE_EDIT)) {
            throw new \RuntimeException('Missing page edit permission for Free SEO.');
        }

        return $backendUser;
    }
}
