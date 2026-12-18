<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Feature;

use NITSAN\NsT3AF\Contract\ExtensionSettingsSecretProviderInterface;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

final class FreeExtensionSettingsSecretProvider implements ExtensionSettingsSecretProviderInterface
{
    public function isAvailable(): bool
    {
        return ExtensionManagementUtility::isLoaded('ns_t3ai');
    }

    public function getExtensionKey(): string
    {
        return 'ns_t3ai';
    }

    public function getSecretFieldNames(): array
    {
        return [
            'pixabayAccessKey',
        ];
    }
}
