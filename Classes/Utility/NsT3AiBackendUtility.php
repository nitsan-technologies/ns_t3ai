<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Utility;

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

class NsT3AiBackendUtility
{
    public static function isAiFoundationAvailable(): bool
    {
        return ExtensionManagementUtility::isLoaded('ns_t3af');
    }

    /** @deprecated Free uses AI Foundation — no Free API key */
    public static function isApiKeySet(): bool
    {
        return self::isAiFoundationAvailable();
    }

    /** @deprecated Free uses AI Foundation — no Free API key */
    public static function getApiKey(): string
    {
        return '';
    }
}
