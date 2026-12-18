<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Feature;

use NITSAN\NsT3AF\Contract\ExtensionSettingsScopeMessagesTrait;
use NITSAN\NsT3AF\Contract\ExtensionSettingsScopeProviderInterface;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Free settings drawers in AI Foundation → AI Features.
 * SEO, Content, and Pixabay only.
 */
final class FreeExtensionSettingsScopeProvider implements ExtensionSettingsScopeProviderInterface
{
    use ExtensionSettingsScopeMessagesTrait;

    private const EXTENSION_KEY = 'ns_t3ai';

    public function isAvailable(): bool
    {
        return ExtensionManagementUtility::isLoaded(self::EXTENSION_KEY);
    }

    public function getExtensionKey(): string
    {
        return self::EXTENSION_KEY;
    }

    public function getAllowedScopes(): array
    {
        return [
            'seo',
            'content',
            't3ai-media',
            't3ai-media-pixabay',
        ];
    }

    public function getCompositeScopeCategories(): array
    {
        return [];
    }

    public function getPaletteScopes(): array
    {
        return [
            't3ai-media' => [
                ['id' => 'pixabay', 'label' => 'Pixabay', 'scope' => 't3ai-media-pixabay'],
            ],
        ];
    }

    public function getFieldFilterScopes(): array
    {
        return [
            'seo' => [
                ['category' => 'seo', 'fields' => ['*']],
            ],
            'content' => [
                ['category' => 'content', 'fields' => ['*']],
            ],
            't3ai-media-pixabay' => [
                ['category' => 'ai image', 'fields' => ['pixabayAccessKey']],
            ],
        ];
    }
}
