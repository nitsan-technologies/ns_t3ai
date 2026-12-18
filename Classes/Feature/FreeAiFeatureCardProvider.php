<?php

declare(strict_types=1);

namespace NITSAN\NsT3Ai\Feature;

use NITSAN\NsT3AF\Contract\AiFeatureCardDescriptor;
use NITSAN\NsT3AF\Contract\AiFeatureCardProviderInterface;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * AI Features cards for Free: SEO, Content, and Pixabay.
 */
final class FreeAiFeatureCardProvider implements AiFeatureCardProviderInterface
{
    private const EXTENSION_KEY = 'ns_t3ai';

    private const BACKEND_MODULE = 'nitsan_nst3ai';

    public function isAvailable(): bool
    {
        return ExtensionManagementUtility::isLoaded(self::EXTENSION_KEY);
    }

    public function getExtensionKey(): string
    {
        return self::EXTENSION_KEY;
    }

    public function getFeatureCards(): array
    {
        return [
            new AiFeatureCardDescriptor(
                id: 'ai-seo',
                name: 'SEO & AI answers',
                subtitle: 'Title, description and keywords',
                extKey: self::EXTENSION_KEY,
                settingsScope: 'seo',
                icon: 'actions-document-info',
                iconBg: 'aiu-feature-card__icon--blue',
                iconColor: 'aiu-feature-card__glyph--blue',
                tags: ['seo', 'metadata', 'titles', 'keywords'],
                description: 'Default SEO provider and the title, description, and keyword prompts.',
                requiredBackendModule: self::BACKEND_MODULE,
                sortPriority: 10,
            ),
            new AiFeatureCardDescriptor(
                id: 'ai-content',
                name: 'Content (RTE)',
                subtitle: 'Writing and rewrite provider',
                extKey: self::EXTENSION_KEY,
                settingsScope: 'content',
                icon: 'actions-message',
                iconBg: 'aiu-feature-card__icon--green',
                iconColor: 'aiu-feature-card__glyph--green',
                tags: ['content', 'rte', 'rewrite'],
                description: 'Default provider for RTE writing and field suggestions.',
                requiredBackendModule: self::BACKEND_MODULE,
                sortPriority: 20,
            ),
            new AiFeatureCardDescriptor(
                id: 'ai-media',
                name: 'Media (images)',
                subtitle: 'Pixabay photo search',
                extKey: self::EXTENSION_KEY,
                settingsScope: 't3ai-media',
                icon: 'actions-image',
                iconBg: 'aiu-feature-card__icon--rose',
                iconColor: 'aiu-feature-card__glyph--rose',
                tags: ['media', 'pixabay', 'images'],
                description: 'Pixabay API key for Free photo search.',
                requiredBackendModule: self::BACKEND_MODULE,
                sortPriority: 30,
            ),
        ];
    }
}
