<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Domain\Repository;

use TYPO3\CMS\Backend\Utility\BackendUtility;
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

    /**
     * Persist a whitelisted pages field via DataHandler (enforces BE permissions).
     */
    public function saveField(int $pageId, string $fieldName, string $suggestion): bool
    {
        if ($pageId <= 0 || !in_array($fieldName, self::ALLOWED_SAVE_FIELDS, true)) {
            return false;
        }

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
}