<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Domain\Repository;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Free slim page repository — SEO trio writes only (no OG/Twitter, no translation markers).
 */
class PageRepository
{
    /**
     * Free SEO fields the AI feature is allowed to write.
     *
     * @var list<string>
     */
    public const ALLOWED_SAVE_FIELDS = [
        'seo_title',
        'description',
        'keywords',
    ];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    /**
     * Persist a whitelisted pages field via DataHandler (enforces BE permissions).
     */
    public function saveField(int $pageId, string $fieldName, string $suggestion): bool
    {
        if ($pageId <= 0 || !in_array($fieldName, self::ALLOWED_SAVE_FIELDS, true)) {
            return false;
        }

        // DataHandler is request-scoped and must not be reused across writes.
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start(
            [
                'pages' => [
                    $pageId => [
                        $fieldName => $suggestion,
                    ],
                ],
            ],
            []
        );
        $dataHandler->process_datamap();

        return empty($dataHandler->errorLog);
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getCurrentPageData(int $pageId, int $languageId = 0): array|false
    {
        if ($pageId <= 0) {
            return false;
        }
        $record = BackendUtility::getRecord(
            'pages',
            $pageId,
            'uid,title,seo_title,description,keywords,abstract,nav_title,subtitle'
        );
        if (!is_array($record)) {
            return false;
        }
        if ($languageId > 0) {
            $overlay = BackendUtility::getRecordLocalization('pages', $pageId, $languageId);
            if (is_array($overlay) && isset($overlay[0]) && is_array($overlay[0])) {
                $record = array_replace($record, $overlay[0]);
            }
        }

        return $record;
    }

    /**
     * Unrestricted pages row lookup used by Free SEO MCP (same semantics as the previous service query).
     *
     * @return array<string, mixed>|null
     */
    public function findRowByUid(int $pageId): ?array
    {
        if ($pageId <= 0) {
            return null;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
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

    public function findTranslatedPageUid(int $defaultUid, int $languageId): ?int
    {
        if ($defaultUid <= 0 || $languageId <= 0) {
            return null;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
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
                    $queryBuilder->createNamedParameter($languageId, Connection::PARAM_INT)
                ),
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne();

        if ($translatedUid === false || (int)$translatedUid <= 0) {
            return null;
        }

        return (int)$translatedUid;
    }
}
